import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupTabsPage } from './group-tabs.page';

const routes: Routes = [
  {
    path: '',
    component: GroupTabsPage,
    children: [
      {
        path: 'feed',
        loadChildren: () => import('../group-feed/group-feed.module').then((m) => m.GroupFeedPageModule),
      },
      {
        path: 'counters',
        loadChildren: () =>
          import('../group-counters/group-counters.module').then((m) => m.GroupCountersPageModule),
      },
      {
        path: 'group',
        loadChildren: () => import('../group-detail/group-detail.module').then((m) => m.GroupDetailPageModule),
      },
      {
        path: 'planes',
        loadChildren: () => import('../group-planes/group-planes.module').then((m) => m.GroupPlanesPageModule),
      },
      {
        path: 'seguridad',
        loadChildren: () => import('../group-security/group-security.module').then((m) => m.GroupSecurityPageModule),
      },
      {
        path: 'mas',
        loadChildren: () => import('../group-more/group-more.module').then((m) => m.GroupMorePageModule),
      },
      {
        path: 'votes',
        loadChildren: () => import('../group-votes/group-votes.module').then((m) => m.GroupVotesPageModule),
      },
      {
        path: 'fines',
        loadChildren: () => import('../group-fines/group-fines.module').then((m) => m.GroupFinesPageModule),
      },
      {
        path: 'lost-items',
        loadChildren: () =>
          import('../group-lost-items/group-lost-items.module').then((m) => m.GroupLostItemsPageModule),
      },
      {
        path: 'album',
        loadChildren: () => import('../group-album/group-album.module').then((m) => m.GroupAlbumPageModule),
      },
      {
        path: 'challenges',
        loadChildren: () =>
          import('../group-challenges/group-challenges.module').then((m) => m.GroupChallengesPageModule),
      },
      {
        path: 'contract',
        loadChildren: () =>
          import('../group-contract/group-contract.module').then((m) => m.GroupContractPageModule),
      },
      {
        path: 'karma',
        loadChildren: () => import('../group-karma/group-karma.module').then((m) => m.GroupKarmaPageModule),
      },
      {
        path: 'ranking',
        loadChildren: () => import('../group-ranking/group-ranking.module').then((m) => m.GroupRankingPageModule),
      },
      {
        path: 'karma-history',
        loadChildren: () =>
          import('../group-karma-history/group-karma-history.module').then((m) => m.GroupKarmaHistoryPageModule),
      },
      {
        path: 'reports',
        loadChildren: () =>
          import('../group-reports/group-reports.module').then((m) => m.GroupReportsPageModule),
      },
      {
        path: 'games',
        loadChildren: () => import('../group-games/group-games.module').then((m) => m.GroupGamesPageModule),
      },
      {
        path: 'flashes/:userId',
        loadChildren: () =>
          import('../group-flash-viewer/group-flash-viewer.module').then((m) => m.GroupFlashViewerPageModule),
      },
      {
        path: 'weekly-missions',
        loadChildren: () => import('../group-coming-soon/group-coming-soon.module').then((m) => m.GroupComingSoonPageModule),
        data: {
          title: 'Misiones semanales',
          message: 'Las misiones semanales llegarán pronto con recompensas y retos grupales.',
        },
      },
      {
        path: 'group-trivia',
        loadChildren: () => import('../group-coming-soon/group-coming-soon.module').then((m) => m.GroupComingSoonPageModule),
        data: {
          title: 'Trivial del grupo',
          message: 'El trivial del grupo estará disponible en próximas actualizaciones.',
        },
      },
      {
        path: 'premium',
        loadChildren: () => import('../group-coming-soon/group-coming-soon.module').then((m) => m.GroupComingSoonPageModule),
        data: {
          title: 'Suscripción Premium',
          message: 'Los beneficios premium se activarán más adelante.',
        },
      },
      {
        path: 'posts-archive',
        loadChildren: () =>
          import('../group-posts-archive/group-posts-archive.module').then(
            (m) => m.GroupPostsArchivePageModule
          ),
      },
      { path: '', redirectTo: 'feed', pathMatch: 'full' },
    ],
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupTabsPageRoutingModule {}
