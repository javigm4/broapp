import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupJoinPageRoutingModule } from './group-join-routing.module';
import { GroupJoinPage } from './group-join.page';

@NgModule({
  imports: [CommonModule, FormsModule, ReactiveFormsModule, IonicModule, GroupJoinPageRoutingModule],
  declarations: [GroupJoinPage],
})
export class GroupJoinPageModule {}
