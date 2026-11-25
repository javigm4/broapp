import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController, ToastController } from '@ionic/angular';
import { CheckersCell, CheckersGameState, CheckersOpenGame, CheckersPlayer } from '../../core/models/checkers.model';
import { AuthService } from '../../core/services/auth.service';
import { CheckersService } from '../../core/services/checkers.service';
import { RealtimeService } from '../../core/services/realtime.service';
import { SoundService } from '../../core/services/sound.service';

interface Cell {
  row: number;
  col: number;
}

interface MovingPiece {
  piece: CheckersCell;
  pos: Cell;
}

interface ConfettiPiece {
  id: number;
  left: number;
  delay: number;
  duration: number;
  rotate: number;
  color: string;
}

const ROW_ORDER = [0, 1, 2, 3, 4, 5, 6, 7];
const MOVE_ANIM_MS = 320;
const CAPTURE_FLASH_MS = 480;
const PROMOTE_FLASH_MS = 650;
const CONFETTI_COLORS = ['#d4ff3a', '#ff5b24', '#7bd8ff', '#f1eee7', '#e0b84a'];

@Component({
  selector: 'app-group-checkers',
  templateUrl: './group-checkers.page.html',
  styleUrls: ['./group-checkers.page.scss'],
  standalone: false,
})
export class GroupCheckersPage implements OnInit, OnDestroy {
  groupId = Number(this.route.snapshot.paramMap.get('id'));

  loading = true;
  busy = false;
  game: CheckersGameState | null = null;
  /** What's actually rendered — lags behind `game.board` while a move animation plays. */
  displayBoard: CheckersCell[][] | null = null;
  openGames: CheckersOpenGame[] = [];
  currentUserId: number | null = null;

  selected: Cell | null = null;
  legalTargets: Cell[] = [];

  movingPiece: MovingPiece | null = null;
  hiddenCell: Cell | null = null;
  captureFlashCell: Cell | null = null;
  promoteFlashCell: Cell | null = null;
  confetti: ConfettiPiece[] = [];
  remainingSeconds: number | null = null;

  private stopListening: (() => void) | null = null;
  private confettiSeq = 0;
  private pendingTimeouts: ReturnType<typeof setTimeout>[] = [];
  private countdownInterval: ReturnType<typeof setInterval> | null = null;

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  get myPlayerNum(): 1 | 2 | null {
    if (!this.game || this.currentUserId === null) return null;
    if (this.game.player1.id === this.currentUserId) return 1;
    if (this.game.player2?.id === this.currentUserId) return 2;
    return null;
  }

  get opponent(): CheckersPlayer | null {
    if (!this.game) return null;
    return this.myPlayerNum === 1 ? this.game.player2 : this.game.player1;
  }

  get isMyTurn(): boolean {
    return !!this.game && this.game.turn === this.currentUserId;
  }

  get rowOrder(): number[] {
    return this.myPlayerNum === 2 ? [...ROW_ORDER].reverse() : ROW_ORDER;
  }

  get colOrder(): number[] {
    return this.myPlayerNum === 2 ? [...ROW_ORDER].reverse() : ROW_ORDER;
  }

  get iWon(): boolean {
    return !!this.game && this.game.winner_id === this.currentUserId;
  }

  constructor(
    private route: ActivatedRoute,
    private auth: AuthService,
    private checkersService: CheckersService,
    private realtime: RealtimeService,
    private sound: SoundService,
    private toastCtrl: ToastController,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
    });

    this.load();

    this.stopListening = this.realtime.onGroupEvent<{ game: CheckersGameState }>(
      this.groupId,
      'checkers.updated',
      ({ game }) => {
        if (this.game && game.id === this.game.id) {
          this.selected = null;
          this.legalTargets = [];
          this.applyGame(game);
        } else if (!this.game) {
          this.load();
        }
      }
    );
  }

  ngOnDestroy(): void {
    this.stopListening?.();
    this.pendingTimeouts.forEach((t) => clearTimeout(t));
    this.stopCountdown();

    // Leaving an active real-opponent game forfeits it immediately, so a
    // dropped match can't block the other player forever — a fire-and-forget
    // call since the component is on its way out either way.
    if (this.game && this.game.status === 'active' && !this.game.vs_ai) {
      this.checkersService.resign(this.game.id).subscribe();
    }
  }

  load(): void {
    this.loading = true;
    this.checkersService.mine(this.groupId).subscribe({
      next: ({ game }) => {
        this.loading = false;
        if (game) {
          this.applyGame(game);
        } else {
          this.game = null;
          this.displayBoard = null;
          this.stopCountdown();
          this.loadOpen();
        }
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  private loadOpen(): void {
    this.checkersService.open(this.groupId).subscribe({
      next: ({ games }) => {
        this.openGames = games;
        this.cd.detectChanges();
      },
    });
  }

  search(): void {
    if (this.busy) return;
    this.busy = true;

    this.checkersService.search(this.groupId).subscribe({
      next: ({ game }) => {
        this.busy = false;
        this.applyGame(game);
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        await this.showError(err);
      },
    });
  }

  cancelSearch(): void {
    if (!this.game || this.busy) return;
    this.busy = true;

    this.checkersService.cancel(this.game.id).subscribe({
      next: () => {
        this.game = null;
        this.displayBoard = null;
        this.stopCountdown();
        this.busy = false;
        this.loadOpen();
        this.cd.detectChanges();
      },
      error: () => {
        this.busy = false;
        this.cd.detectChanges();
      },
    });
  }

  playAi(): void {
    if (this.busy) return;
    this.busy = true;

    this.checkersService.playAi(this.groupId).subscribe({
      next: ({ game }) => {
        this.busy = false;
        this.sound.play('whoosh');
        this.applyGame(game);
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        await this.showError(err);
      },
    });
  }

  joinGame(openGame: CheckersOpenGame): void {
    if (this.busy) return;
    this.busy = true;

    this.checkersService.join(openGame.id).subscribe({
      next: ({ game }) => {
        this.busy = false;
        this.sound.play('whoosh');
        this.applyGame(game);
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        await this.showError(err);
      },
    });
  }

  cellClick(row: number, col: number): void {
    if (!this.game || this.game.status !== 'active' || !this.isMyTurn || this.busy || this.movingPiece) return;

    if (this.selected && this.isTarget(row, col)) {
      this.submitMove(this.selected, { row, col });
      return;
    }

    const targets = this.computeTargets(row, col);
    if (targets.length) {
      this.selected = { row, col };
      this.legalTargets = targets;
      this.cd.detectChanges();
      return;
    }

    this.selected = null;
    this.legalTargets = [];
    this.cd.detectChanges();
  }

  pieceOwner(piece: CheckersCell): 1 | 2 | null {
    if (!piece) return null;
    return piece === 'r' || piece === 'R' ? 1 : 2;
  }

  isKingPiece(piece: CheckersCell): boolean {
    return piece === 'R' || piece === 'B';
  }

  /** The server is authoritative on legality (mandatory captures, "ley de cantidad", flying kings) — this just reads its answer for the clicked square. */
  private computeTargets(row: number, col: number): Cell[] {
    if (!this.game) return [];
    return this.game.legal_moves
      .filter((m) => m.from[0] === row && m.from[1] === col)
      .map((m) => ({ row: m.to[0], col: m.to[1] }));
  }

  private submitMove(from: Cell, to: Cell): void {
    if (!this.game) return;
    this.busy = true;
    this.selected = null;
    this.legalTargets = [];

    this.checkersService.move(this.game.id, [from.row, from.col], [to.row, to.col]).subscribe({
      next: ({ game }) => {
        this.busy = false;
        this.applyGame(game);
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        await this.showError(err);
      },
    });
  }

  playAgain(): void {
    this.game = null;
    this.displayBoard = null;
    this.stopCountdown();
    this.load();
  }

  async resign(): Promise<void> {
    if (!this.game || this.game.status !== 'active' || this.busy) return;

    const alert = await this.alertCtrl.create({
      header: '¿Rendirte?',
      message: this.game.vs_ai ? 'Perderás la partida contra la IA.' : `Perderás la partida y ${this.opponent?.name ?? 'tu rival'} se lleva los 5 karma.`,
      buttons: [
        { text: 'Seguir jugando', role: 'cancel' },
        {
          text: 'Rendirme',
          role: 'destructive',
          handler: () => this.doResign(),
        },
      ],
    });
    await alert.present();
  }

  private doResign(): void {
    if (!this.game) return;
    this.busy = true;

    this.checkersService.resign(this.game.id).subscribe({
      next: ({ game }) => {
        this.busy = false;
        this.applyGame(game);
        this.cd.detectChanges();
      },
      error: () => {
        this.busy = false;
        this.cd.detectChanges();
      },
    });
  }

  isDark(row: number, col: number): boolean {
    return (row + col) % 2 === 1;
  }

  isSelected(row: number, col: number): boolean {
    return this.selected?.row === row && this.selected?.col === col;
  }

  isTarget(row: number, col: number): boolean {
    return this.legalTargets.some((t) => t.row === row && t.col === col);
  }

  displayRow(row: number): number {
    return this.myPlayerNum === 2 ? 7 - row : row;
  }

  displayCol(col: number): number {
    return this.myPlayerNum === 2 ? 7 - col : col;
  }

  boardPiece(row: number, col: number): CheckersCell {
    if (this.hiddenCell && this.hiddenCell.row === row && this.hiddenCell.col === col) return null;
    const board = this.displayBoard ?? this.game?.board;
    return board ? board[row][col] : null;
  }

  initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() ?? '')
      .join('');
  }

  /**
   * The heart of the animation layer: diffs the board we're currently
   * showing against the freshly-arrived authoritative one. If it looks like
   * exactly one piece moved (optionally capturing/promoting), the visual
   * update is staged — slide, then reveal the capture/promotion — instead
   * of just snapping to the new state. Anything that doesn't look like a
   * single clean move (first load, a resync) skips straight to the final
   * board with no animation, so a diffing edge case can never leave the
   * board showing something wrong.
   */
  private applyGame(newGame: CheckersGameState): void {
    const prevBoard = this.displayBoard;
    const prevStatus = this.game?.status;
    this.game = newGame;
    this.startCountdown(newGame.status === 'active' ? newGame.turn_deadline : null);

    if (!prevBoard) {
      this.displayBoard = newGame.board;
      this.afterBoardSettled(newGame, prevStatus);
      return;
    }

    const diff = this.diffMove(prevBoard, newGame.board);
    if (!diff) {
      this.displayBoard = newGame.board;
      this.afterBoardSettled(newGame, prevStatus);
      return;
    }

    this.hiddenCell = diff.from;
    this.movingPiece = { piece: diff.piece, pos: diff.from };
    this.cd.detectChanges();

    requestAnimationFrame(() => {
      if (!this.movingPiece) return;
      this.movingPiece = { piece: diff.piece, pos: diff.to };
      this.cd.detectChanges();
    });

    this.schedule(() => {
      this.movingPiece = null;
      this.hiddenCell = null;
      this.displayBoard = newGame.board;
      this.cd.detectChanges();

      if (diff.capturedAt) {
        this.sound.play('pop');
        this.captureFlashCell = diff.capturedAt;
        this.schedule(() => {
          this.captureFlashCell = null;
          this.cd.detectChanges();
        }, CAPTURE_FLASH_MS);
      }

      if (diff.promoted) {
        this.sound.play('levelUp');
        this.promoteFlashCell = diff.to;
        this.schedule(() => {
          this.promoteFlashCell = null;
          this.cd.detectChanges();
        }, PROMOTE_FLASH_MS);
      }

      this.afterBoardSettled(newGame, prevStatus, diff.capturedAt ? undefined : 'click');
    }, MOVE_ANIM_MS);
  }

  private afterBoardSettled(newGame: CheckersGameState, prevStatus: CheckersGameState['status'] | undefined, quietSound?: 'click'): void {
    const justFinished = prevStatus !== 'finished' && newGame.status === 'finished';

    if (justFinished) {
      this.sound.play(this.iWon ? 'levelUp' : 'error');
      if (this.iWon) this.spawnConfetti();
    } else if (quietSound) {
      this.sound.play(quietSound);
    }
  }

  /** Finds the single moved piece (and, if present, the captured piece and a promotion) between two board snapshots — or null if the change doesn't look like exactly one move. */
  private diffMove(
    oldBoard: CheckersCell[][],
    newBoard: CheckersCell[][]
  ): { from: Cell; to: Cell; piece: CheckersCell; capturedAt: Cell | null; promoted: boolean } | null {
    const appeared: Cell[] = [];
    const disappeared: Cell[] = [];

    for (let r = 0; r < 8; r++) {
      for (let c = 0; c < 8; c++) {
        const before = oldBoard[r]?.[c] ?? null;
        const after = newBoard[r]?.[c] ?? null;
        if (before === after) continue;
        if (before && !after) disappeared.push({ row: r, col: c });
        else if (!before && after) appeared.push({ row: r, col: c });
        else return null; // a cell changed piece in place — not a plain move, bail out safely
      }
    }

    if (appeared.length !== 1 || disappeared.length < 1 || disappeared.length > 2) return null;

    const to = appeared[0];
    const destPiece = newBoard[to.row][to.col];
    const destOwner = this.pieceOwner(destPiece);

    let from: Cell | null = null;
    let capturedAt: Cell | null = null;

    for (const d of disappeared) {
      const wasPiece = oldBoard[d.row][d.col];
      if (!from && this.pieceOwner(wasPiece) === destOwner) {
        from = d;
      } else {
        capturedAt = d;
      }
    }

    if (!from) return null;

    const originalPiece = oldBoard[from.row][from.col];
    const promoted = (originalPiece === 'r' || originalPiece === 'b') && this.isKingPiece(destPiece);

    return { from, to, piece: destPiece, capturedAt, promoted };
  }

  private spawnConfetti(): void {
    this.confetti = Array.from({ length: 26 }, () => ({
      id: this.confettiSeq++,
      left: Math.random() * 100,
      delay: Math.random() * 300,
      duration: 1400 + Math.random() * 900,
      rotate: Math.random() * 360,
      color: CONFETTI_COLORS[Math.floor(Math.random() * CONFETTI_COLORS.length)],
    }));

    this.schedule(() => {
      this.confetti = [];
      this.cd.detectChanges();
    }, 2600);
  }

  private schedule(fn: () => void, ms: number): void {
    this.pendingTimeouts.push(setTimeout(fn, ms));
  }

  /** Live per-turn countdown, purely cosmetic — the server enforces the real deadline (lazily on the next request, and via a background sweep), this just shows the player how long they have left. */
  private startCountdown(deadlineIso: string | null): void {
    this.stopCountdown();
    if (!deadlineIso) {
      this.remainingSeconds = null;
      return;
    }

    const deadline = new Date(deadlineIso).getTime();
    const tick = () => {
      const secs = Math.max(0, Math.round((deadline - Date.now()) / 1000));
      this.remainingSeconds = secs;
      this.cd.detectChanges();
      if (secs <= 0) {
        this.stopCountdown();
        this.load();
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

  private async showError(err: any): Promise<void> {
    const toast = await this.toastCtrl.create({
      message: err?.error?.message ?? 'No se pudo hacer eso.',
      duration: 2200,
    });
    await toast.present();
  }
}
