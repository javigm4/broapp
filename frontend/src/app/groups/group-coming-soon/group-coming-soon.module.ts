import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupComingSoonPageRoutingModule } from './group-coming-soon-routing.module';
import { GroupComingSoonPage } from './group-coming-soon.page';

@NgModule({
  imports: [CommonModule, IonicModule, GroupComingSoonPageRoutingModule],
  declarations: [GroupComingSoonPage],
})
export class GroupComingSoonPageModule {}
