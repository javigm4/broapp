import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupKarmaPage } from './group-karma.page';

const routes: Routes = [
  {
    path: '',
    component: GroupKarmaPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupKarmaPageRoutingModule {}
