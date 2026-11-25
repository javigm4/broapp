import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupPlanesPageRoutingModule } from './group-planes-routing.module';
import { GroupPlanesPage } from './group-planes.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupPlanesPageRoutingModule],
  declarations: [GroupPlanesPage],
})
export class GroupPlanesPageModule {}
