import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupHangmanPage } from './group-hangman.page';

const routes: Routes = [
  {
    path: '',
    component: GroupHangmanPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupHangmanPageRoutingModule {}
