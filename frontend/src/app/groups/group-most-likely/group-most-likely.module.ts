import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupMostLikelyPageRoutingModule } from './group-most-likely-routing.module';
import { GroupMostLikelyPage } from './group-most-likely.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupMostLikelyPageRoutingModule],
  declarations: [GroupMostLikelyPage],
})
export class GroupMostLikelyPageModule {}
