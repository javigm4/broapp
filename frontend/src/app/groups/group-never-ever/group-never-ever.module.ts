import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupNeverEverPageRoutingModule } from './group-never-ever-routing.module';
import { GroupNeverEverPage } from './group-never-ever.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupNeverEverPageRoutingModule],
  declarations: [GroupNeverEverPage],
})
export class GroupNeverEverPageModule {}
