import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupFinesPageRoutingModule } from './group-fines-routing.module';
import { GroupFinesPage } from './group-fines.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupFinesPageRoutingModule],
  declarations: [GroupFinesPage],
})
export class GroupFinesPageModule {}
