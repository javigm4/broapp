import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupMostLikelyPage } from './group-most-likely.page';

const routes: Routes = [
  {
    path: '',
    component: GroupMostLikelyPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupMostLikelyPageRoutingModule {}
