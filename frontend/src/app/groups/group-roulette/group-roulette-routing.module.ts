import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupRoulettePage } from './group-roulette.page';

const routes: Routes = [
  {
    path: '',
    component: GroupRoulettePage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupRoulettePageRoutingModule {}
