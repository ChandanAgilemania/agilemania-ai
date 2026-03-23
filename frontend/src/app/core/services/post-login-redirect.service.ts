import { Injectable, inject } from '@angular/core';
import { Router } from '@angular/router';
import { AuthService } from './auth.service';

@Injectable({
  providedIn: 'root',
})
export class PostLoginRedirectService {
  private router = inject(Router);
  private authService = inject(AuthService);

  navigatePostLogin(returnUrl?: string): void {
    // Honor explicit returnUrl (except generic defaults)
    if (returnUrl && returnUrl !== '/dashboard' && returnUrl !== '/') {
      this.router.navigateByUrl(returnUrl);
      return;
    }

    const profileStatus = this.authService.profileStatus();

    if (profileStatus === 'confirmed') {
      this.router.navigate(['/profile']);
    } else if (profileStatus === 'parsed' || profileStatus === 'pending') {
      this.router.navigate(['/onboarding/confirm']);
    } else {
      // No profile at all
      this.router.navigate(['/onboarding']);
    }
  }
}
