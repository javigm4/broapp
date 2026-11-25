import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupKarmaPageRoutingModule } from './group-karma-routing.module';
import { GroupKarmaPage } from './group-karma.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupKarmaPageRoutingModule],
  declarations: [GroupKarmaPage],
})
export class GroupKarmaPageModule {}
