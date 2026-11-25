import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupComingSoonPage } from './group-coming-soon.page';

const routes: Routes = [
  {
    path: '',
    component: GroupComingSoonPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupComingSoonPageRoutingModule {}
