import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { GroupPlanesPage } from './group-planes.page';

const routes: Routes = [
  {
    path: '',
    component: GroupPlanesPage,
  },
  {
    path: ':planId/chat',
    loadChildren: () => import('../group-plan-chat/group-plan-chat.module').then((m) => m.GroupPlanChatPageModule),
  },
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule],
})
export class GroupPlanesPageRoutingModule {}
