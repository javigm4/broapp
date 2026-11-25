import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { NotificationListPageRoutingModule } from './notification-list-routing.module';
import { NotificationListPage } from './notification-list.page';

@NgModule({
  imports: [CommonModule, IonicModule, NotificationListPageRoutingModule],
  declarations: [NotificationListPage],
})
export class NotificationListPageModule {}
