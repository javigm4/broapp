import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { BlackjackActiveHand, BlackjackGameState, BlackjackLobbyState } from '../../core/models/blackjack.model';
import { AuthService } from '../../core/services/auth.service';
import { BlackjackService } from '../../core/services/blackjack.service';
import { RealtimeService } from '../../core/services/realtime.service';
import { SoundService } from '../../core/services/sound.service';

const MAX_BET = 1000;
const SUIT_SYMBOLS: Record<string, string> = { S: '♠', H: '♥', D: '♦', C: '♣' };

@Component({
  selector: 'app-group-blackjack',
  templateUrl: './group-blackjack.page.html',
  styleUrls: ['./group-blackjack.page.scss'],
  standalone: false,
})
export class GroupBlackjackPage implements OnInit, OnDestroy {
  groupId = Number(this.findParam(this.route.snapshot, 'id'));
  maxBet = MAX_BET;

  karmaPoints = 0;
  game: BlackjackGameState | null = null;
  bet = 10;
  loading = true;
  busy = false;

  // --- Multiplayer table: a turn queue around this same solo game, not a separate game mode ---
  multiplayer = false;
  lobby: BlackjackLobbyState | null = null;
  currentUserId: number | null = null;
  turnSeconds: number | null = null;

  private stopListening: (() => void) | null = null;
  private countdownInterval: ReturnType<typeof setInterval> | null = null;

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  get outcomeLabel(): string {
    return this.handOutcomeLabel(this.game?.outcome ?? null, true);
  }

  get spectatorOutcomeLabel(): string {
    return this.handOutcomeLabel(this.lobby?.active_hand?.outcome ?? null, false);
  }

  private handOutcomeLabel(outcome: BlackjackActiveHand['outcome'], isMe: boolean): string {
    switch (outcome) {
      case 'blackjack':
        return '¡Blackjack! 🎉';
      case 'win':
        return isMe ? '¡Ganaste!' : '¡Ha ganado!';
      case 'lose':
        return isMe ? 'Has perdido' : 'Ha perdido';
      case 'push':
        return 'Empate';
      default:
        return '';
    }
  }

  /** Multiplayer is on but someone else has the table right now — solo play is fully gated until it's my turn. */
  get isWaitingForTable(): boolean {
    return this.multiplayer && this.lobby?.active_user_id !== this.currentUserId;
  }

  get myQueuePosition(): number {
    return (this.lobby?.queue.findIndex((p) => p.user_id === this.currentUserId) ?? -1) + 1;
  }

  constructor(
    private route: ActivatedRoute,
    private auth: AuthService,
    private blackjackService: BlackjackService,
    private realtime: RealtimeService,
    private sound: SoundService,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
    });

    this.blackjackService.active(this.groupId).subscribe({
      next: (res) => {
        this.karmaPoints = res.karma_points;
        this.game = res.game;
        this.bet = Math.min(this.bet, this.karmaPoints || this.bet);
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });

    this.stopListening = this.realtime.onGroupEvent<{ lobby: BlackjackLobbyState }>(
      this.groupId,
      'blackjack.lobby.updated',
      ({ lobby }) => {
        if (this.multiplayer) {
          this.applyLobby(lobby);
        }
      }
    );
  }

  /** Spectator sound cues — a card lands on the watched hand, or it just resolved — so watching someone else play feels as alive as playing yourself. */
  private applyLobby(lobby: BlackjackLobbyState): void {
    const prevHand = this.lobby?.active_hand ?? null;
    const isMine = lobby.active_user_id === this.currentUserId;
    this.lobby = lobby;
    this.startCountdown(lobby.turn_deadline);

    if (!isMine && lobby.active_hand) {
      const prevCardCount = prevHand ? prevHand.player_cards.length + prevHand.dealer_cards.length : 0;
      const newCardCount = lobby.active_hand.player_cards.length + lobby.active_hand.dealer_cards.length;
      if (newCardCount > prevCardCount) {
        this.sound.play('flip');
      }

      if (prevHand?.status !== 'finished' && lobby.active_hand.status === 'finished') {
        this.playHandOutcomeSound(lobby.active_hand.outcome);
      }
    }

    this.cd.detectChanges();
  }

  /** Live display of the active player's 20s decision clock — purely cosmetic, the server enforces the real deadline (lazily on the next request, and via a background sweep) regardless of whether anyone's watching this tick down. */
  private startCountdown(deadlineIso: string | null): void {
    this.stopCountdown();
    if (!deadlineIso) {
      this.turnSeconds = null;
      return;
    }

    const deadline = new Date(deadlineIso).getTime();
    const tick = () => {
      const secs = Math.max(0, Math.round((deadline - Date.now()) / 1000));
      this.turnSeconds = secs;
      this.cd.detectChanges();
      if (secs <= 0) {
        this.stopCountdown();
        this.blackjackService.lobby(this.groupId).subscribe((res) => this.applyLobby(res.lobby));
      }
    };

    tick();
    this.countdownInterval = setInterval(tick, 1000);
  }

  private stopCountdown(): void {
    if (this.countdownInterval) {
      clearInterval(this.countdownInterval);
      this.countdownInterval = null;
    }
  }

  private playHandOutcomeSound(outcome: BlackjackActiveHand['outcome']): void {
    switch (outcome) {
      case 'blackjack':
        this.sound.play('levelUp');
        break;
      case 'win':
        this.sound.play('coin');
        break;
      case 'lose':
        this.sound.play('error');
        break;
      case 'push':
        this.sound.play('click');
        break;
    }
  }

  ngOnDestroy(): void {
    this.stopListening?.();
    this.stopCountdown();
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  // --- The actual hand — identical whether playing solo or when it's your turn at the shared table ---

  deal(): void {
    if (this.busy || this.bet < 1 || this.bet > this.karmaPoints) return;

    this.busy = true;
    this.blackjackService.start(this.groupId, this.bet).subscribe({
      next: (res) => {
        this.game = res.game;
        this.karmaPoints = res.karma_points;
        this.busy = false;
        this.sound.play('flip');
        this.playOutcomeSound();
        this.cd.detectChanges();
      },
      error: () => {
        this.busy = false;
        this.cd.detectChanges();
      },
    });
  }

  hit(): void {
    if (this.busy || !this.game) return;

    this.busy = true;
    this.blackjackService.hit(this.game.id).subscribe({
      next: (res) => {
        this.game = res.game;
        this.karmaPoints = res.karma_points;
        this.busy = false;
        this.sound.play('flip');
        this.playOutcomeSound();
        this.onHandMaybeFinished();
        this.cd.detectChanges();
      },
      error: () => {
        this.busy = false;
        this.cd.detectChanges();
      },
    });
  }

  stand(): void {
    if (this.busy || !this.game) return;

    this.busy = true;
    this.blackjackService.stand(this.game.id).subscribe({
      next: (res) => {
        this.game = res.game;
        this.karmaPoints = res.karma_points;
        this.busy = false;
        this.sound.play('flip');
        this.playOutcomeSound();
        this.onHandMaybeFinished();
        this.cd.detectChanges();
      },
      error: () => {
        this.busy = false;
        this.cd.detectChanges();
      },
    });
  }

  private playOutcomeSound(): void {
    if (this.game?.status !== 'finished') return;
    this.playHandOutcomeSound(this.game.outcome);
  }

  /** If a hand at the shared table just ended, the backend already passed the turn on — re-announce ourselves so we're queued for the next one instead of dropping out of the room. */
  private onHandMaybeFinished(): void {
    if (this.multiplayer && this.game?.status === 'finished') {
      this.blackjackService.joinLobby(this.groupId).subscribe((res) => this.applyLobby(res.lobby));
    }
  }

  playAgain(): void {
    this.game = null;
    this.bet = Math.min(this.bet, this.karmaPoints || this.bet);
  }

  cardRank(card: string): string {
    return card.slice(0, -1);
  }

  cardSuit(card: string): string {
    return SUIT_SYMBOLS[card.slice(-1)] ?? card.slice(-1);
  }

  isRed(card: string): boolean {
    const suit = card.slice(-1);
    return suit === 'H' || suit === 'D';
  }

  // --- Multiplayer table switch ---

  toggleMultiplayer(enabled: boolean): void {
    this.multiplayer = enabled;

    if (enabled) {
      this.blackjackService.joinLobby(this.groupId).subscribe({
        next: (res) => this.applyLobby(res.lobby),
        error: () => {
          this.multiplayer = false;
          this.cd.detectChanges();
        },
      });
    } else {
      this.lobby = null;
      this.stopCountdown();
      this.cd.detectChanges();
      this.blackjackService.leaveLobby(this.groupId).subscribe();
    }
  }
}
