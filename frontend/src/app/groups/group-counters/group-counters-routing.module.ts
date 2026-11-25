import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupCountersPage } from './group-counters.page';

const routes: Routes = [
  {
    path: '',
    component: GroupCountersPage,
  },
  {
    path: ':counterId/ranking',
    loadChildren: () =>
      import('../group-counter-ranking/group-counter-ranking.module').then((m) => m.GroupCounterRankingPageModule),
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupCountersPageRoutingModule {}
