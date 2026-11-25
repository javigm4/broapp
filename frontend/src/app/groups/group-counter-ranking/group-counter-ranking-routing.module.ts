import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupCounterRankingPage } from './group-counter-ranking.page';

const routes: Routes = [
  {
    path: '',
    component: GroupCounterRankingPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupCounterRankingPageRoutingModule {}
