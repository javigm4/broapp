import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { EmailVerifiedPageRoutingModule } from './email-verified-routing.module';
import { EmailVerifiedPage } from './email-verified.page';

@NgModule({
  imports: [CommonModule, IonicModule, EmailVerifiedPageRoutingModule],
  declarations: [EmailVerifiedPage],
})
export class EmailVerifiedPageModule {}
