import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupFlashViewerPage } from './group-flash-viewer.page';

const routes: Routes = [
  {
    path: '',
    component: GroupFlashViewerPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupFlashViewerPageRoutingModule {}
