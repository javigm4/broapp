import { AfterViewInit, ChangeDetectorRef, Component, ElementRef, OnDestroy, ViewChild } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { GameService } from '../../core/services/game.service';
import { GroupService } from '../../core/services/group.service';
import { SoundService } from '../../core/services/sound.service';

interface Pipe {
  x: number;
  gapY: number;
  passed: boolean;
}

const WIDTH = 300;
const HEIGHT = 420;
const BIRD_X = 60;
const BIRD_RADIUS = 18;
const GRAVITY = 0.45;
const FLAP_VELOCITY = -7.5;
const PIPE_WIDTH = 52;
const PIPE_GAP = 130;
const PIPE_SPEED = 2.2;
const PIPE_SPACING = 190;
const GRACE_FRAMES = 30; // ~0.5s at 60fps — no gravity/collision right after a (re)start, so a fresh life isn't an instant drop.

@Component({
  selector: 'app-group-flappy',
  templateUrl: './group-flappy.page.html',
  styleUrls: ['./group-flappy.page.scss'],
  standalone: false,
})
export class GroupFlappyPage implements AfterViewInit, OnDestroy {
  @ViewChild('board', { static: true }) boardRef!: ElementRef<HTMLCanvasElement>;

  groupId = Number(this.findParam(this.route.snapshot, 'id'));

  score = 0;
  best = Number(localStorage.getItem('broapp-flappy-best') ?? 0);
  karmaEarned = 0;
  running = false;
  gameOver = false;

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  private ctx!: CanvasRenderingContext2D;
  private birdY = HEIGHT / 2;
  private velocity = 0;
  private pipes: Pipe[] = [];
  private frame = 0;
  private raf: number | null = null;
  private avatarUrls: string[] = [];
  private birdImage: HTMLImageElement | null = null;

  constructor(
    private route: ActivatedRoute,
    private gameService: GameService,
    private groupService: GroupService,
    private sound: SoundService,
    private cd: ChangeDetectorRef
  ) {}

  ngAfterViewInit(): void {
    this.ctx = this.boardRef.nativeElement.getContext('2d')!;
    this.groupService.get(this.groupId).subscribe({
      next: (group) => {
        this.avatarUrls = (group.members ?? []).map((m) => m.avatar_url).filter((url): url is string => !!url);
        this.pickBirdImage();
        this.reset();
        this.draw();
      },
      error: () => {
        this.reset();
        this.draw();
      },
    });
  }

  ngOnDestroy(): void {
    if (this.raf) cancelAnimationFrame(this.raf);
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  /** A fresh random member photo each life — falls back to the lime dot if nobody in the group has one. */
  private pickBirdImage(): void {
    if (!this.avatarUrls.length) {
      this.birdImage = null;
      return;
    }

    // No crossOrigin here on purpose — drawImage() still works on a
    // "tainted" cross-origin canvas, and requesting CORS mode would make the
    // image fail to load outright if the photo host doesn't send CORS
    // headers (we never read pixels back, so tainting doesn't matter).
    const url = this.avatarUrls[Math.floor(Math.random() * this.avatarUrls.length)];
    const img = new Image();
    img.src = url;
    this.birdImage = img;
  }

  reset(): void {
    this.birdY = HEIGHT / 2;
    this.velocity = 0;
    this.pipes = [{ x: WIDTH + 40, gapY: this.randomGapY(), passed: false }];
    this.frame = 0;
    this.score = 0;
    this.karmaEarned = 0;
    this.gameOver = false;
  }

  start(): void {
    if (this.running) return;
    this.pickBirdImage();
    this.reset();
    this.running = true;
    this.gameOver = false;
    this.loop();
  }

  flap(): void {
    if (!this.running) {
      this.start();
      return;
    }
    this.velocity = FLAP_VELOCITY;
    this.sound.play('whoosh');
  }

  onKeydown(event: KeyboardEvent): void {
    if (event.code === 'Space' || event.key === 'ArrowUp') {
      event.preventDefault();
      this.flap();
    }
  }

  private randomGapY(): number {
    const margin = 60;
    return margin + Math.random() * (HEIGHT - margin * 2 - PIPE_GAP);
  }

  private loop = (): void => {
    if (!this.running) return;

    this.frame++;

    if (this.frame > GRACE_FRAMES) {
      this.velocity += GRAVITY;
      this.birdY += this.velocity;
    }

    this.pipes.forEach((pipe) => (pipe.x -= PIPE_SPEED));

    if (this.pipes[this.pipes.length - 1].x < WIDTH - PIPE_SPACING) {
      this.pipes.push({ x: WIDTH + 20, gapY: this.randomGapY(), passed: false });
    }

    this.pipes = this.pipes.filter((pipe) => pipe.x > -PIPE_WIDTH);

    for (const pipe of this.pipes) {
      if (!pipe.passed && pipe.x + PIPE_WIDTH < BIRD_X) {
        pipe.passed = true;
        this.score++;
        if (this.score > this.best) {
          this.best = this.score;
          localStorage.setItem('broapp-flappy-best', String(this.best));
        }
        this.claimPoint(this.score);
        this.sound.play('coin');
      }
    }

    if (this.frame > GRACE_FRAMES && this.checkCollision()) {
      this.endGame();
      return;
    }

    this.draw();
    this.cd.detectChanges();
    this.raf = requestAnimationFrame(this.loop);
  };

  private checkCollision(): boolean {
    if (this.birdY - BIRD_RADIUS < 0 || this.birdY + BIRD_RADIUS > HEIGHT) return true;

    for (const pipe of this.pipes) {
      const withinX = BIRD_X + BIRD_RADIUS > pipe.x && BIRD_X - BIRD_RADIUS < pipe.x + PIPE_WIDTH;
      if (!withinX) continue;

      const withinGap = this.birdY - BIRD_RADIUS > pipe.gapY && this.birdY + BIRD_RADIUS < pipe.gapY + PIPE_GAP;
      if (!withinGap) return true;
    }

    return false;
  }

  /** 1 karma per pipe, every run — no "only your first time reaching this score" gate. */
  private claimPoint(point: number): void {
    this.gameService.claimLevel(this.groupId, 'flappy', point, 1).subscribe({
      next: (result) => {
        if (result.awarded) {
          this.karmaEarned += result.karma_awarded;
          this.cd.detectChanges();
        }
      },
    });
  }

  private endGame(): void {
    this.running = false;
    this.gameOver = true;
    if (this.raf) cancelAnimationFrame(this.raf);
    this.sound.play('gameOver');
    this.cd.detectChanges();
  }

  private draw(): void {
    const ctx = this.ctx;
    ctx.clearRect(0, 0, WIDTH, HEIGHT);

    ctx.fillStyle = '#1c1b19';
    ctx.fillRect(0, 0, WIDTH, HEIGHT);

    ctx.fillStyle = '#3a3833';
    for (const pipe of this.pipes) {
      ctx.fillRect(pipe.x, 0, PIPE_WIDTH, pipe.gapY);
      ctx.fillRect(pipe.x, pipe.gapY + PIPE_GAP, PIPE_WIDTH, HEIGHT - pipe.gapY - PIPE_GAP);
    }

    // Nose dips as it falls and lifts on a flap — clamped asymmetrically
    // since a real flappy-bird tilt drops further than it ever lifts.
    const tilt = Math.max(-0.5, Math.min(1.1, this.velocity * 0.09));

    ctx.save();
    ctx.translate(BIRD_X, this.birdY);
    ctx.rotate(tilt);
    ctx.translate(-BIRD_X, -this.birdY);
    ctx.beginPath();
    ctx.arc(BIRD_X, this.birdY, BIRD_RADIUS, 0, Math.PI * 2);
    ctx.clip();

    if (this.birdImage && this.birdImage.complete && this.birdImage.naturalWidth > 0) {
      ctx.drawImage(this.birdImage, BIRD_X - BIRD_RADIUS, this.birdY - BIRD_RADIUS, BIRD_RADIUS * 2, BIRD_RADIUS * 2);
    } else {
      ctx.fillStyle = '#d4ff3a';
      ctx.fillRect(BIRD_X - BIRD_RADIUS, this.birdY - BIRD_RADIUS, BIRD_RADIUS * 2, BIRD_RADIUS * 2);
    }
    ctx.restore();

    ctx.strokeStyle = '#d4ff3a';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.arc(BIRD_X, this.birdY, BIRD_RADIUS, 0, Math.PI * 2);
    ctx.stroke();
  }
}
