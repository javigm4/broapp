import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupSnakePageRoutingModule } from './group-snake-routing.module';
import { GroupSnakePage } from './group-snake.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupSnakePageRoutingModule],
  declarations: [GroupSnakePage],
})
export class GroupSnakePageModule {}
