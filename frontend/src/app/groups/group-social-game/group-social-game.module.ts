import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupSocialGamePageRoutingModule } from './group-social-game-routing.module';
import { GroupSocialGamePage } from './group-social-game.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupSocialGamePageRoutingModule],
  declarations: [GroupSocialGamePage],
})
export class GroupSocialGamePageModule {}
