import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupSecurityPageRoutingModule } from './group-security-routing.module';
import { GroupSecurityPage } from './group-security.page';

@NgModule({
  imports: [CommonModule, IonicModule, GroupSecurityPageRoutingModule],
  declarations: [GroupSecurityPage],
})
export class GroupSecurityPageModule {}
