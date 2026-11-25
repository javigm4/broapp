import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupBlackjackPageRoutingModule } from './group-blackjack-routing.module';
import { GroupBlackjackPage } from './group-blackjack.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupBlackjackPageRoutingModule],
  declarations: [GroupBlackjackPage],
})
export class GroupBlackjackPageModule {}
