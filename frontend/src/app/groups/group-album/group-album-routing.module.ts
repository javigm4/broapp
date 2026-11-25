import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';
import { GroupAlbumPage } from './group-album.page';

const routes: Routes = [{ path: '', component: GroupAlbumPage }];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupAlbumPageRoutingModule {}
