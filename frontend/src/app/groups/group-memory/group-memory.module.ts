import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupMemoryPageRoutingModule } from './group-memory-routing.module';
import { GroupMemoryPage } from './group-memory.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupMemoryPageRoutingModule],
  declarations: [GroupMemoryPage],
})
export class GroupMemoryPageModule {}
