import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupMorePageRoutingModule } from './group-more-routing.module';
import { GroupMorePage } from './group-more.page';

@NgModule({
  imports: [CommonModule, IonicModule, GroupMorePageRoutingModule],
  declarations: [GroupMorePage],
})
export class GroupMorePageModule {}
