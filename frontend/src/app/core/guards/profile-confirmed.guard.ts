import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthService } from '../services/auth.service';

/**
 * Guard that requires both authentication AND a confirmed profile.
 * Redirects based on profile status:
 * - Not authenticated → /login
 * - Status pending/parsed → /onboarding/confirm
 * - No profile (null) → /onboarding
 * - Confirmed → allow
 */
export const profileConfirmedGuard: CanActivateFn = (route, state) => {
  const authService = inject(AuthService);
  const router = inject(Router);

  if (!authService.isAuthenticated()) {
    router.navigate(['/login'], { queryParams: { returnUrl: state.url } });
    return false;
  }

  const profileStatus = authService.profileStatus();

  if (profileStatus === 'confirmed') {
    return true;
  }

  if (profileStatus === 'parsed' || profileStatus === 'pending') {
    router.navigate(['/onboarding/confirm']);
  } else {
    router.navigate(['/onboarding']);
  }

  return false;
};
