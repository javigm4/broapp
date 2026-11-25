import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupCheckersPageRoutingModule } from './group-checkers-routing.module';
import { GroupCheckersPage } from './group-checkers.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupCheckersPageRoutingModule],
  declarations: [GroupCheckersPage],
})
export class GroupCheckersPageModule {}
