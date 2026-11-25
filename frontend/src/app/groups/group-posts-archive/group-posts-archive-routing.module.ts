import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupPostsArchivePage } from './group-posts-archive.page';

const routes: Routes = [
  {
    path: '',
    component: GroupPostsArchivePage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupPostsArchivePageRoutingModule {}
