import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupKarmaHistoryPage } from './group-karma-history.page';

const routes: Routes = [
  {
    path: '',
    component: GroupKarmaHistoryPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupKarmaHistoryPageRoutingModule {}
