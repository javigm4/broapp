import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupVotesPageRoutingModule } from './group-votes-routing.module';
import { GroupVotesPage } from './group-votes.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupVotesPageRoutingModule],
  declarations: [GroupVotesPage],
})
export class GroupVotesPageModule {}
