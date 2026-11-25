import { Component } from '@angular/core';
import { ActivatedRoute } from '@angular/router';

type GameCategory = 'juegos' | 'apuestas' | 'grupo';

interface GameMenuItem {
  label: string;
  icon: string;
  route: string;
  tile: 'lime' | 'orange' | 'violet' | 'blue' | 'green' | 'pink';
  subtitle: string;
  category: GameCategory;
}

@Component({
  selector: 'app-group-games',
  templateUrl: './group-games.page.html',
  styleUrls: ['./group-games.page.scss'],
  standalone: false,
})
export class GroupGamesPage {
  groupId = Number(this.route.snapshot.paramMap.get('id'));

  get backHref(): string {
    return `/groups/${this.groupId}/mas`;
  }

  games: GameMenuItem[] = [
    // --- Juegos ---
    { label: 'Snake', icon: 'game-controller-outline', route: 'snake', tile: 'lime', subtitle: '2 karma cada nivel', category: 'juegos' },
    { label: 'Ahorcado', icon: 'text-outline', route: 'hangman', tile: 'orange', subtitle: '2 karma por palabra', category: 'juegos' },
    { label: 'Memoria', icon: 'grid-outline', route: 'memory', tile: 'violet', subtitle: '2 karma por ronda · 3 vidas', category: 'juegos' },
    {
      label: 'Flappy Bird',
      icon: 'images-outline',
      route: 'flappy',
      tile: 'blue',
      subtitle: 'con las fotos del grupo · 2 karma cada nivel',
      category: 'juegos',
    },
    {
      label: 'Space Invaders',
      icon: 'rocket-outline',
      route: 'space-invaders',
      tile: 'pink',
      subtitle: 'infinito · 1 karma por oleada superada',
      category: 'juegos',
    },
    {
      label: 'Damas',
      icon: 'apps-outline',
      route: 'checkers',
      tile: 'blue',
      subtitle: '1 contra 1 en tiempo real · 5 karma para quien gane',
      category: 'juegos',
    },

    // --- Apuestas ---
    { label: 'Blackjack', icon: 'cash-outline', route: 'blackjack', tile: 'green', subtitle: 'apuesta tu karma al 21', category: 'apuestas' },
    {
      label: 'Ruleta',
      icon: 'disc-outline',
      route: 'roulette',
      tile: 'orange',
      subtitle: 'apuesta tu karma al rojo, al negro o al pleno',
      category: 'apuestas',
    },
    {
      label: 'Tragaperras',
      icon: 'diamond-outline',
      route: 'slots',
      tile: 'violet',
      subtitle: 'tres en línea y gana karma a lo grande',
      category: 'apuestas',
    },

    // --- En grupo ---
    {
      label: 'Yo nunca nunca',
      icon: 'flame-outline',
      route: 'never-ever',
      tile: 'orange',
      subtitle: 'cartas de fiesta · en persona',
      category: 'grupo',
    },
    {
      label: 'Quién es más probable',
      icon: 'help-circle-outline',
      route: 'most-likely',
      tile: 'blue',
      subtitle: 'cartas de fiesta · en persona',
      category: 'grupo',
    },
    {
      label: 'Impostor',
      icon: 'eye-off-outline',
      route: 'social/impostor',
      tile: 'violet',
      subtitle: 'roles secretos · mínimo 4 jugadores',
      category: 'grupo',
    },
    {
      label: 'Lobo',
      icon: 'skull-outline',
      route: 'social/werewolf',
      tile: 'lime',
      subtitle: 'roles secretos · mínimo 4 jugadores',
      category: 'grupo',
    },
  ];

  get juegos(): GameMenuItem[] {
    return this.games.filter((g) => g.category === 'juegos');
  }

  get apuestas(): GameMenuItem[] {
    return this.games.filter((g) => g.category === 'apuestas');
  }

  get enGrupo(): GameMenuItem[] {
    return this.games.filter((g) => g.category === 'grupo');
  }

  constructor(private route: ActivatedRoute) {}
}
