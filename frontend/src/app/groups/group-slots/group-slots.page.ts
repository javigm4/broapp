import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { ToastController } from '@ionic/angular';
import { SlotSymbol, SlotsSpinResult } from '../../core/models/slots.model';
import { GroupService } from '../../core/services/group.service';
import { SlotsService } from '../../core/services/slots.service';
import { SoundService } from '../../core/services/sound.service';

const MAX_BET = 300;
const CELL_HEIGHT = 84;
const FILLER_LENGTH = 15;
const REEL_STOP_MS = [900, 1300, 1700];
const SYMBOLS: SlotSymbol[] = ['cherry', 'lemon', 'bell', 'star', 'diamond', 'seven'];

const PAYTABLE: Array<{ symbol: SlotSymbol; triple: number; pair: number }> = [
  { symbol: 'seven', triple: 150, pair: 8 },
  { symbol: 'diamond', triple: 45, pair: 4 },
  { symbol: 'star', triple: 20, pair: 2 },
  { symbol: 'bell', triple: 10, pair: 1.2 },
  { symbol: 'lemon', triple: 6, pair: 0.8 },
  { symbol: 'cherry', triple: 4, pair: 0.5 },
];

interface ReelView {
  strip: SlotSymbol[];
  offset: number;
  spinning: boolean;
}

interface ConfettiPiece {
  id: number;
  left: number;
  delay: number;
  duration: number;
  rotate: number;
  color: string;
}

const CONFETTI_COLORS = ['#d4ff3a', '#ffd34d', '#ff5b24', '#7bd8ff', '#f1eee7'];

@Component({
  selector: 'app-group-slots',
  templateUrl: './group-slots.page.html',
  styleUrls: ['./group-slots.page.scss'],
  standalone: false,
})
export class GroupSlotsPage implements OnInit, OnDestroy {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  maxBet = MAX_BET;
  paytable = PAYTABLE;

  karmaPoints = 0;
  bet = 10;
  loading = true;
  busy = false;
  showPaytable = false;
  showWinBanner = false;
  lastResult: SlotsSpinResult | null = null;
  confetti: ConfettiPiece[] = [];

  reels: ReelView[] = [
    { strip: ['cherry', 'lemon', 'bell'], offset: 0, spinning: false },
    { strip: ['lemon', 'bell', 'star'], offset: 0, spinning: false },
    { strip: ['bell', 'star', 'diamond'], offset: 0, spinning: false },
  ];

  private confettiSeq = 0;
  private pendingTimeouts: ReturnType<typeof setTimeout>[] = [];

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  get outcomeLabel(): string {
    if (!this.lastResult || this.lastResult.outcome === 'none') return 'Sigue intentando';
    const name = this.symbolName(this.lastResult.symbol);
    return this.lastResult.outcome === 'triple' ? `¡Triple de ${name}!` : `Pareja de ${name}`;
  }

  constructor(
    private route: ActivatedRoute,
    private groupService: GroupService,
    private slotsService: SlotsService,
    private sound: SoundService,
    private toastCtrl: ToastController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe({
      next: (group) => {
        this.karmaPoints = group.pivot?.karma_points ?? 0;
        this.bet = Math.min(this.bet, this.karmaPoints || this.bet);
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  ngOnDestroy(): void {
    this.pendingTimeouts.forEach((t) => clearTimeout(t));
  }

  togglePaytable(): void {
    this.showPaytable = !this.showPaytable;
  }

  symbolName(symbol: SlotSymbol | null): string {
    switch (symbol) {
      case 'cherry':
        return 'cerezas';
      case 'lemon':
        return 'limones';
      case 'bell':
        return 'campanas';
      case 'star':
        return 'estrellas';
      case 'diamond':
        return 'diamantes';
      case 'seven':
        return 'sietes';
      default:
        return '';
    }
  }

  spin(): void {
    if (this.busy || this.bet < 1 || this.bet > this.karmaPoints) return;

    this.busy = true;
    this.showWinBanner = false;
    this.cd.detectChanges();

    this.slotsService.spin(this.groupId, this.bet).subscribe({
      next: (result) => {
        this.karmaPoints = result.karma_points;
        this.runSpinAnimation(result);
      },
      error: async (err) => {
        this.busy = false;
        this.cd.detectChanges();
        const toast = await this.toastCtrl.create({
          message: err?.error?.message ?? 'No se pudo girar.',
          duration: 2200,
        });
        await toast.present();
      },
    });
  }

  private runSpinAnimation(result: SlotsSpinResult): void {
    this.reels = result.reels.map((finalThree) => ({
      strip: this.buildStrip(finalThree),
      offset: 0,
      spinning: true,
    }));
    this.sound.play('whoosh');
    this.cd.detectChanges();

    requestAnimationFrame(() => {
      this.reels.forEach((reel) => {
        reel.offset = -(reel.strip.length - 3) * CELL_HEIGHT;
      });
      this.cd.detectChanges();
    });

    REEL_STOP_MS.forEach((ms, i) => {
      this.schedule(() => {
        this.reels[i].spinning = false;
        this.sound.play('click');
        this.cd.detectChanges();

        if (i === REEL_STOP_MS.length - 1) {
          this.finishSpin(result);
        }
      }, ms);
    });
  }

  private finishSpin(result: SlotsSpinResult): void {
    this.busy = false;
    this.lastResult = result;
    this.bet = Math.min(this.bet, this.karmaPoints || this.bet);

    if (result.outcome !== 'none') {
      this.showWinBanner = true;
      this.sound.play(result.outcome === 'triple' ? 'levelUp' : 'coin');

      if (result.outcome === 'triple' && result.symbol === 'seven') {
        this.spawnConfetti();
      }
    } else {
      this.sound.play('error');
    }

    this.cd.detectChanges();
  }

  private buildStrip(finalThree: [SlotSymbol, SlotSymbol, SlotSymbol]): SlotSymbol[] {
    const filler = Array.from({ length: FILLER_LENGTH }, () => SYMBOLS[Math.floor(Math.random() * SYMBOLS.length)]);
    return [...filler, ...finalThree];
  }

  private spawnConfetti(): void {
    this.confetti = Array.from({ length: 30 }, () => ({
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
}
