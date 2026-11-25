import { NgModule } from '@angular/core';
import { PreloadAllModules, RouterModule, Routes } from '@angular/router';
import { authGuard } from './core/guards/auth.guard';

const routes: Routes = [
  {
    path: '',
    redirectTo: 'groups',
    pathMatch: 'full',
  },
  {
    path: 'auth/login',
    loadChildren: () => import('./auth/login/login.module').then((m) => m.LoginPageModule),
  },
  {
    path: 'auth/register',
    loadChildren: () => import('./auth/register/register.module').then((m) => m.RegisterPageModule),
  },
  {
    path: 'auth/forgot-password',
    loadChildren: () =>
      import('./auth/forgot-password/forgot-password.module').then((m) => m.ForgotPasswordPageModule),
  },
  {
    path: 'auth/reset-password',
    loadChildren: () =>
      import('./auth/reset-password/reset-password.module').then((m) => m.ResetPasswordPageModule),
  },
  {
    // Guarded, not unguarded — needs a logged-in user so it can show their own email and let
    // them resend/log out. Reached right after register/login when the account isn't verified yet.
    path: 'auth/verify-email',
    canActivate: [authGuard],
    loadChildren: () => import('./auth/verify-email/verify-email.module').then((m) => m.VerifyEmailPageModule),
  },
  {
    // Unguarded on purpose — this is where the verification EMAIL's link redirects to, opened
    // straight from the person's mail client; there's no guarantee they're logged in on this
    // device/browser at all.
    path: 'auth/email-verified',
    loadChildren: () =>
      import('./auth/email-verified/email-verified.module').then((m) => m.EmailVerifiedPageModule),
  },
  {
    // Unguarded on purpose — linked from the registration screen, before anyone has an account.
    path: 'legal/privacy',
    loadChildren: () =>
      import('./legal/privacy-policy/privacy-policy.module').then((m) => m.PrivacyPolicyPageModule),
  },
  {
    path: 'legal/terms',
    loadChildren: () =>
      import('./legal/terms-of-service/terms-of-service.module').then((m) => m.TermsOfServicePageModule),
  },
  {
    path: 'profile',
    canActivate: [authGuard],
    loadChildren: () => import('./profile/profile.module').then((m) => m.ProfilePageModule),
  },
  {
    path: 'groups',
    canActivate: [authGuard],
    loadChildren: () => import('./groups/group-list/group-list.module').then((m) => m.GroupListPageModule),
  },
  {
    path: 'groups/create',
    canActivate: [authGuard],
    loadChildren: () => import('./groups/group-create/group-create.module').then((m) => m.GroupCreatePageModule),
  },
  {
    path: 'groups/join',
    canActivate: [authGuard],
    loadChildren: () => import('./groups/group-join/group-join.module').then((m) => m.GroupJoinPageModule),
  },
  {
    // Unguarded on purpose — this is the shareable invite link. Logged-out
    // visitors see a login/register prompt that carries the code through
    // (see GroupJoinPage), instead of just bouncing to a bare login form.
    path: 'join/:code',
    loadChildren: () => import('./groups/group-join/group-join.module').then((m) => m.GroupJoinPageModule),
  },
  {
    path: 'groups/:id',
    canActivate: [authGuard],
    loadChildren: () => import('./groups/group-tabs/group-tabs.module').then((m) => m.GroupTabsPageModule),
  },
  {
    path: 'notifications',
    canActivate: [authGuard],
    loadChildren: () =>
      import('./notifications/notification-list/notification-list.module').then(
        (m) => m.NotificationListPageModule
      ),
  },
  {
    path: 'notifications/preferences',
    canActivate: [authGuard],
    loadChildren: () =>
      import('./notifications/notification-preferences/notification-preferences.module').then(
        (m) => m.NotificationPreferencesPageModule
      ),
  },
];

@NgModule({
  imports: [
    RouterModule.forRoot(routes, {
      preloadingStrategy: PreloadAllModules,
      paramsInheritanceStrategy: 'always',
    }),
  ],
  exports: [RouterModule],
})
export class AppRoutingModule {}
