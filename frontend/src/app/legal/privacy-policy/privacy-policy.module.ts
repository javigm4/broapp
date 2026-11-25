import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { PrivacyPolicyPageRoutingModule } from './privacy-policy-routing.module';
import { PrivacyPolicyPage } from './privacy-policy.page';

@NgModule({
  imports: [CommonModule, IonicModule, PrivacyPolicyPageRoutingModule],
  declarations: [PrivacyPolicyPage],
})
export class PrivacyPolicyPageModule {}
