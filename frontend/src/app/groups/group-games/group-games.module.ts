import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupGamesPageRoutingModule } from './group-games-routing.module';
import { GroupGamesPage } from './group-games.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupGamesPageRoutingModule],
  declarations: [GroupGamesPage],
})
export class GroupGamesPageModule {}
