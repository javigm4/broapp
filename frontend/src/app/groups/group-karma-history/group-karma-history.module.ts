import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupKarmaHistoryPageRoutingModule } from './group-karma-history-routing.module';
import { GroupKarmaHistoryPage } from './group-karma-history.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupKarmaHistoryPageRoutingModule],
  declarations: [GroupKarmaHistoryPage],
})
export class GroupKarmaHistoryPageModule {}
