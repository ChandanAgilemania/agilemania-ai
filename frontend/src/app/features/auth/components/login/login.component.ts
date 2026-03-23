import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Router, RouterLink, ActivatedRoute } from '@angular/router';
import { AuthService } from '../../../../core/services/auth.service';
import { PostLoginRedirectService } from '../../../../core/services/post-login-redirect.service';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './login.component.html',
  styleUrl: './login.component.scss'
})
export class LoginComponent {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private postLoginRedirect = inject(PostLoginRedirectService);

  loginForm: FormGroup;
  errorMessage = '';
  isLoading = false;
  showPassword = false;
  socialLoading: 'google' | 'linkedin' | null = null;

  constructor() {
    this.loginForm = this.fb.group({
      email: ['', [Validators.required, Validators.email]],
      password: ['', [Validators.required, Validators.minLength(8)]]
    });

    // Check for OAuth error in URL params
    const params = this.route.snapshot.queryParams;
    if (params['error']) {
      this.errorMessage = params['message'] || 'Social login failed. Please try again.';
    }
  }

  get email() {
    return this.loginForm.get('email');
  }

  get password() {
    return this.loginForm.get('password');
  }

  togglePasswordVisibility(): void {
    this.showPassword = !this.showPassword;
  }

  socialLogin(provider: 'google' | 'linkedin'): void {
    this.socialLoading = provider;
    this.errorMessage = '';
    this.authService.socialLogin(provider);
  }

  onSubmit(): void {
    if (this.loginForm.invalid) {
      this.loginForm.markAllAsTouched();
      return;
    }

    this.isLoading = true;
    this.errorMessage = '';

    this.authService.login(this.loginForm.value).subscribe({
      next: () => {
        const returnUrl = this.route.snapshot.queryParams['returnUrl'];
        this.postLoginRedirect.navigatePostLogin(returnUrl);
      },
      error: (error) => {
        this.isLoading = false;
        if (error.status === 422) {
          this.errorMessage = error.error?.message || 'Invalid credentials';
        } else if (error.status === 0) {
          this.errorMessage = 'Unable to connect to the server. Please try again.';
        } else {
          this.errorMessage = 'An error occurred. Please try again.';
        }
      }
    });
  }
}
