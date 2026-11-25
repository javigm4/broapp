import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupBlackjackPage } from './group-blackjack.page';

const routes: Routes = [
  {
    path: '',
    component: GroupBlackjackPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupBlackjackPageRoutingModule {}
