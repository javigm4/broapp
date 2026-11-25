import { AfterViewInit, ChangeDetectorRef, Component, ElementRef, OnDestroy, ViewChild } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { GameService } from '../../core/services/game.service';
import { SoundService } from '../../core/services/sound.service';

type Point = { x: number; y: number };
type Direction = 'up' | 'down' | 'left' | 'right';

const GRID = 18;
const CELL = 16;
const LEVEL_EVERY = 5; // food eaten per level
const START_SPEED_MS = 160;
const MIN_SPEED_MS = 70;

@Component({
  selector: 'app-group-snake',
  templateUrl: './group-snake.page.html',
  styleUrls: ['./group-snake.page.scss'],
  standalone: false,
})
export class GroupSnakePage implements AfterViewInit, OnDestroy {
  @ViewChild('board', { static: true }) boardRef!: ElementRef<HTMLCanvasElement>;
  @ViewChild('joystickBase', { static: true }) joystickBaseRef!: ElementRef<HTMLDivElement>;

  groupId = Number(this.findParam(this.route.snapshot, 'id'));

  score = 0;
  level = 1;
  best = Number(localStorage.getItem('broapp-snake-best') ?? 0);
  running = false;
  gameOver = false;
  karmaEarned = 0;
  stickX = 0;
  stickY = 0;

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  private ctx!: CanvasRenderingContext2D;
  private snake: Point[] = [];
  private direction: Direction = 'right';
  private nextDirection: Direction = 'right';
  private food: Point = { x: 5, y: 5 };
  private timer: ReturnType<typeof setInterval> | null = null;
  private renderFrame: number | null = null;
  private stickActive = false;
  private readonly stickMaxRadius = 26;

  constructor(
    private route: ActivatedRoute,
    private gameService: GameService,
    private sound: SoundService,
    private cd: ChangeDetectorRef
  ) {}

  ngAfterViewInit(): void {
    this.ctx = this.boardRef.nativeElement.getContext('2d')!;
    this.reset();
    this.draw();
  }

  ngOnDestroy(): void {
    if (this.timer) clearInterval(this.timer);
    if (this.renderFrame) cancelAnimationFrame(this.renderFrame);
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  reset(): void {
    this.snake = [
      { x: 8, y: 9 },
      { x: 7, y: 9 },
      { x: 6, y: 9 },
    ];
    this.direction = 'right';
    this.nextDirection = 'right';
    this.score = 0;
    this.level = 1;
    this.karmaEarned = 0;
    this.gameOver = false;
    this.spawnFood();
  }

  start(): void {
    if (this.running) return;
    this.reset();
    this.running = true;
    this.gameOver = false;
    this.scheduleLoop();
    if (this.renderFrame) cancelAnimationFrame(this.renderFrame);
    this.renderFrame = requestAnimationFrame(this.renderTick);
  }

  /**
   * A separate rAF loop purely for redraws (the food glow needs to pulse
   * continuously) — decoupled from tick()'s setInterval, which stays the
   * only thing that ever touches game logic/collision/scoring.
   */
  private renderTick = (): void => {
    if (!this.running) return;
    this.draw();
    this.renderFrame = requestAnimationFrame(this.renderTick);
  };

  private scheduleLoop(): void {
    if (this.timer) clearInterval(this.timer);
    const speed = Math.max(MIN_SPEED_MS, START_SPEED_MS - (this.level - 1) * 12);
    this.timer = setInterval(() => this.tick(), speed);
  }

  private spawnFood(): void {
    let candidate: Point;
    do {
      candidate = { x: Math.floor(Math.random() * GRID), y: Math.floor(Math.random() * GRID) };
    } while (this.snake.some((s) => s.x === candidate.x && s.y === candidate.y));
    this.food = candidate;
  }

  setDirection(dir: Direction): void {
    const opposite: Record<Direction, Direction> = { up: 'down', down: 'up', left: 'right', right: 'left' };
    if (opposite[dir] === this.direction) return;
    this.nextDirection = dir;
  }

  onKeydown(event: KeyboardEvent): void {
    const map: Record<string, Direction> = {
      ArrowUp: 'up',
      ArrowDown: 'down',
      ArrowLeft: 'left',
      ArrowRight: 'right',
    };
    const dir = map[event.key];
    if (dir) {
      event.preventDefault();
      this.setDirection(dir);
    }
  }

  onStickDown(event: PointerEvent): void {
    this.stickActive = true;
    (event.target as HTMLElement).setPointerCapture(event.pointerId);
    this.updateStick(event);
  }

  onStickMove(event: PointerEvent): void {
    if (!this.stickActive) return;
    this.updateStick(event);
  }

  onStickUp(event: PointerEvent): void {
    this.stickActive = false;
    this.stickX = 0;
    this.stickY = 0;
    try {
      (event.target as HTMLElement).releasePointerCapture(event.pointerId);
    } catch {
      // Already released — nothing to do.
    }
  }

  /** Reads the drag offset from the joystick base's own center, clamps the knob to the base radius, and picks a direction past a small dead zone. */
  private updateStick(event: PointerEvent): void {
    const rect = this.joystickBaseRef.nativeElement.getBoundingClientRect();
    const centerX = rect.left + rect.width / 2;
    const centerY = rect.top + rect.height / 2;
    let dx = event.clientX - centerX;
    let dy = event.clientY - centerY;

    const distance = Math.hypot(dx, dy);
    if (distance > this.stickMaxRadius) {
      dx = (dx / distance) * this.stickMaxRadius;
      dy = (dy / distance) * this.stickMaxRadius;
    }

    this.stickX = dx;
    this.stickY = dy;

    const deadZone = 10;
    if (Math.hypot(dx, dy) < deadZone) return;

    if (Math.abs(dx) > Math.abs(dy)) {
      this.setDirection(dx > 0 ? 'right' : 'left');
    } else {
      this.setDirection(dy > 0 ? 'down' : 'up');
    }
  }

  private tick(): void {
    this.direction = this.nextDirection;
    const head = this.snake[0];
    const delta: Record<Direction, Point> = {
      up: { x: 0, y: -1 },
      down: { x: 0, y: 1 },
      left: { x: -1, y: 0 },
      right: { x: 1, y: 0 },
    };
    const next: Point = { x: head.x + delta[this.direction].x, y: head.y + delta[this.direction].y };

    const hitsWall = next.x < 0 || next.y < 0 || next.x >= GRID || next.y >= GRID;
    const hitsSelf = this.snake.some((s) => s.x === next.x && s.y === next.y);

    if (hitsWall || hitsSelf) {
      this.endGame();
      return;
    }

    this.snake.unshift(next);

    if (next.x === this.food.x && next.y === this.food.y) {
      this.score++;
      if (this.score > this.best) {
        this.best = this.score;
        localStorage.setItem('broapp-snake-best', String(this.best));
      }
      this.spawnFood();
      this.sound.play('coin');

      if (this.score % LEVEL_EVERY === 0) {
        this.level++;
        this.claimLevel();
        this.scheduleLoop();
        this.sound.play('levelUp');
      }
    } else {
      this.snake.pop();
    }

    this.draw();
    this.cd.detectChanges();
  }

  private claimLevel(): void {
    this.gameService.claimLevel(this.groupId, 'snake', this.level).subscribe({
      next: (result) => {
        if (result.awarded) {
          this.karmaEarned += 2;
          this.cd.detectChanges();
        }
      },
    });
  }

  private endGame(): void {
    this.running = false;
    this.gameOver = true;
    if (this.timer) clearInterval(this.timer);
    if (this.renderFrame) cancelAnimationFrame(this.renderFrame);
    this.sound.play('gameOver');
    this.draw();
    this.cd.detectChanges();
  }

  private draw(): void {
    const ctx = this.ctx;
    const size = GRID * CELL;
    ctx.clearRect(0, 0, size, size);

    ctx.fillStyle = '#1c1b19';
    ctx.fillRect(0, 0, size, size);

    const pulse = 0.5 + 0.5 * Math.sin(Date.now() / 220);
    const foodCenterX = this.food.x * CELL + CELL / 2;
    const foodCenterY = this.food.y * CELL + CELL / 2;

    ctx.save();
    ctx.globalAlpha = 0.2 + 0.25 * pulse;
    ctx.fillStyle = '#ff5b24';
    ctx.beginPath();
    ctx.arc(foodCenterX, foodCenterY, CELL * 0.55 + pulse * 3, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();

    ctx.fillStyle = '#ff5b24';
    ctx.beginPath();
    ctx.roundRect(this.food.x * CELL + 2, this.food.y * CELL + 2, CELL - 4, CELL - 4, 4);
    ctx.fill();

    this.snake.forEach((segment, i) => {
      ctx.fillStyle = i === 0 ? '#d4ff3a' : '#a7d92b';
      ctx.beginPath();
      ctx.roundRect(segment.x * CELL + 1, segment.y * CELL + 1, CELL - 2, CELL - 2, 4);
      ctx.fill();
    });
  }
}
