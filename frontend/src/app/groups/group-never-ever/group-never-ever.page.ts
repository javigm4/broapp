import { ChangeDetectorRef, Component } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { SoundService } from '../../core/services/sound.service';

const CARDS = [
  'Yo nunca nunca he mandado un audio de más de 5 minutos quejándome de alguien de este grupo.',
  'Yo nunca nunca me he hecho el dormido para no tener que hablar con alguien.',
  'Yo nunca nunca he stalkeado el perfil de un ex hasta la foto número 200.',
  'Yo nunca nunca he mentido sobre estar "a punto de llegar" cuando ni había salido de casa.',
  'Yo nunca nunca he besado a alguien de este grupo.',
  'Yo nunca nunca he fingido que me sabía una canción entera en un concierto.',
  'Yo nunca nunca he mandado un mensaje al grupo equivocado y me ha dado un ataque de pánico.',
  'Yo nunca nunca me he liado con alguien el mismo día que lo conocí.',
  'Yo nunca nunca he soñado algo tan raro con alguien de este chat que no me atrevo a contarlo.',
  'Yo nunca nunca he llorado viendo un anuncio.',
  'Yo nunca nunca he hecho like sin querer a una foto muy antigua de alguien que me gusta.',
  'Yo nunca nunca me he inventado una excusa random para no ir a un plan.',
  'Yo nunca nunca me he probado ropa de otra persona sin permiso.',
  'Yo nunca nunca he vomitado por beber demasiado.',
  'Yo nunca nunca he tenido una cita a ciegas.',
  'Yo nunca nunca he cotilleado el móvil de mi pareja.',
  'Yo nunca nunca me he quedado dormido/a en pleno plan con gente delante.',
  'Yo nunca nunca he mandado una foto que luego he querido borrar del mundo entero.',
  'Yo nunca nunca me he enrollado con el ex de un amigo o amiga.',
  'Yo nunca nunca he fingido que me gustaba un regalo horrible.',
  'Yo nunca nunca he tenido la regla/una urgencia y no he tenido nada a mano en el peor momento.',
  'Yo nunca nunca me he tirado un pedo delante de alguien que me gustaba.',
  'Yo nunca nunca he dicho "te quiero" sin sentirlo del todo.',
  'Yo nunca nunca he hecho trampa en un juego de mesa con este grupo.',
  'Yo nunca nunca he tenido un lío en el trabajo o en clase.',
  'Yo nunca nunca he llevado a alguien a la primera cita a un sitio que resultó estar cerrado.',
  'Yo nunca nunca he cancelado un plan por pereza y he puesto de excusa que estaba malo/a.',
  'Yo nunca nunca he tenido que salir corriendo de una cita porque iba fatal.',
  'Yo nunca nunca me he reído en un funeral o momento muy serio.',
  'Yo nunca nunca he buscado mi propio nombre en internet.',
  'Yo nunca nunca he perdido la cuenta de cuántas veces he dicho "este año empiezo el gimnasio".',
  'Yo nunca nunca me he escondido de alguien por la calle para no saludar.',
  'Yo nunca nunca me he quedado encerrado/a en un baño y he tenido que pedir ayuda.',
  'Yo nunca nunca he roto algo en casa de otra persona y no lo he dicho.',
  'Yo nunca nunca he hecho ghosting a alguien.',
  'Yo nunca nunca me he enamorado de alguien de este grupo (aunque sea un poquito).',
  'Yo nunca nunca he mirado el WhatsApp de alguien por encima de su hombro sin que se dé cuenta.',
  'Yo nunca nunca he tenido un apodo vergonzoso que solo sabe la gente de este grupo.',
  'Yo nunca nunca he salido con alguien solo por lástima.',
  'Yo nunca nunca he cantado en la ducha pensando que nadie me oía y me han pillado.',
];

const CARDS_PER_ROUND = 10;

@Component({
  selector: 'app-group-never-ever',
  templateUrl: './group-never-ever.page.html',
  styleUrls: ['./group-never-ever.page.scss'],
  standalone: false,
})
export class GroupNeverEverPage {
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

  /** Toggling the class off then back on across a frame forces the CSS animation to restart for every new card. */
  private replayDealAnimation(): void {
    this.dealing = false;
    this.cd.detectChanges();
    requestAnimationFrame(() => {
      this.dealing = true;
      this.cd.detectChanges();
    });
  }
}
