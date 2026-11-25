import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupFlappyPage } from './group-flappy.page';

const routes: Routes = [
  {
    path: '',
    component: GroupFlappyPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupFlappyPageRoutingModule {}
