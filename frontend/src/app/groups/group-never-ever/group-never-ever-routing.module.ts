import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupNeverEverPage } from './group-never-ever.page';

const routes: Routes = [
  {
    path: '',
    component: GroupNeverEverPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupNeverEverPageRoutingModule {}
