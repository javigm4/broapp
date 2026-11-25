import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupAlbumPageRoutingModule } from './group-album-routing.module';
import { GroupAlbumPage } from './group-album.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupAlbumPageRoutingModule],
  declarations: [GroupAlbumPage],
})
export class GroupAlbumPageModule {}
