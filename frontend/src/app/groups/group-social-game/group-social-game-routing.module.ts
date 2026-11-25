import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupSocialGamePage } from './group-social-game.page';

const routes: Routes = [
  {
    path: '',
    component: GroupSocialGamePage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupSocialGamePageRoutingModule {}
