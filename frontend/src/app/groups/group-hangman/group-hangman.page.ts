import { ChangeDetectorRef, Component } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { GameService } from '../../core/services/game.service';
import { SoundService } from '../../core/services/sound.service';

const WORDS = [
  'ESTRECHO', 'PIRATAS', 'GRUPO', 'KARMA', 'CONFESION', 'RETO', 'VOTACION',
  'CONTADOR', 'AMISTAD', 'PLAYA', 'VIAJE', 'FIESTA', 'MUSICA', 'PELICULA',
  'DEPORTE', 'VERANO', 'INVIERNO', 'MONTAÑA', 'CIUDAD', 'ESTRELLA', 'CAMINO',
  'AVENTURA', 'TESORO', 'BARCO', 'ISLA', 'CAPITAN', 'MAPA', 'BRUJULA',
  'LEYENDA', 'MISTERIO', 'RESACA', 'BOTELLIN', 'FUTBOL', 'CERVEZA', 'TAPAS',
  'CANCION', 'BAILE', 'DISCOTECA', 'CONCIERTO', 'FOTOGRAFIA', 'RECUERDO',
  'ANECDOTA', 'MENTIRA', 'SECRETO', 'RISA', 'ABRAZO', 'DESPEDIDA', 'REGRESO',
  'CUMPLEAÑOS', 'REGALO', 'SORPRESA', 'DISFRAZ', 'CARNAVAL', 'HOGUERA',
  'ACAMPADA', 'PESCADOR', 'SIRENA', 'NAUFRAGIO', 'COFRE', 'ESPADA', 'DUENDE',
  'FANTASMA', 'VAMPIRO', 'DRAGON', 'CASTILLO', 'BOSQUE', 'CASCADA', 'VOLCAN',
  'DESIERTO', 'GLACIAR', 'SABANA', 'JUNGLA', 'COMETA', 'GALAXIA', 'ECLIPSE',
];

const ALPHABET = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ'.split('');
const MAX_WRONG = 6;

@Component({
  selector: 'app-group-hangman',
  templateUrl: './group-hangman.page.html',
  styleUrls: ['./group-hangman.page.scss'],
  standalone: false,
})
export class GroupHangmanPage {
  groupId = Number(this.findParam(this.route.snapshot, 'id'));
  alphabet = ALPHABET;

  word = '';
  guessed = new Set<string>();
  wrongCount = 0;
  level = 0;
  karmaEarned = 0;
  status: 'playing' | 'won' | 'lost' = 'playing';

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  constructor(
    private route: ActivatedRoute,
    private gameService: GameService,
    private sound: SoundService,
    private cd: ChangeDetectorRef
  ) {
    this.newWord();
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  get displayWord(): string {
    return this.word
      .split('')
      .map((letter) => (this.guessed.has(letter) ? letter : '_'))
      .join(' ');
  }

  newWord(): void {
    let next = this.word;
    while (next === this.word && WORDS.length > 1) {
      next = WORDS[Math.floor(Math.random() * WORDS.length)];
    }
    this.word = next;
    this.guessed = new Set<string>();
    this.wrongCount = 0;
    this.status = 'playing';
  }

  trackByIndex(index: number): number {
    return index;
  }

  guess(letter: string): void {
    if (this.status !== 'playing' || this.guessed.has(letter)) return;

    this.guessed.add(letter);

    if (!this.word.includes(letter)) {
      this.wrongCount++;
      if (this.wrongCount >= MAX_WRONG) {
        this.status = 'lost';
        this.sound.play('gameOver');
      } else {
        this.sound.play('error');
      }
    } else if (this.word.split('').every((l) => this.guessed.has(l))) {
      this.status = 'won';
      this.level++;
      this.claimLevel();
      this.sound.play('success');
    } else {
      this.sound.play('pop');
    }

    this.cd.detectChanges();
  }

  private claimLevel(): void {
    this.gameService.claimLevel(this.groupId, 'hangman', this.level).subscribe({
      next: (result) => {
        if (result.awarded) {
          this.karmaEarned += 2;
          this.cd.detectChanges();
        }
      },
    });
  }
}
