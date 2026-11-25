import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupContractPageRoutingModule } from './group-contract-routing.module';
import { GroupContractPage } from './group-contract.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupContractPageRoutingModule],
  declarations: [GroupContractPage],
})
export class GroupContractPageModule {}
