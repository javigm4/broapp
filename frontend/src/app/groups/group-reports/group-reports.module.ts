import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupReportsPageRoutingModule } from './group-reports-routing.module';
import { GroupReportsPage } from './group-reports.page';

@NgModule({
  imports: [CommonModule, IonicModule, GroupReportsPageRoutingModule],
  declarations: [GroupReportsPage],
})
export class GroupReportsPageModule {}
