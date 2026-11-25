import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupVotesPage } from './group-votes.page';

const routes: Routes = [
  {
    path: '',
    component: GroupVotesPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupVotesPageRoutingModule {}
