import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { VerifyEmailPageRoutingModule } from './verify-email-routing.module';
import { VerifyEmailPage } from './verify-email.page';

@NgModule({
  imports: [CommonModule, IonicModule, VerifyEmailPageRoutingModule],
  declarations: [VerifyEmailPage],
})
export class VerifyEmailPageModule {}
