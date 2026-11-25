import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupReportsPage } from './group-reports.page';

const routes: Routes = [
  {
    path: '',
    component: GroupReportsPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupReportsPageRoutingModule {}
