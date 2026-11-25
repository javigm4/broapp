import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupGamesPage } from './group-games.page';

const routes: Routes = [
  {
    path: '',
    component: GroupGamesPage,
  },
  {
    path: 'snake',
    loadChildren: () => import('../group-snake/group-snake.module').then((m) => m.GroupSnakePageModule),
  },
  {
    path: 'hangman',
    loadChildren: () => import('../group-hangman/group-hangman.module').then((m) => m.GroupHangmanPageModule),
  },
  {
    path: 'memory',
    loadChildren: () => import('../group-memory/group-memory.module').then((m) => m.GroupMemoryPageModule),
  },
  {
    path: 'flappy',
    loadChildren: () => import('../group-flappy/group-flappy.module').then((m) => m.GroupFlappyPageModule),
  },
  {
    path: 'never-ever',
    loadChildren: () =>
      import('../group-never-ever/group-never-ever.module').then((m) => m.GroupNeverEverPageModule),
  },
  {
    path: 'blackjack',
    loadChildren: () => import('../group-blackjack/group-blackjack.module').then((m) => m.GroupBlackjackPageModule),
  },
  {
    path: 'space-invaders',
    loadChildren: () =>
      import('../group-space-invaders/group-space-invaders.module').then((m) => m.GroupSpaceInvadersPageModule),
  },
  {
    path: 'roulette',
    loadChildren: () => import('../group-roulette/group-roulette.module').then((m) => m.GroupRoulettePageModule),
  },
  {
    path: 'slots',
    loadChildren: () => import('../group-slots/group-slots.module').then((m) => m.GroupSlotsPageModule),
  },
  {
    path: 'most-likely',
    loadChildren: () =>
      import('../group-most-likely/group-most-likely.module').then((m) => m.GroupMostLikelyPageModule),
  },
  {
    path: 'social/:mode',
    loadChildren: () =>
      import('../group-social-game/group-social-game.module').then((m) => m.GroupSocialGamePageModule),
  },
  {
    path: 'checkers',
    loadChildren: () => import('../group-checkers/group-checkers.module').then((m) => m.GroupCheckersPageModule),
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupGamesPageRoutingModule {}
