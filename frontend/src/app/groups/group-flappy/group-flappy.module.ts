import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupFlappyPageRoutingModule } from './group-flappy-routing.module';
import { GroupFlappyPage } from './group-flappy.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupFlappyPageRoutingModule],
  declarations: [GroupFlappyPage],
})
export class GroupFlappyPageModule {}
