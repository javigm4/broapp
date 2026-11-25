import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupRoulettePageRoutingModule } from './group-roulette-routing.module';
import { GroupRoulettePage } from './group-roulette.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupRoulettePageRoutingModule],
  declarations: [GroupRoulettePage],
})
export class GroupRoulettePageModule {}
