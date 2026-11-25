import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupPostsArchivePageRoutingModule } from './group-posts-archive-routing.module';
import { GroupPostsArchivePage } from './group-posts-archive.page';

@NgModule({
  imports: [CommonModule, IonicModule, GroupPostsArchivePageRoutingModule],
  declarations: [GroupPostsArchivePage],
})
export class GroupPostsArchivePageModule {}
