import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupHangmanPageRoutingModule } from './group-hangman-routing.module';
import { GroupHangmanPage } from './group-hangman.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupHangmanPageRoutingModule],
  declarations: [GroupHangmanPage],
})
export class GroupHangmanPageModule {}
