import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { IonicModule } from '@ionic/angular/lazy';

import { TermsOfServicePageRoutingModule } from './terms-of-service-routing.module';
import { TermsOfServicePage } from './terms-of-service.page';

@NgModule({
  imports: [CommonModule, IonicModule, TermsOfServicePageRoutingModule],
  declarations: [TermsOfServicePage],
})
export class TermsOfServicePageModule {}
