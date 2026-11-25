import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupFinesPage } from './group-fines.page';

const routes: Routes = [
  {
    path: '',
    component: GroupFinesPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupFinesPageRoutingModule {}
