import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupSlotsPageRoutingModule } from './group-slots-routing.module';
import { GroupSlotsPage } from './group-slots.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupSlotsPageRoutingModule],
  declarations: [GroupSlotsPage],
})
export class GroupSlotsPageModule {}
