import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { NotificationPreferencesPageRoutingModule } from './notification-preferences-routing.module';
import { NotificationPreferencesPage } from './notification-preferences.page';

@NgModule({
  imports: [CommonModule, IonicModule, NotificationPreferencesPageRoutingModule],
  declarations: [NotificationPreferencesPage],
})
export class NotificationPreferencesPageModule {}
