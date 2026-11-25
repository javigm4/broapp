import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupCountersPageRoutingModule } from './group-counters-routing.module';
import { GroupCountersPage } from './group-counters.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupCountersPageRoutingModule],
  declarations: [GroupCountersPage],
})
export class GroupCountersPageModule {}
