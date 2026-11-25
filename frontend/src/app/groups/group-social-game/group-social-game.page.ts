import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { AlertController } from '@ionic/angular';
import {
  SocialGameMode,
  SocialGamePlayerPublic,
  SocialGamePrivateState,
  SocialGamePublicState,
} from '../../core/models/social-game.model';
import { AuthService } from '../../core/services/auth.service';
import { RealtimeService } from '../../core/services/realtime.service';
import { SocialGameService } from '../../core/services/social-game.service';
import { SoundService } from '../../core/services/sound.service';

@Component({
  selector: 'app-group-social-game',
  templateUrl: './group-social-game.page.html',
  styleUrls: ['./group-social-game.page.scss'],
  standalone: false,
})
export class GroupSocialGamePage implements OnInit, OnDestroy {
  groupId = Number(this.findParam(this.route.snapshot, 'id'));
  mode: SocialGameMode = (this.route.snapshot.paramMap.get('mode') as SocialGameMode) ?? 'impostor';

  game: SocialGamePublicState | null = null;
  me: SocialGamePrivateState | null = null;
  currentUserId: number | null = null;

  loading = true;
  busy = false;
  showRules = false;
  selectedTarget: number | null = null;

  private stopListening: (() => void) | null = null;

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  get modeTitle(): string {
    return this.mode === 'werewolf' ? 'Lobo' : 'Impostor';
  }

  get isInLobby(): boolean {
    return !!this.game?.players.some((p) => p.user_id === this.currentUserId);
  }

  get otherAlivePlayers(): SocialGamePlayerPublic[] {
    return (this.game?.players ?? []).filter((p) => p.alive && p.user_id !== this.currentUserId);
  }

  constructor(
    private route: ActivatedRoute,
    private auth: AuthService,
    private socialGameService: SocialGameService,
    private realtime: RealtimeService,
    private sound: SoundService,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
    });

    this.load();

    this.stopListening = this.realtime.onGroupEvent<{ game: SocialGamePublicState }>(
      this.groupId,
      'social_game.updated',
      ({ game }) => {
        if (game.mode !== this.mode) return;

        const previousStatus = this.game?.status;
        this.game = game;
        this.selectedTarget = null;
        this.refreshMe();

        if (previousStatus && previousStatus !== game.status) {
          this.sound.play(game.status === 'finished' ? 'levelUp' : 'whoosh');
        }

        this.cd.detectChanges();
      }
    );
  }

  ngOnDestroy(): void {
    this.stopListening?.();
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  load(): void {
    this.loading = true;
    this.socialGameService.active(this.groupId).subscribe({
      next: ({ game }) => {
        this.game = game && game.mode === this.mode ? game : null;
        this.loading = false;
        this.refreshMe();
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  private refreshMe(): void {
    if (!this.game) {
      this.me = null;
      this.cd.detectChanges();
      return;
    }

    this.socialGameService.me(this.game.id).subscribe({
      next: ({ player }) => {
        this.me = player;
        this.cd.detectChanges();
      },
    });
  }

  createGame(): void {
    if (this.busy) return;
    this.busy = true;

    this.socialGameService.create(this.groupId, this.mode).subscribe({
      next: ({ game }) => {
        this.game = game;
        this.busy = false;
        this.refreshMe();
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        await this.showError(err);
      },
    });
  }

  joinGame(): void {
    if (!this.game || this.busy) return;
    this.busy = true;

    this.socialGameService.join(this.game.id).subscribe({
      next: ({ game }) => {
        this.game = game;
        this.busy = false;
        this.refreshMe();
        this.sound.play('click');
        this.cd.detectChanges();
      },
      error: () => {
        this.busy = false;
        this.cd.detectChanges();
      },
    });
  }

  leaveGame(): void {
    if (!this.game || this.busy) return;
    this.busy = true;

    this.socialGameService.leave(this.game.id).subscribe({
      next: ({ game }) => {
        this.game = game;
        this.me = null;
        this.busy = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.busy = false;
        this.cd.detectChanges();
      },
    });
  }

  startGame(): void {
    if (!this.game || this.busy) return;
    this.busy = true;

    this.socialGameService.start(this.game.id).subscribe({
      next: ({ game }) => {
        this.game = game;
        this.busy = false;
        this.refreshMe();
        this.sound.play('whoosh');
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        await this.showError(err);
      },
    });
  }

  selectTarget(userId: number): void {
    this.selectedTarget = this.selectedTarget === userId ? null : userId;
  }

  submitNightAction(): void {
    if (!this.game || this.busy) return;
    this.busy = true;

    this.socialGameService.nightAction(this.game.id, this.selectedTarget).subscribe({
      next: ({ game }) => {
        this.game = game;
        this.busy = false;
        this.refreshMe();
        this.sound.play('click');
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        await this.showError(err);
      },
    });
  }

  submitVote(): void {
    if (!this.game || this.busy) return;
    this.busy = true;

    this.socialGameService.vote(this.game.id, this.selectedTarget).subscribe({
      next: ({ game }) => {
        this.game = game;
        this.busy = false;
        this.refreshMe();
        this.sound.play('click');
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        await this.showError(err);
      },
    });
  }

  advance(): void {
    if (!this.game || this.busy) return;
    this.busy = true;

    this.socialGameService.advance(this.game.id).subscribe({
      next: ({ game }) => {
        this.game = game;
        this.busy = false;
        this.refreshMe();
        this.cd.detectChanges();
      },
      error: () => {
        this.busy = false;
        this.cd.detectChanges();
      },
    });
  }

  playAgain(): void {
    this.game = null;
    this.me = null;
    this.createGame();
  }

  toggleRules(): void {
    this.showRules = !this.showRules;
  }

  initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() ?? '')
      .join('');
  }

  private async showError(err: any): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: 'No se pudo hacer eso',
      message: err?.error?.message ?? 'Inténtalo de nuevo.',
      buttons: ['OK'],
    });
    await alert.present();
  }
}
