import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupTabsPageRoutingModule } from './group-tabs-routing.module';
import { GroupTabsPage } from './group-tabs.page';

@NgModule({
  imports: [CommonModule, IonicModule, GroupTabsPageRoutingModule],
  declarations: [GroupTabsPage],
})
export class GroupTabsPageModule {}
