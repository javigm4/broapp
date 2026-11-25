import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupSpaceInvadersPage } from './group-space-invaders.page';

const routes: Routes = [
  {
    path: '',
    component: GroupSpaceInvadersPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupSpaceInvadersPageRoutingModule {}
