import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupFlashViewerPageRoutingModule } from './group-flash-viewer-routing.module';
import { GroupFlashViewerPage } from './group-flash-viewer.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupFlashViewerPageRoutingModule],
  declarations: [GroupFlashViewerPage],
})
export class GroupFlashViewerPageModule {}
