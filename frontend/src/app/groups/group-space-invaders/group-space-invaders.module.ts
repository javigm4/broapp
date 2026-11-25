import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupSpaceInvadersPageRoutingModule } from './group-space-invaders-routing.module';
import { GroupSpaceInvadersPage } from './group-space-invaders.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupSpaceInvadersPageRoutingModule],
  declarations: [GroupSpaceInvadersPage],
})
export class GroupSpaceInvadersPageModule {}
