import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupPlanChatPage } from './group-plan-chat.page';

const routes: Routes = [
  {
    path: '',
    component: GroupPlanChatPage,
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupPlanChatPageRoutingModule {}
