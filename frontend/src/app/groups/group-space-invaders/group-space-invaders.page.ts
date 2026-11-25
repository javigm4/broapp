import { AfterViewInit, ChangeDetectorRef, Component, ElementRef, OnDestroy, ViewChild } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { GameService } from '../../core/services/game.service';
import { SoundService } from '../../core/services/sound.service';

interface Alien {
  baseX: number;
  baseY: number;
  row: number;
  col: number;
  alive: boolean;
}

interface Bullet {
  x: number;
  y: number;
  vy: number;
  friendly: boolean;
}

interface Particle {
  x: number;
  y: number;
  vx: number;
  vy: number;
  life: number;
  maxLife: number;
  color: string;
  size: number;
}

interface Star {
  x: number;
  y: number;
  size: number;
  speed: number;
  phase: number;
}

interface Shield {
  x: number;
  y: number;
  blocks: boolean[][];
}

interface Ufo {
  x: number;
  y: number;
  dir: number;
  bonus: number;
}

interface ScorePopup {
  x: number;
  y: number;
  text: string;
  life: number;
}

const WIDTH = 320;
const HEIGHT = 460;
const PLAYER_Y = HEIGHT - 40;
const PLAYER_W = 26;
const PLAYER_H = 14;
const BULLET_SPEED = 340;
const FIRE_COOLDOWN = 0.32;
const ALIEN_COLS = 8;
const ALIEN_SIZE = 22;
const ALIEN_GAP = 9;
const ALIEN_TOP = 44;
const ALIEN_LEFT = 20;
const ALIEN_DROP = 14;
const ALIEN_MARGIN = 12;
const ALIEN_ROW_COLORS = ['#d4ff3a', '#7bd8ff', '#ff5b24'];
const SHIELD_UNIT = 5;
const SHIELD_MASK = [
  [1, 1, 1, 1, 1, 1],
  [1, 1, 1, 1, 1, 1],
  [1, 1, 0, 0, 1, 1],
  [1, 0, 0, 0, 0, 1],
];
const STAR_COUNT = 70;

@Component({
  selector: 'app-group-space-invaders',
  templateUrl: './group-space-invaders.page.html',
  styleUrls: ['./group-space-invaders.page.scss'],
  standalone: false,
})
export class GroupSpaceInvadersPage implements AfterViewInit, OnDestroy {
  @ViewChild('board', { static: true }) boardRef!: ElementRef<HTMLCanvasElement>;

  groupId = Number(this.findParam(this.route.snapshot, 'id'));

  score = 0;
  best = Number(localStorage.getItem('broapp-invaders-best') ?? 0);
  wave = 1;
  lives = 3;
  running = false;
  gameOver = false;
  karmaEarned = 0;

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  private ctx!: CanvasRenderingContext2D;
  private raf: number | null = null;
  private lastTime = 0;

  private playerX = WIDTH / 2;
  private targetX = WIDTH / 2;
  private keyLeft = false;
  private keyRight = false;
  private fireCooldown = 0;

  private aliens: Alien[] = [];
  private formationX = 0;
  private formationY = 0;
  private alienDir = 1;
  private alienSpeed = 30;
  private alienFireTimer = 1.2;
  private frame = 0;
  private frameTimer = 0;

  private bullets: Bullet[] = [];
  private particles: Particle[] = [];
  private stars: Star[] = [];
  private shields: Shield[] = [];
  private popups: ScorePopup[] = [];

  private ufo: Ufo | null = null;
  private ufoTimer = 8;

  private shakeTime = 0;

  private boardRect: DOMRect | null = null;

  constructor(
    private route: ActivatedRoute,
    private gameService: GameService,
    private sound: SoundService,
    private cd: ChangeDetectorRef
  ) {}

  ngAfterViewInit(): void {
    this.ctx = this.boardRef.nativeElement.getContext('2d')!;
    this.initStars();
    this.reset();
    this.draw();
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

  start(): void {
    if (this.running) return;
    this.reset();
    this.running = true;
    this.gameOver = false;
    this.lastTime = performance.now();
    this.raf = requestAnimationFrame(this.loop);
  }

  private reset(): void {
    this.score = 0;
    this.wave = 1;
    this.lives = 3;
    this.karmaEarned = 0;
    this.gameOver = false;
    this.bullets = [];
    this.particles = [];
    this.popups = [];
    this.playerX = WIDTH / 2;
    this.targetX = WIDTH / 2;
    this.fireCooldown = 0;
    this.ufo = null;
    this.ufoTimer = 10;
    this.shakeTime = 0;
    this.spawnShields();
    this.spawnWave();
  }

  private spawnShields(): void {
    this.shields = [];
    const count = 4;
    const spacing = WIDTH / (count + 1);
    for (let i = 0; i < count; i++) {
      this.shields.push({
        x: spacing * (i + 1) - (SHIELD_MASK[0].length * SHIELD_UNIT) / 2,
        y: PLAYER_Y - 70,
        blocks: SHIELD_MASK.map((row) => row.map((cell) => cell === 1)),
      });
    }
  }

  private spawnWave(): void {
    const rows = Math.min(3 + Math.floor((this.wave - 1) / 2), 6);
    this.aliens = [];
    for (let r = 0; r < rows; r++) {
      for (let c = 0; c < ALIEN_COLS; c++) {
        this.aliens.push({
          baseX: ALIEN_LEFT + c * (ALIEN_SIZE + ALIEN_GAP),
          baseY: ALIEN_TOP + r * (ALIEN_SIZE + ALIEN_GAP),
          row: r,
          col: c,
          alive: true,
        });
      }
    }
    this.formationX = 0;
    this.formationY = 0;
    this.alienDir = 1;
    this.alienSpeed = 26 + this.wave * 4;
    this.alienFireTimer = 1.2;
  }

  private initStars(): void {
    this.stars = Array.from({ length: STAR_COUNT }, () => ({
      x: Math.random() * WIDTH,
      y: Math.random() * HEIGHT,
      size: 0.6 + Math.random() * 1.6,
      speed: 8 + Math.random() * 28,
      phase: Math.random() * Math.PI * 2,
    }));
  }

  // --- Input -----------------------------------------------------------

  onPointerMove(event: PointerEvent): void {
    if (!this.running) return;
    const rect = this.boardRef.nativeElement.getBoundingClientRect();
    const scaleX = WIDTH / rect.width;
    this.targetX = (event.clientX - rect.left) * scaleX;
  }

  onPointerDown(event: PointerEvent): void {
    if (!this.running) {
      this.start();
      return;
    }
    this.onPointerMove(event);
  }

  onKeydown(event: KeyboardEvent): void {
    if (event.key === 'ArrowLeft') {
      this.keyLeft = true;
      event.preventDefault();
    } else if (event.key === 'ArrowRight') {
      this.keyRight = true;
      event.preventDefault();
    } else if (event.code === 'Space') {
      event.preventDefault();
      if (!this.running) this.start();
    }
  }

  onKeyup(event: KeyboardEvent): void {
    if (event.key === 'ArrowLeft') this.keyLeft = false;
    if (event.key === 'ArrowRight') this.keyRight = false;
  }

  // --- Loop --------------------------------------------------------------

  private loop = (now: number): void => {
    if (!this.running) return;

    const dt = Math.min(0.05, (now - this.lastTime) / 1000);
    this.lastTime = now;

    this.update(dt);
    this.draw();

    this.raf = requestAnimationFrame(this.loop);
  };

  private update(dt: number): void {
    this.updatePlayer(dt);
    this.updateAliens(dt);
    this.updateBullets(dt);
    this.updateUfo(dt);
    this.updateParticles(dt);
    this.updatePopups(dt);

    if (this.shakeTime > 0) this.shakeTime -= dt;

    this.cd.detectChanges();
  }

  private updatePlayer(dt: number): void {
    if (this.keyLeft) this.targetX -= 260 * dt;
    if (this.keyRight) this.targetX += 260 * dt;
    this.targetX = Math.max(PLAYER_W / 2, Math.min(WIDTH - PLAYER_W / 2, this.targetX));
    this.playerX += (this.targetX - this.playerX) * Math.min(1, dt * 14);

    this.fireCooldown -= dt;
    if (this.fireCooldown <= 0) {
      this.fireCooldown = FIRE_COOLDOWN;
      this.bullets.push({ x: this.playerX, y: PLAYER_Y - PLAYER_H, vy: -BULLET_SPEED, friendly: true });
      this.sound.play('click');
    }
  }

  private updateAliens(dt: number): void {
    const alive = this.aliens.filter((a) => a.alive);
    if (!alive.length) {
      this.wave++;
      this.claimWave();
      this.spawnWave();
      this.sound.play('levelUp');
      return;
    }

    const aliveFraction = alive.length / this.aliens.length;
    const speed = this.alienSpeed * (1 + (1 - aliveFraction) * 1.6);

    this.formationX += this.alienDir * speed * dt;

    const minX = Math.min(...alive.map((a) => a.baseX)) + this.formationX;
    const maxX = Math.max(...alive.map((a) => a.baseX)) + ALIEN_SIZE + this.formationX;

    if (maxX > WIDTH - ALIEN_MARGIN || minX < ALIEN_MARGIN) {
      this.alienDir *= -1;
      this.formationX = Math.max(ALIEN_MARGIN - Math.min(...alive.map((a) => a.baseX)), Math.min(WIDTH - ALIEN_MARGIN - Math.max(...alive.map((a) => a.baseX)) - ALIEN_SIZE, this.formationX));
      this.formationY += ALIEN_DROP;
    }

    this.frameTimer += dt;
    if (this.frameTimer > 0.45) {
      this.frameTimer = 0;
      this.frame = this.frame === 0 ? 1 : 0;
    }

    const lowestY = Math.max(...alive.map((a) => a.baseY)) + this.formationY;
    if (lowestY + ALIEN_SIZE >= PLAYER_Y) {
      this.endGame();
      return;
    }

    this.alienFireTimer -= dt;
    const fireInterval = Math.max(0.35, 1.3 - this.wave * 0.06);
    if (this.alienFireTimer <= 0) {
      this.alienFireTimer = fireInterval * (0.6 + Math.random() * 0.8);
      this.alienShoot(alive);
    }
  }

  /** Fires from a random column's lowest surviving alien — the one that would actually have a clear shot. */
  private alienShoot(alive: Alien[]): void {
    const byCol = new Map<number, Alien>();
    for (const a of alive) {
      const current = byCol.get(a.col);
      if (!current || a.baseY > current.baseY) byCol.set(a.col, a);
    }
    const shooters = Array.from(byCol.values());
    if (!shooters.length) return;

    const shooter = shooters[Math.floor(Math.random() * shooters.length)];
    const x = shooter.baseX + this.formationX + ALIEN_SIZE / 2;
    const y = shooter.baseY + this.formationY + ALIEN_SIZE;
    this.bullets.push({ x, y, vy: 150 + this.wave * 6, friendly: false });
  }

  private updateBullets(dt: number): void {
    for (const bullet of this.bullets) {
      bullet.y += bullet.vy * dt;
    }
    this.bullets = this.bullets.filter((b) => b.y > -20 && b.y < HEIGHT + 20);

    for (const bullet of this.bullets) {
      if (this.hitShield(bullet)) {
        bullet.y = -9999;
        continue;
      }

      if (bullet.friendly) {
        this.checkBulletVsAliens(bullet);
        this.checkBulletVsUfo(bullet);
      } else if (this.checkBulletVsPlayer(bullet)) {
        bullet.y = -9999;
      }
    }
    this.bullets = this.bullets.filter((b) => b.y > -200);
  }

  private hitShield(bullet: Bullet): boolean {
    for (const shield of this.shields) {
      const localX = bullet.x - shield.x;
      const localY = bullet.y - shield.y;
      if (localX < 0 || localY < 0) continue;
      const col = Math.floor(localX / SHIELD_UNIT);
      const row = Math.floor(localY / SHIELD_UNIT);
      if (row < 0 || row >= shield.blocks.length || col < 0 || col >= shield.blocks[0].length) continue;
      if (shield.blocks[row][col]) {
        shield.blocks[row][col] = false;
        this.spawnParticles(bullet.x, bullet.y, '#a39e93', 4);
        return true;
      }
    }
    return false;
  }

  private checkBulletVsAliens(bullet: Bullet): void {
    for (const alien of this.aliens) {
      if (!alien.alive) continue;
      const x = alien.baseX + this.formationX;
      const y = alien.baseY + this.formationY;
      if (bullet.x > x && bullet.x < x + ALIEN_SIZE && bullet.y > y && bullet.y < y + ALIEN_SIZE) {
        alien.alive = false;
        bullet.y = -9999;
        const points = alien.row === 0 ? 30 : alien.row === 1 ? 20 : 10;
        this.score += points;
        if (this.score > this.best) {
          this.best = this.score;
          localStorage.setItem('broapp-invaders-best', String(this.best));
        }
        this.spawnParticles(x + ALIEN_SIZE / 2, y + ALIEN_SIZE / 2, ALIEN_ROW_COLORS[alien.row % 3], 10);
        this.sound.play('pop');
        return;
      }
    }
  }

  private checkBulletVsUfo(bullet: Bullet): void {
    if (!this.ufo) return;
    const u = this.ufo;
    if (bullet.x > u.x - 16 && bullet.x < u.x + 16 && bullet.y > u.y - 8 && bullet.y < u.y + 8) {
      this.score += u.bonus;
      if (this.score > this.best) {
        this.best = this.score;
        localStorage.setItem('broapp-invaders-best', String(this.best));
      }
      this.spawnParticles(u.x, u.y, '#ff5b24', 14);
      this.popups.push({ x: u.x, y: u.y, text: `+${u.bonus}`, life: 0.9 });
      this.sound.play('success');
      this.ufo = null;
      bullet.y = -9999;
    }
  }

  private checkBulletVsPlayer(bullet: Bullet): boolean {
    if (bullet.x > this.playerX - PLAYER_W / 2 && bullet.x < this.playerX + PLAYER_W / 2 && bullet.y > PLAYER_Y - PLAYER_H && bullet.y < PLAYER_Y + 6) {
      this.loseLife();
      return true;
    }
    return false;
  }

  private loseLife(): void {
    this.lives--;
    this.shakeTime = 0.35;
    this.spawnParticles(this.playerX, PLAYER_Y, '#ff5b24', 16);
    this.sound.play('error');
    if (this.lives <= 0) {
      this.endGame();
    }
  }

  private updateUfo(dt: number): void {
    if (this.ufo) {
      this.ufo.x += this.ufo.dir * 70 * dt;
      if (this.ufo.x < -20 || this.ufo.x > WIDTH + 20) this.ufo = null;
      return;
    }

    this.ufoTimer -= dt;
    if (this.ufoTimer <= 0) {
      const dir = Math.random() > 0.5 ? 1 : -1;
      this.ufo = { x: dir > 0 ? -20 : WIDTH + 20, y: 26, dir, bonus: [100, 150, 200, 300][Math.floor(Math.random() * 4)] };
      this.ufoTimer = 14 + Math.random() * 10;
    }
  }

  private spawnParticles(x: number, y: number, color: string, count: number): void {
    for (let i = 0; i < count; i++) {
      const angle = Math.random() * Math.PI * 2;
      const speed = 40 + Math.random() * 90;
      this.particles.push({
        x,
        y,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed,
        life: 0.4 + Math.random() * 0.2,
        maxLife: 0.5,
        color,
        size: 1.5 + Math.random() * 2,
      });
    }
  }

  private updateParticles(dt: number): void {
    for (const p of this.particles) {
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.life -= dt;
    }
    this.particles = this.particles.filter((p) => p.life > 0);
  }

  private updatePopups(dt: number): void {
    for (const popup of this.popups) {
      popup.y -= 30 * dt;
      popup.life -= dt;
    }
    this.popups = this.popups.filter((p) => p.life > 0);
  }

  /** 1 karma per wave cleared, every run. */
  private claimWave(): void {
    this.gameService.claimLevel(this.groupId, 'space-invaders', this.wave, 1).subscribe({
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
    this.draw();
    this.cd.detectChanges();
  }

  // --- Rendering -----------------------------------------------------------

  private draw(): void {
    const ctx = this.ctx;
    const shakeX = this.shakeTime > 0 ? (Math.random() - 0.5) * 6 : 0;
    const shakeY = this.shakeTime > 0 ? (Math.random() - 0.5) * 6 : 0;

    ctx.save();
    ctx.clearRect(0, 0, WIDTH, HEIGHT);
    ctx.fillStyle = '#0c0c0b';
    ctx.fillRect(0, 0, WIDTH, HEIGHT);
    ctx.translate(shakeX, shakeY);

    this.drawStars();
    this.drawShields();
    this.drawAliens();
    if (this.ufo) this.drawUfo(this.ufo);
    this.drawBullets();
    this.drawParticles();
    if (this.running || this.score > 0) this.drawPlayer();
    this.drawPopups();

    ctx.restore();
  }

  private drawStars(): void {
    const ctx = this.ctx;
    const t = performance.now() / 500;
    for (const star of this.stars) {
      star.y += star.speed * 0.016;
      if (star.y > HEIGHT) star.y = 0;
      const twinkle = 0.5 + 0.5 * Math.sin(t + star.phase);
      ctx.fillStyle = `rgba(241,238,231,${0.25 + twinkle * 0.5})`;
      ctx.fillRect(star.x, star.y, star.size, star.size);
    }
  }

  private drawShields(): void {
    const ctx = this.ctx;
    ctx.fillStyle = '#7bd8ff';
    for (const shield of this.shields) {
      shield.blocks.forEach((row, r) => {
        row.forEach((alive, c) => {
          if (!alive) return;
          ctx.fillRect(shield.x + c * SHIELD_UNIT, shield.y + r * SHIELD_UNIT, SHIELD_UNIT - 0.5, SHIELD_UNIT - 0.5);
        });
      });
    }
  }

  private drawAliens(): void {
    for (const alien of this.aliens) {
      if (!alien.alive) continue;
      const x = alien.baseX + this.formationX + ALIEN_SIZE / 2;
      const y = alien.baseY + this.formationY + ALIEN_SIZE / 2;
      this.drawInvaderSprite(x, y, ALIEN_SIZE, alien.row % 3, this.frame, ALIEN_ROW_COLORS[alien.row % 3]);
    }
  }

  private drawInvaderSprite(cx: number, cy: number, size: number, type: number, frame: number, color: string): void {
    const ctx = this.ctx;
    const s = size / 8;
    const px = (gx: number, gy: number, gw = 1, gh = 1) => {
      ctx.fillRect(cx - size / 2 + gx * s, cy - size / 2 + gy * s, gw * s, gh * s);
    };

    ctx.fillStyle = color;
    px(2, 1, 4, 1);
    px(1, 2, 6, 1);
    px(0, 3, 8, 2);
    px(1, 5, 6, 1);

    ctx.fillStyle = '#0c0c0b';
    px(2, 3, 1, 1);
    px(5, 3, 1, 1);

    ctx.fillStyle = color;
    if (frame === 0) {
      px(0, 6, 1, 1);
      px(7, 6, 1, 1);
      if (type === 0) {
        px(1, 0, 1, 1);
        px(6, 0, 1, 1);
      }
    } else {
      px(1, 6, 1, 1);
      px(6, 6, 1, 1);
      if (type === 0) {
        px(2, 0, 1, 1);
        px(5, 0, 1, 1);
      }
    }
  }

  private drawUfo(ufo: Ufo): void {
    const ctx = this.ctx;
    ctx.save();
    ctx.fillStyle = '#ff5b24';
    ctx.beginPath();
    ctx.ellipse(ufo.x, ufo.y, 16, 7, 0, 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = '#f1eee7';
    ctx.beginPath();
    ctx.ellipse(ufo.x, ufo.y - 4, 8, 5, 0, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
  }

  private drawBullets(): void {
    const ctx = this.ctx;
    for (const bullet of this.bullets) {
      ctx.fillStyle = bullet.friendly ? '#d4ff3a' : '#ff5b24';
      ctx.save();
      ctx.shadowColor = ctx.fillStyle as string;
      ctx.shadowBlur = 6;
      ctx.fillRect(bullet.x - 1.5, bullet.y - 6, 3, 10);
      ctx.restore();
    }
  }

  private drawParticles(): void {
    const ctx = this.ctx;
    for (const p of this.particles) {
      ctx.globalAlpha = Math.max(0, p.life / p.maxLife);
      ctx.fillStyle = p.color;
      ctx.fillRect(p.x - p.size / 2, p.y - p.size / 2, p.size, p.size);
    }
    ctx.globalAlpha = 1;
  }

  private drawPlayer(): void {
    const ctx = this.ctx;
    const w = PLAYER_W;
    const h = PLAYER_H;
    const s = w / 11;
    const px = (gx: number, gy: number, gw = 1, gh = 1) => {
      ctx.fillRect(this.playerX - w / 2 + gx * s, PLAYER_Y - h / 2 + gy * s, gw * s, gh * s);
    };

    ctx.save();
    ctx.shadowColor = '#d4ff3a';
    ctx.shadowBlur = 5;
    ctx.fillStyle = '#d4ff3a';
    px(5, 0, 1, 2);
    px(3, 2, 5, 1);
    px(1, 3, 9, 1);
    px(0, 4, 11, 2);
    ctx.restore();
  }

  private drawPopups(): void {
    const ctx = this.ctx;
    ctx.font = 'bold 13px monospace';
    ctx.textAlign = 'center';
    for (const popup of this.popups) {
      ctx.globalAlpha = Math.max(0, popup.life / 0.9);
      ctx.fillStyle = '#ff5b24';
      ctx.fillText(popup.text, popup.x, popup.y);
    }
    ctx.globalAlpha = 1;
    ctx.textAlign = 'left';
  }
}
