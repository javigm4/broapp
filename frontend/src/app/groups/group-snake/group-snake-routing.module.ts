import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupSnakePage } from './group-snake.page';

const routes: Routes = [
  {
    path: '',
    component: GroupSnakePage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupSnakePageRoutingModule {}
