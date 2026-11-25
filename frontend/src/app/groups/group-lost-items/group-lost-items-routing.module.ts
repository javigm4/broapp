import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupLostItemsPage } from './group-lost-items.page';

const routes: Routes = [
  {
    path: '',
    component: GroupLostItemsPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupLostItemsPageRoutingModule {}
