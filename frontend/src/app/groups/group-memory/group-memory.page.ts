import { ChangeDetectorRef, Component } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { GameService } from '../../core/services/game.service';
import { SoundService } from '../../core/services/sound.service';

interface Card {
  icon: string;
  matched: boolean;
  flipped: boolean;
}

const ICONS = [
  'star', 'heart', 'flash', 'flame', 'rocket', 'planet', 'skull', 'diamond',
];

const START_LIVES = 5;

@Component({
  selector: 'app-group-memory',
  templateUrl: './group-memory.page.html',
  styleUrls: ['./group-memory.page.scss'],
  standalone: false,
})
export class GroupMemoryPage {
  groupId = Number(this.findParam(this.route.snapshot, 'id'));

  cards: Card[] = [];
  moves = 0;
  level = 0;
  karmaEarned = 0;
  won = false;
  lost = false;
  lives = START_LIVES;
  mismatchIndexes: number[] = [];
  private openIndexes: number[] = [];
  private busy = false;

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  constructor(
    private route: ActivatedRoute,
    private gameService: GameService,
    private sound: SoundService,
    private cd: ChangeDetectorRef
  ) {
    this.newGame();
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  newGame(): void {
    const pairs = [...ICONS, ...ICONS];
    for (let i = pairs.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [pairs[i], pairs[j]] = [pairs[j], pairs[i]];
    }
    this.cards = pairs.map((icon) => ({ icon, matched: false, flipped: false }));
    this.moves = 0;
    this.won = false;
    this.lost = false;
    this.lives = START_LIVES;
    this.openIndexes = [];
    this.mismatchIndexes = [];
    this.busy = false;
  }

  flip(index: number): void {
    if (this.busy || this.won || this.lost || this.cards[index].flipped || this.cards[index].matched) return;

    this.cards[index].flipped = true;
    this.openIndexes.push(index);
    this.sound.play('flip');

    if (this.openIndexes.length < 2) return;

    this.moves++;
    const [a, b] = this.openIndexes;

    if (this.cards[a].icon === this.cards[b].icon) {
      this.cards[a].matched = true;
      this.cards[b].matched = true;
      this.openIndexes = [];
      this.sound.play('success');

      if (this.cards.every((c) => c.matched)) {
        this.won = true;
        this.level++;
        this.claimLevel();
        this.sound.play('levelUp');
      }
    } else {
      this.busy = true;
      this.lives--;
      this.mismatchIndexes = [a, b];
      this.sound.play('error');

      setTimeout(() => {
        this.cards[a].flipped = false;
        this.cards[b].flipped = false;
        this.openIndexes = [];
        this.mismatchIndexes = [];
        this.busy = false;

        if (this.lives <= 0) {
          this.lost = true;
          this.sound.play('gameOver');
        }

        this.cd.detectChanges();
      }, 700);
    }
  }

  private claimLevel(): void {
    this.gameService.claimLevel(this.groupId, 'memory', this.level).subscribe({
      next: (result) => {
        if (result.awarded) {
          this.karmaEarned += 2;
          this.cd.detectChanges();
        }
      },
    });
  }
}
