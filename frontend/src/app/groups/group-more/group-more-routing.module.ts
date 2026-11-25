import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupMorePage } from './group-more.page';

const routes: Routes = [
  {
    path: '',
    component: GroupMorePage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupMorePageRoutingModule {}
