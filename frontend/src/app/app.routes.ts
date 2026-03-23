import { Routes } from '@angular/router';
import { authGuard, guestGuard } from './core/guards/auth.guard';
import { profileConfirmedGuard } from './core/guards/profile-confirmed.guard';
import { adminGuard } from './core/guards/role.guard';
import { PublicLayoutComponent } from './shared/layouts/public-layout/public-layout.component';

export const routes: Routes = [
  {
    path: '',
    component: PublicLayoutComponent,
    children: [
      {
        path: '',
        loadComponent: () => import('./features/home/components/home.component')
          .then(m => m.HomeComponent)
      },
      {
        path: 'onboarding',
        loadComponent: () => import('./features/onboarding/components/onboarding.component')
          .then(m => m.OnboardingComponent)
      },
      {
        path: 'onboarding/confirm',
        loadComponent: () => import('./features/onboarding/components/onboarding-confirm/onboarding-confirm.component')
          .then(m => m.OnboardingConfirmComponent),
        canActivate: [authGuard]
      },
      {
        path: 'login',
        loadComponent: () => import('./features/auth/components/login/login.component')
          .then(m => m.LoginComponent),
        canActivate: [guestGuard]
      },
      {
        path: 'register',
        loadComponent: () => import('./features/auth/components/register/register.component')
          .then(m => m.RegisterComponent),
        canActivate: [guestGuard]
      },
      {
        path: 'dashboard',
        loadComponent: () => import('./features/dashboard/components/dashboard.component')
          .then(m => m.DashboardComponent),
        canActivate: [profileConfirmedGuard]
      },
      {
        path: 'analyze',
        loadComponent: () => import('./features/analyze/components/analyze.component')
          .then(m => m.AnalyzeComponent),
        canActivate: [profileConfirmedGuard]
      },
      {
        path: 'evaluation',
        loadComponent: () => import('./features/evaluation/components/evaluation-results/evaluation-results.component')
          .then(m => m.EvaluationResultsComponent),
        canActivate: [profileConfirmedGuard]
      },
      {
        path: 'profile',
        loadComponent: () => import('./features/profile/components/profile.component')
          .then(m => m.ProfileComponent),
        canActivate: [authGuard]
      },
      {
        path: 'career-risk-scanner',
        loadComponent: () => import('./features/career-risk-scanner/components/career-risk-scanner.component')
          .then(m => m.CareerRiskScannerComponent),
        canActivate: [profileConfirmedGuard]
      },
      {
        path: 'career-narrative-builder',
        loadComponent: () => import('./features/career-narrative-builder/components/career-narrative-builder.component')
          .then(m => m.CareerNarrativeBuilderComponent),
        canActivate: [profileConfirmedGuard]
      }
    ]
  },
  {
    path: 'auth/callback',
    loadComponent: () => import('./features/auth/components/oauth-callback/oauth-callback.component')
      .then(m => m.OAuthCallbackComponent)
  },
  {
    path: 'admin',
    loadComponent: () => import('./features/admin/components/admin-layout/admin-layout.component')
      .then(m => m.AdminLayoutComponent),
    canActivate: [adminGuard],
    children: [
      {
        path: '',
        loadComponent: () => import('./features/admin/components/admin-dashboard/admin-dashboard.component')
          .then(m => m.AdminDashboardComponent)
      },
      {
        path: 'users',
        loadComponent: () => import('./features/admin/components/admin-users/admin-users.component')
          .then(m => m.AdminUsersComponent)
      },
      {
        path: 'users/:id',
        loadComponent: () => import('./features/admin/components/admin-user-detail/admin-user-detail.component')
          .then(m => m.AdminUserDetailComponent)
      }
    ]
  },
  {
    path: '**',
    redirectTo: ''
  }
];
