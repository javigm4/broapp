import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupCreatePageRoutingModule } from './group-create-routing.module';
import { GroupCreatePage } from './group-create.page';

@NgModule({
  imports: [CommonModule, FormsModule, ReactiveFormsModule, IonicModule, GroupCreatePageRoutingModule],
  declarations: [GroupCreatePage],
})
export class GroupCreatePageModule {}
