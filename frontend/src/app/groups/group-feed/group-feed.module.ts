import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupFeedPageRoutingModule } from './group-feed-routing.module';
import { GroupFeedPage } from './group-feed.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupFeedPageRoutingModule],
  declarations: [GroupFeedPage],
})
export class GroupFeedPageModule {}
