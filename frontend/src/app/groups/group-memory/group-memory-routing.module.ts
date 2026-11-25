import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupMemoryPage } from './group-memory.page';

const routes: Routes = [
  {
    path: '',
    component: GroupMemoryPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupMemoryPageRoutingModule {}
