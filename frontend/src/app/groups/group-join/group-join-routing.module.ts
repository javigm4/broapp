import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupJoinPage } from './group-join.page';

const routes: Routes = [
  {
    path: '',
    component: GroupJoinPage,
  },
  {
    path: ':code',
    component: GroupJoinPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupJoinPageRoutingModule {}
