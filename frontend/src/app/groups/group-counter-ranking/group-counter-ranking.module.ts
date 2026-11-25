import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupCounterRankingPageRoutingModule } from './group-counter-ranking-routing.module';
import { GroupCounterRankingPage } from './group-counter-ranking.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupCounterRankingPageRoutingModule],
  declarations: [GroupCounterRankingPage],
})
export class GroupCounterRankingPageModule {}
