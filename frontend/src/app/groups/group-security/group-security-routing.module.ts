import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupSecurityPage } from './group-security.page';

const routes: Routes = [
  {
    path: '',
    component: GroupSecurityPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupSecurityPageRoutingModule {}
