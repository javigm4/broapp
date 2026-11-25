import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupRankingPageRoutingModule } from './group-ranking-routing.module';
import { GroupRankingPage } from './group-ranking.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupRankingPageRoutingModule],
  declarations: [GroupRankingPage],
})
export class GroupRankingPageModule {}
