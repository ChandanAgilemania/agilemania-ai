import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { AuthService } from '../../../../core/services/auth.service';
import { OnboardingService } from '../../../../core/services/onboarding.service';
import { FileStorageService } from '../../../../core/services/file-storage.service';
import { PostLoginRedirectService } from '../../../../core/services/post-login-redirect.service';

const CV_STORAGE_KEY = 'pending_cv_file';

@Component({
  selector: 'app-oauth-callback',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="callback-container">
      <div class="callback-card">
        @if (error) {
          <div class="callback-error">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#e53e3e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="15" y1="9" x2="9" y2="15"></line>
              <line x1="9" y1="9" x2="15" y2="15"></line>
            </svg>
            <h2>Authentication Failed</h2>
            <p>{{ error }}</p>
            <button class="btn-primary" (click)="goToLogin()">Back to Login</button>
          </div>
        } @else if (showLinkedinForm) {
          <div class="callback-linkedin">
            <svg viewBox="0 0 24 24" fill="#667eea" width="48" height="48">
              <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
            </svg>
            <h2>Almost there!</h2>
            <p>Please provide your LinkedIn profile URL to complete your profile.</p>
            <form [formGroup]="linkedinForm" (ngSubmit)="submitLinkedinUrl()" class="linkedin-form">
              <input
                type="url"
                formControlName="linkedin_url"
                placeholder="https://linkedin.com/in/your-profile"
                class="linkedin-input"
                [class.invalid]="linkedinForm.get('linkedin_url')?.touched && linkedinForm.get('linkedin_url')?.invalid"
              />
              @if (linkedinForm.get('linkedin_url')?.touched && linkedinForm.get('linkedin_url')?.invalid) {
                <div class="error-text">Please enter a valid LinkedIn profile URL</div>
              }
              @if (linkedinError) {
                <div class="error-text">{{ linkedinError }}</div>
              }
              <div class="linkedin-actions">
                <button type="button" class="btn-skip" (click)="skipLinkedin()">Skip for now</button>
                <button type="submit" class="btn-primary" [disabled]="linkedinForm.invalid || isSubmittingLinkedin">
                  @if (isSubmittingLinkedin) {
                    <span class="spinner-small"></span>
                  }
                  Save & Continue
                </button>
              </div>
            </form>
          </div>
        } @else {
          <div class="callback-loading">
            <div class="spinner-large"></div>
            <h2>{{ loadingMessage }}</h2>
            <p>Please wait while we set up your account.</p>
          </div>
        }
      </div>
    </div>
  `,
  styles: [`
    .callback-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      padding: 1rem;
    }

    .callback-card {
      background: white;
      border-radius: 12px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
      padding: 3rem;
      width: 100%;
      max-width: 420px;
      text-align: center;
    }

    .callback-loading, .callback-error, .callback-linkedin {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 1rem;

      h2 {
        font-size: 1.25rem;
        font-weight: 600;
        color: #1a202c;
        margin: 0;
      }

      p {
        color: #718096;
        margin: 0;
        font-size: 0.875rem;
      }
    }

    .spinner-large {
      width: 48px;
      height: 48px;
      border: 4px solid #e2e8f0;
      border-top-color: #667eea;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }

    .spinner-small {
      display: inline-block;
      width: 16px;
      height: 16px;
      border: 2px solid rgba(255, 255, 255, 0.3);
      border-top-color: white;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
      margin-right: 0.25rem;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    .linkedin-form {
      width: 100%;
      margin-top: 0.5rem;
    }

    .linkedin-input {
      width: 100%;
      padding: 0.75rem 1rem;
      border: 2px solid #e2e8f0;
      border-radius: 8px;
      font-size: 0.9375rem;
      outline: none;
      transition: border-color 0.2s;
      box-sizing: border-box;

      &:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
      }

      &.invalid {
        border-color: #fc8181;
      }
    }

    .error-text {
      color: #c53030;
      font-size: 0.75rem;
      margin-top: 0.375rem;
      text-align: left;
    }

    .linkedin-actions {
      display: flex;
      gap: 0.75rem;
      margin-top: 1rem;
      justify-content: center;
    }

    .btn-skip {
      padding: 0.75rem 1.25rem;
      background: none;
      border: 2px solid #e2e8f0;
      border-radius: 8px;
      font-size: 0.875rem;
      font-weight: 500;
      color: #718096;
      cursor: pointer;
      transition: all 0.2s;

      &:hover {
        border-color: #cbd5e0;
        color: #4a5568;
      }
    }

    .btn-primary {
      padding: 0.75rem 1.5rem;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 0.875rem;
      font-weight: 600;
      cursor: pointer;
      transition: transform 0.2s, box-shadow 0.2s;
      display: inline-flex;
      align-items: center;
      gap: 0.375rem;

      &:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
      }

      &:disabled {
        opacity: 0.7;
        cursor: not-allowed;
      }
    }
  `]
})
export class OAuthCallbackComponent implements OnInit {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private authService = inject(AuthService);
  private onboardingService = inject(OnboardingService);
  private fileStorageService = inject(FileStorageService);
  private postLoginRedirect = inject(PostLoginRedirectService);
  private fb = inject(FormBuilder);

  error = '';
  showLinkedinForm = false;
  isSubmittingLinkedin = false;
  linkedinError = '';
  loadingMessage = 'Completing sign in...';

  linkedinForm: FormGroup = this.fb.group({
    linkedin_url: ['', [
      Validators.required,
      Validators.pattern(/^https?:\/\/(www\.)?linkedin\.com\/in\/[\w-]+\/?$/)
    ]]
  });

  ngOnInit(): void {
    const params = this.route.snapshot.queryParams;

    // Check for error from backend
    if (params['error']) {
      this.error = params['message'] || 'Authentication failed. Please try again.';
      return;
    }

    const token = params['token'];
    const user = params['user'];
    const needsLinkedinUrl = params['needs_linkedin_url'] === '1';

    if (!token || !user) {
      this.error = 'Invalid callback. Missing authentication data.';
      return;
    }

    const success = this.authService.handleOAuthCallback(token, user);

    if (!success) {
      this.error = 'Failed to process authentication data. Please try again.';
      return;
    }

    // If Google OAuth user needs LinkedIn URL, show the form
    if (needsLinkedinUrl) {
      this.showLinkedinForm = true;
      return;
    }

    // Otherwise, check for pending onboarding and proceed
    this.handlePostAuth();
  }

  submitLinkedinUrl(): void {
    if (this.linkedinForm.invalid) {
      this.linkedinForm.markAllAsTouched();
      return;
    }

    this.isSubmittingLinkedin = true;
    this.linkedinError = '';

    const linkedinUrl = this.linkedinForm.get('linkedin_url')?.value;

    this.onboardingService.updateLinkedinUrl(linkedinUrl).subscribe({
      next: () => {
        this.isSubmittingLinkedin = false;
        this.showLinkedinForm = false;
        this.handlePostAuth();
      },
      error: (err) => {
        this.isSubmittingLinkedin = false;
        this.linkedinError = err.error?.message || 'Failed to save LinkedIn URL. Please try again.';
      }
    });
  }

  skipLinkedin(): void {
    this.showLinkedinForm = false;
    this.handlePostAuth();
  }

  private handlePostAuth(): void {
    if (this.onboardingService.hasPendingOnboarding()) {
      this.loadingMessage = 'Submitting your profile data...';
      this.autoSubmitOnboarding();
    } else {
      this.postLoginRedirect.navigatePostLogin();
    }
  }

  private async autoSubmitOnboarding(): Promise<void> {
    const pendingData = this.onboardingService.getPendingOnboarding();
    if (!pendingData) {
      this.router.navigate(['/dashboard']);
      return;
    }

    try {
      const cvFile = await this.fileStorageService.getFile(CV_STORAGE_KEY);
      if (!cvFile) {
        this.onboardingService.clearPendingOnboarding();
        this.router.navigate(['/onboarding']);
        return;
      }

      const formData = new FormData();
      formData.append('cv_file', cvFile);
      formData.append('focus_area', pendingData.focusArea);
      formData.append('linkedin_url', pendingData.linkedinUrl);
      formData.append('target_role', pendingData.targetRole);
      formData.append('location', pendingData.location);

      this.onboardingService.submitOnboarding(formData).subscribe({
        next: () => {
          this.onboardingService.clearPendingOnboarding();
          this.fileStorageService.clearFile(CV_STORAGE_KEY);

          this.loadingMessage = 'Analyzing your profile...';

          this.onboardingService.parseProfile().subscribe({
            next: (parseResponse) => {
              this.router.navigate(['/onboarding/confirm'], {
                state: { profile: parseResponse.profile }
              });
            },
            error: () => {
              this.router.navigate(['/onboarding/confirm']);
            }
          });
        },
        error: () => {
          this.onboardingService.clearPendingOnboarding();
          this.fileStorageService.clearFile(CV_STORAGE_KEY);
          this.router.navigate(['/onboarding']);
        }
      });
    } catch {
      this.onboardingService.clearPendingOnboarding();
      this.router.navigate(['/onboarding']);
    }
  }

  goToLogin(): void {
    this.router.navigate(['/login']);
  }
}
