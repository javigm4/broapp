import { ChangeDetectorRef, Component } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { SoundService } from '../../core/services/sound.service';

const CARDS = [
  '¿Quién es más probable que se pierda yendo a un sitio con GPS y todo?',
  '¿Quién es más probable que se case primero?',
  '¿Quién es más probable que llegue tarde a su propia boda?',
  '¿Quién es más probable que se haga famoso por accidente?',
  '¿Quién es más probable que sobreviva a un apocalipsis zombi?',
  '¿Quién es más probable que se olvide el cumpleaños de otro del grupo?',
  '¿Quién es más probable que acabe viviendo en otro país?',
  '¿Quién es más probable que se gaste todos sus ahorros en una tontería?',
  '¿Quién es más probable que llore viendo un anuncio de seguros?',
  '¿Quién es más probable que se quede dormido en el cine?',
  '¿Quién es más probable que monte su propia empresa?',
  '¿Quién es más probable que se líe con el ex de otro del grupo?',
  '¿Quién es más probable que gane un reality show?',
  '¿Quién es más probable que se pelee con un desconocido por tonterías?',
  '¿Quién es más probable que acabe hablando con los animales del zoo?',
  '¿Quién es más probable que se tire un pedo en una entrevista de trabajo?',
  '¿Quién es más probable que se crea una teoría de la conspiración?',
  '¿Quién es más probable que se pierda su propio vuelo?',
  '¿Quién es más probable que acabe siendo influencer?',
  '¿Quién es más probable que rompa algo en casa de otro sin decir nada?',
  '¿Quién es más probable que llegue a millonario?',
  '¿Quién es más probable que se enamore de alguien en un grupo de WhatsApp?',
  '¿Quién es más probable que acabe durmiendo en la calle por perder las llaves?',
  '¿Quién es más probable que se meta en política?',
  '¿Quién es más probable que tenga un armario lleno de secretos?',
  '¿Quién es más probable que sobreviva más tiempo solo en una isla?',
  '¿Quién es más probable que acabe siendo el/la primero/a en tener hijos?',
  '¿Quién es más probable que se disfrace mejor en Halloween?',
  '¿Quién es más probable que gane una discusión sin tener razón?',
  '¿Quién es más probable que acabe llorando de risa en el peor momento?',
  '¿Quién es más probable que se tatúe algo random de madrugada?',
  '¿Quién es más probable que se pierda un plan por quedarse dormido?',
  '¿Quién es más probable que acabe siendo streamer?',
  '¿Quién es más probable que le mienta a su madre sobre dónde está?',
  '¿Quién es más probable que se coma algo que no debía en una nevera ajena?',
];

const CARDS_PER_ROUND = 10;

@Component({
  selector: 'app-group-most-likely',
  templateUrl: './group-most-likely.page.html',
  styleUrls: ['./group-most-likely.page.scss'],
  standalone: false,
})
export class GroupMostLikelyPage {
  groupId = Number(this.findParam(this.route.snapshot, 'id'));

  cardIndex = 0;
  cardsSeen = 0;
  round = 0;
  dealing = true;
  showRules = false;
  private deck: string[] = [];

  get card(): string {
    return this.deck[this.cardIndex] ?? '';
  }

  get backHref(): string {
    return `/groups/${this.groupId}/games`;
  }

  constructor(private route: ActivatedRoute, private sound: SoundService, private cd: ChangeDetectorRef) {
    this.shuffleDeck();
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  private shuffleDeck(): void {
    this.deck = [...CARDS];
    for (let i = this.deck.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [this.deck[i], this.deck[j]] = [this.deck[j], this.deck[i]];
    }
    this.cardIndex = 0;
  }

  next(): void {
    this.cardsSeen++;
    this.cardIndex++;

    if (this.cardIndex >= this.deck.length) {
      this.shuffleDeck();
    }

    if (this.cardsSeen % CARDS_PER_ROUND === 0) {
      this.round++;
      this.sound.play('levelUp');
    } else {
      this.sound.play('whoosh');
    }

    this.replayDealAnimation();
    this.cd.detectChanges();
  }

  toggleRules(): void {
    this.showRules = !this.showRules;
  }

  private replayDealAnimation(): void {
    this.dealing = false;
    this.cd.detectChanges();
    requestAnimationFrame(() => {
      this.dealing = true;
      this.cd.detectChanges();
    });
  }
}
