import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupLostItemsPageRoutingModule } from './group-lost-items-routing.module';
import { GroupLostItemsPage } from './group-lost-items.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupLostItemsPageRoutingModule],
  declarations: [GroupLostItemsPage],
})
export class GroupLostItemsPageModule {}
