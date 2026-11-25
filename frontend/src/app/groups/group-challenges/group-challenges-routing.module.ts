import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupChallengesPage } from './group-challenges.page';

const routes: Routes = [
  {
    path: '',
    component: GroupChallengesPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupChallengesPageRoutingModule {}
