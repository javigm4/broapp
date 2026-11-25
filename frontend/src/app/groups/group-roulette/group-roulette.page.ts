import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { RouletteBet, RouletteBetType, RouletteResult, RouletteSettledBet } from '../../core/models/roulette.model';
import { GroupService } from '../../core/services/group.service';
import { RouletteService } from '../../core/services/roulette.service';
import { SoundService } from '../../core/services/sound.service';

/** The physical European wheel's pocket order (37 pockets, single zero). */
const WHEEL_ORDER = [
  0, 32, 15, 19, 4, 21, 2, 25, 17, 34, 6, 27, 13, 36, 11, 30, 8, 23, 10, 5, 24, 16, 33, 1, 20, 14, 31, 9, 22, 18, 29,
  7, 28, 12, 35, 3, 26,
];
const RED_NUMBERS = new Set([1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36]);
const CHIP_VALUES = [1, 5, 10, 25, 50];

const WHEEL_DURATION_MS = 4200;
const WHEEL_EXTRA_SPINS = 6;
const BALL_DURATION_MS = 3600;
const BALL_EXTRA_SPINS = 9;
const BALL_TRACK_RADIUS = 122;
const BALL_REST_RADIUS = 100;
const DEFLECTOR_COUNT = 8;
const DEFLECTOR_RADIUS = 119;
const DROP_START_T = 0.62;
const HISTORY_LIMIT = 10;

interface WheelWedge {
  d: string;
  color: 'red' | 'black' | 'green';
  number: number;
  labelX: number;
  labelY: number;
  labelRotation: number;
}

interface Deflector {
  x: number;
  y: number;
  rotation: number;
}

interface OutsideBetOption {
  type: RouletteBetType;
  label: string;
}

const OUTSIDE_BET_LABELS: OutsideBetOption[] = [
  { type: 'red', label: 'Rojo' },
  { type: 'black', label: 'Negro' },
  { type: 'even', label: 'Par' },
  { type: 'odd', label: 'Impar' },
  { type: 'low', label: '1 a 18' },
  { type: 'high', label: '19 a 36' },
  { type: 'dozen1', label: '1ª docena' },
  { type: 'dozen2', label: '2ª docena' },
  { type: 'dozen3', label: '3ª docena' },
  { type: 'col1', label: 'Columna 1' },
  { type: 'col2', label: 'Columna 2' },
  { type: 'col3', label: 'Columna 3' },
];

/** The table grid's three rows, top to bottom — each is one physical column of the wheel (matches col1/col2/col3 in the backend). */
const GRID_ROW_TOP = [3, 6, 9, 12, 15, 18, 21, 24, 27, 30, 33, 36];
const GRID_ROW_MID = [2, 5, 8, 11, 14, 17, 20, 23, 26, 29, 32, 35];
const GRID_ROW_BOTTOM = [1, 4, 7, 10, 13, 16, 19, 22, 25, 28, 31, 34];

/** Pixel geometry of the number grid — must match .number-cell's 26x34 size in the stylesheet. */
const CELL_W = 26;
const CELL_H = 34;
/** How close (px) to a cell's edge a tap must land to count as a split with the neighbour on that side. */
const EDGE_X = 7;
const EDGE_Y = 8;

interface SplitSpot {
  key: string;
  numbers: [number, number];
  left: number;
  top: number;
}

interface BetAction {
  kind: 'outside' | 'straight' | 'split';
  key: string;
  amount: number;
}

function splitKey(a: number, b: number): string {
  return a < b ? `${a}-${b}` : `${b}-${a}`;
}

/** Every boundary on the grid where two numbers touch — horizontally within a row, vertically within a column of three. */
function buildSplitSpots(): SplitSpot[] {
  const spots: SplitSpot[] = [];
  const rows = [GRID_ROW_TOP, GRID_ROW_MID, GRID_ROW_BOTTOM];

  rows.forEach((row, r) => {
    for (let i = 0; i < row.length - 1; i++) {
      const a = row[i];
      const b = row[i + 1];
      spots.push({ key: splitKey(a, b), numbers: [a, b], left: (i + 1) * CELL_W, top: r * CELL_H + CELL_H / 2 });
    }
  });

  for (let i = 0; i < GRID_ROW_TOP.length; i++) {
    spots.push({
      key: splitKey(GRID_ROW_TOP[i], GRID_ROW_MID[i]),
      numbers: [GRID_ROW_TOP[i], GRID_ROW_MID[i]],
      left: i * CELL_W + CELL_W / 2,
      top: CELL_H,
    });
    spots.push({
      key: splitKey(GRID_ROW_MID[i], GRID_ROW_BOTTOM[i]),
      numbers: [GRID_ROW_MID[i], GRID_ROW_BOTTOM[i]],
      left: i * CELL_W + CELL_W / 2,
      top: 2 * CELL_H,
    });
  }

  return spots;
}

@Component({
  selector: 'app-group-roulette',
  templateUrl: './group-roulette.page.html',
  styleUrls: ['./group-roulette.page.scss'],
  standalone: false,
})
export class GroupRoulettePage implements OnInit, OnDestroy {
  groupId = Number(this.findParam(this.route.snapshot, 'id'));

  wedges: WheelWedge[] = this.buildWheel();
  deflectors: Deflector[] = this.buildDeflectors();
  wheelRotation = 0;
  ballRotation = 0;
  ballRadius = BALL_TRACK_RADIUS;

  outsideBets = OUTSIDE_BET_LABELS;
  chipValues = CHIP_VALUES;
  chip = CHIP_VALUES[1];

  gridRowTop = GRID_ROW_TOP;
  gridRowMid = GRID_ROW_MID;
  gridRowBottom = GRID_ROW_BOTTOM;
  gridRows = [GRID_ROW_TOP, GRID_ROW_MID, GRID_ROW_BOTTOM];

  outsideBetAmounts: Partial<Record<RouletteBetType, number>> = {};
  straightBets: Partial<Record<number, number>> = {};
  splitBets: Partial<Record<string, number>> = {};
  splitSpots: SplitSpot[] = buildSplitSpots();

  karmaPoints = 0;
  loading = false;
  spinning = false;
  result: RouletteResult | null = null;
  history: Array<{ number: number; color: 'red' | 'black' | 'green' }> = [];
  showNoMore = false;
  lastBetKey: string | null = null;
  ballBounceAngle = 0;

  private lastBounceSign = 0;
  private noMoreTimeout: ReturnType<typeof setTimeout> | null = null;
  private popTimeout: ReturnType<typeof setTimeout> | null = null;
  private betHistory: BetAction[] = [];

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  get totalWagered(): number {
    const outside = Object.values(this.outsideBetAmounts).reduce((sum: number, amount) => sum + (amount ?? 0), 0);
    const straight = Object.values(this.straightBets).reduce((sum: number, amount) => sum + (amount ?? 0), 0);
    const split = Object.values(this.splitBets).reduce((sum: number, amount) => sum + (amount ?? 0), 0);
    return outside + straight + split;
  }

  get canSpin(): boolean {
    return !this.spinning && this.totalWagered > 0 && this.totalWagered <= this.karmaPoints;
  }

  get canUndo(): boolean {
    return !this.spinning && this.betHistory.length > 0;
  }

  get resultColor(): 'red' | 'black' | 'green' | null {
    return this.result?.result_color ?? null;
  }

  get ballX(): number {
    return 150 + this.ballRadius * Math.cos(((this.ballRotation + this.ballBounceAngle - 90) * Math.PI) / 180);
  }

  get ballY(): number {
    return 150 + this.ballRadius * Math.sin(((this.ballRotation + this.ballBounceAngle - 90) * Math.PI) / 180);
  }


  constructor(
    private route: ActivatedRoute,
    private groupService: GroupService,
    private rouletteService: RouletteService,
    private sound: SoundService,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.loading = true;
    this.groupService.get(this.groupId).subscribe({
      next: (group) => {
        this.karmaPoints = group.pivot?.karma_points ?? 0;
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
    if (this.noMoreTimeout) clearTimeout(this.noMoreTimeout);
    if (this.popTimeout) clearTimeout(this.popTimeout);
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  private buildDeflectors(): Deflector[] {
    const step = 360 / DEFLECTOR_COUNT;
    return Array.from({ length: DEFLECTOR_COUNT }, (_, i) => {
      const angle = i * step;
      const rad = ((angle - 90) * Math.PI) / 180;
      return {
        x: 150 + DEFLECTOR_RADIUS * Math.cos(rad),
        y: 150 + DEFLECTOR_RADIUS * Math.sin(rad),
        rotation: angle,
      };
    });
  }

  private buildWheel(): WheelWedge[] {
    const wedgeAngle = 360 / WHEEL_ORDER.length;
    const cx = 150;
    const cy = 150;
    const radius = 104;
    const labelRadius = radius * 0.78;

    const toXY = (angleDeg: number, r: number) => {
      const rad = (angleDeg - 90) * (Math.PI / 180);
      return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
    };

    return WHEEL_ORDER.map((num, i) => {
      const startAngle = i * wedgeAngle;
      const endAngle = startAngle + wedgeAngle;
      const midAngle = startAngle + wedgeAngle / 2;

      const p1 = toXY(startAngle, radius);
      const p2 = toXY(endAngle, radius);
      const label = toXY(midAngle, labelRadius);

      return {
        d: `M ${cx},${cy} L ${p1.x},${p1.y} A ${radius},${radius} 0 0,1 ${p2.x},${p2.y} Z`,
        color: num === 0 ? 'green' : RED_NUMBERS.has(num) ? 'red' : 'black',
        number: num,
        labelX: label.x,
        labelY: label.y,
        labelRotation: midAngle,
      };
    });
  }

  selectChip(value: number): void {
    this.chip = value;
  }

  addOutsideBet(type: RouletteBetType): void {
    if (this.spinning) return;
    this.outsideBetAmounts[type] = (this.outsideBetAmounts[type] ?? 0) + this.chip;
    this.betHistory.push({ kind: 'outside', key: type, amount: this.chip });
    this.sound.play('click');
    this.popChip(`outside:${type}`);
  }

  addStraightBet(number: number): void {
    if (this.spinning) return;
    this.straightBets[number] = (this.straightBets[number] ?? 0) + this.chip;
    this.betHistory.push({ kind: 'straight', key: String(number), amount: this.chip });
    this.sound.play('click');
    this.popChip(`straight:${number}`);
  }

  addSplitBet(a: number, b: number): void {
    if (this.spinning) return;
    const key = splitKey(a, b);
    this.splitBets[key] = (this.splitBets[key] ?? 0) + this.chip;
    this.betHistory.push({ kind: 'split', key, amount: this.chip });
    this.sound.play('click');
    this.popChip(`split:${key}`);
  }

  /**
   * A tap in the middle of a number is a straight bet; a tap near one of its
   * edges is a split with the neighbour on that side (left/right within the
   * row, up/down within the column). Near a corner, the closer edge wins.
   */
  onNumberCellClick(event: MouseEvent, row: number, col: number): void {
    if (this.spinning) return;
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const x = event.clientX - rect.left;
    const y = event.clientY - rect.top;
    const n = this.gridRows[row][col];

    // Keyboard activation reports (0,0) — treat it as a straight bet.
    if (event.detail === 0) {
      this.addStraightBet(n);
      return;
    }

    const candidates: Array<{ dist: number; threshold: number; r: number; c: number }> = [
      { dist: x, threshold: EDGE_X, r: row, c: col - 1 },
      { dist: rect.width - x, threshold: EDGE_X, r: row, c: col + 1 },
      { dist: y, threshold: EDGE_Y, r: row - 1, c: col },
      { dist: rect.height - y, threshold: EDGE_Y, r: row + 1, c: col },
    ];
    const edge = candidates
      .filter((e) => e.dist < e.threshold && e.r >= 0 && e.r <= 2 && e.c >= 0 && e.c < this.gridRows[0].length)
      .sort((p, q) => p.dist / p.threshold - q.dist / q.threshold)[0];

    if (edge) this.addSplitBet(n, this.gridRows[edge.r][edge.c]);
    else this.addStraightBet(n);
  }

  /** Tapping a chip that's already on the table takes that whole bet off. */
  removeBet(event: Event, chipKey: string): void {
    event.stopPropagation();
    if (this.spinning) return;
    const sep = chipKey.indexOf(':');
    const kind = chipKey.slice(0, sep) as BetAction['kind'];
    const key = chipKey.slice(sep + 1);

    if (kind === 'outside') delete this.outsideBetAmounts[key as RouletteBetType];
    else if (kind === 'straight') delete this.straightBets[Number(key)];
    else delete this.splitBets[key];

    this.betHistory = this.betHistory.filter((b) => !(b.kind === kind && b.key === key));
    this.sound.play('click');
    this.cd.detectChanges();
  }

  /** Pops the single most recent chip placement — not a full clear of that cell. */
  undoLastBet(): void {
    if (!this.canUndo) return;
    const last = this.betHistory.pop() as BetAction;

    if (last.kind === 'outside') {
      const type = last.key as RouletteBetType;
      const remaining = (this.outsideBetAmounts[type] ?? 0) - last.amount;
      if (remaining > 0) this.outsideBetAmounts[type] = remaining;
      else delete this.outsideBetAmounts[type];
    } else if (last.kind === 'straight') {
      const n = Number(last.key);
      const remaining = (this.straightBets[n] ?? 0) - last.amount;
      if (remaining > 0) this.straightBets[n] = remaining;
      else delete this.straightBets[n];
    } else {
      const remaining = (this.splitBets[last.key] ?? 0) - last.amount;
      if (remaining > 0) this.splitBets[last.key] = remaining;
      else delete this.splitBets[last.key];
    }

    this.sound.play('click');
    this.cd.detectChanges();
  }

  /** Re-triggers a brief "chip landing" bounce on this cell even though the element itself never leaves the DOM (its amount just changes) — a timed class toggle stands in for an enter animation here. */
  private popChip(key: string): void {
    if (this.popTimeout) clearTimeout(this.popTimeout);
    this.lastBetKey = key;
    this.popTimeout = setTimeout(() => {
      this.lastBetKey = null;
      this.cd.detectChanges();
    }, 320);
  }

  /** Coarse value tiers so a chip's color reflects roughly how much is riding on it — real tables use fixed per-denomination colors, but bets here are tallied as one running total per cell rather than individual physical chips. */
  chipTier(amount: number | undefined): string {
    const n = amount ?? 0;
    if (n >= 100) return 'tier-black';
    if (n >= 50) return 'tier-purple';
    if (n >= 25) return 'tier-green';
    if (n >= 10) return 'tier-blue';
    if (n >= 5) return 'tier-red';
    return 'tier-grey';
  }

  isWinningNumber(n: number): boolean {
    return !!this.result && this.result.result_number === n;
  }

  isWinningOutside(type: RouletteBetType): boolean {
    if (!this.result) return false;
    const n = this.result.result_number;
    if (n === 0) return false;

    switch (type) {
      case 'red':
        return this.isRed(n);
      case 'black':
        return !this.isRed(n);
      case 'even':
        return n % 2 === 0;
      case 'odd':
        return n % 2 === 1;
      case 'low':
        return n >= 1 && n <= 18;
      case 'high':
        return n >= 19 && n <= 36;
      case 'dozen1':
        return n >= 1 && n <= 12;
      case 'dozen2':
        return n >= 13 && n <= 24;
      case 'dozen3':
        return n >= 25 && n <= 36;
      case 'col1':
        return n % 3 === 1;
      case 'col2':
        return n % 3 === 2;
      case 'col3':
        return n % 3 === 0;
      default:
        return false;
    }
  }

  isWinningSplit(key: string): boolean {
    if (!this.result) return false;
    const [a, b] = key.split('-').map(Number);
    return this.result.result_number === a || this.result.result_number === b;
  }

  clearBets(): void {
    if (this.spinning) return;
    this.outsideBetAmounts = {};
    this.straightBets = {};
    this.splitBets = {};
    this.betHistory = [];
  }

  isRed(num: number): boolean {
    return RED_NUMBERS.has(num);
  }

  spin(): void {
    if (!this.canSpin) return;

    const bets: RouletteBet[] = Object.entries(this.outsideBetAmounts)
      .filter(([, amount]) => (amount ?? 0) > 0)
      .map(([type, amount]) => ({ type: type as RouletteBetType, amount: amount as number }));

    for (const [number, amount] of Object.entries(this.straightBets)) {
      if ((amount ?? 0) > 0) {
        bets.push({ type: 'straight', amount: amount as number, number: Number(number) });
      }
    }

    for (const [key, amount] of Object.entries(this.splitBets)) {
      if ((amount ?? 0) > 0) {
        const numbers = key.split('-').map(Number) as [number, number];
        bets.push({ type: 'split', amount: amount as number, numbers });
      }
    }

    this.spinning = true;
    this.result = null;
    this.showNoMore = true;
    this.sound.play('whoosh');

    if (this.noMoreTimeout) clearTimeout(this.noMoreTimeout);
    this.noMoreTimeout = setTimeout(() => {
      this.showNoMore = false;
      this.cd.detectChanges();
    }, 1300);

    this.rouletteService.spin(this.groupId, bets).subscribe({
      next: (result) => {
        const targetIndex = WHEEL_ORDER.indexOf(result.result_number);
        this.animateSpin(targetIndex, () => {
          this.result = result;
          this.karmaPoints = result.karma_points;
          this.spinning = false;
          this.history = [{ number: result.result_number, color: result.result_color }, ...this.history].slice(
            0,
            HISTORY_LIMIT
          );
          this.sound.play(result.net > 0 ? 'coin' : result.net === 0 ? 'click' : 'error');
          this.cd.detectChanges();
        });
      },
      error: () => {
        this.spinning = false;
        this.cd.detectChanges();
      },
    });
  }

  /**
   * There's no fixed pointer anymore — like a real wheel, it stops at
   * whatever angle it stops at. The wheel's resting angle is picked freely
   * (it doesn't need to deliver the winning wedge to any particular spot);
   * the ball is what actually has to land correctly, so its target angle is
   * derived FROM the wheel's own (already-decided) final angle plus the
   * winning wedge's offset within the wheel — wherever that wedge physically
   * ends up on screen is where the ball has to be. The final phase isn't a
   * smooth glide to the rest radius — it's a damped radial+angular
   * oscillation (a real ball rattles against the deflectors and jostles
   * sideways a few times before actually settling into the pocket), with a
   * tick sound fired on each bounce peak.
   */
  private animateSpin(targetIndex: number, onComplete: () => void): void {
    const wedgeAngle = 360 / WHEEL_ORDER.length;
    const wedgeCenter = targetIndex * wedgeAngle + wedgeAngle / 2;

    const wheelStart = this.wheelRotation;
    const wheelTotalDelta = WHEEL_EXTRA_SPINS * 360 + Math.random() * 360;
    const wheelFinal = wheelStart + wheelTotalDelta;

    const targetBallAngle = (((wheelFinal % 360) + wedgeCenter) % 360 + 360) % 360;
    const ballStart = this.ballRotation;
    const ballCurrentMod = ((ballStart % 360) + 360) % 360;
    const ballDeltaMod = ((ballCurrentMod - targetBallAngle) % 360 + 360) % 360;
    const ballTotalDelta = ballDeltaMod + BALL_EXTRA_SPINS * 360;

    const startTime = performance.now();
    this.lastBounceSign = 0;

    const step = (now: number) => {
      const elapsed = now - startTime;

      const wheelT = Math.min(1, elapsed / WHEEL_DURATION_MS);
      const wheelEased = 1 - Math.pow(1 - wheelT, 4);
      this.wheelRotation = wheelStart + wheelTotalDelta * wheelEased;

      const ballT = Math.min(1, elapsed / BALL_DURATION_MS);
      const ballEased = 1 - Math.pow(1 - ballT, 3);
      this.ballRotation = ballStart - ballTotalDelta * ballEased;

      const dropT = Math.max(0, Math.min(1, (ballT - DROP_START_T) / (1 - DROP_START_T)));

      if (dropT <= 0) {
        this.ballRadius = BALL_TRACK_RADIUS;
        this.ballBounceAngle = 0;
      } else {
        const decay = Math.exp(-4.2 * dropT);
        const oscillation = Math.cos(dropT * Math.PI * 5);
        const bounce = decay * oscillation;

        this.ballRadius = BALL_REST_RADIUS + (BALL_TRACK_RADIUS - BALL_REST_RADIUS) * Math.max(-0.12, bounce);
        this.ballBounceAngle = decay * Math.sin(dropT * Math.PI * 7) * 3.5;

        const sign = Math.sign(bounce);
        if (sign !== 0 && sign !== this.lastBounceSign && decay > 0.08) {
          this.sound.play('click');
        }
        this.lastBounceSign = sign;
      }

      this.cd.detectChanges();

      if (wheelT < 1 || ballT < 1) {
        requestAnimationFrame(step);
      } else {
        this.ballBounceAngle = 0;
        onComplete();
      }
    };

    requestAnimationFrame(step);
  }

  betLabelFor(bet: RouletteSettledBet): string {
    if (bet.type === 'straight') return `Número ${bet.number}`;
    if (bet.type === 'split') return `A caballo ${bet.numbers?.[0]}-${bet.numbers?.[1]}`;
    return this.outsideBets.find((o) => o.type === bet.type)?.label ?? bet.type;
  }

  newRound(): void {
    this.result = null;
    this.clearBets();
  }
}
