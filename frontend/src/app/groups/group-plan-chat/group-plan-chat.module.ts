import { CommonModule } from '@angular/common';
import { NgModule } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular/lazy';

import { GroupPlanChatPageRoutingModule } from './group-plan-chat-routing.module';
import { GroupPlanChatPage } from './group-plan-chat.page';

@NgModule({
  imports: [CommonModule, FormsModule, IonicModule, GroupPlanChatPageRoutingModule],
  declarations: [GroupPlanChatPage],
})
export class GroupPlanChatPageModule {}
