import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupCheckersPage } from './group-checkers.page';

const routes: Routes = [
  {
    path: '',
    component: GroupCheckersPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupCheckersPageRoutingModule {}
