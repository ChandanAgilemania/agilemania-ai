import { Component, inject, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators, AbstractControl, ValidationErrors } from '@angular/forms';
import { Router, RouterLink, ActivatedRoute } from '@angular/router';
import { AuthService } from '../../../../core/services/auth.service';
import { OnboardingService } from '../../../../core/services/onboarding.service';
import { FileStorageService } from '../../../../core/services/file-storage.service';

const CV_STORAGE_KEY = 'pending_cv_file';

@Component({
  selector: 'app-register',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './register.component.html',
  styleUrl: './register.component.scss'
})
export class RegisterComponent implements OnInit {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private onboardingService = inject(OnboardingService);
  private fileStorageService = inject(FileStorageService);

  registerForm!: FormGroup;
  errorMessage = '';
  fieldErrors: Record<string, string[]> = {};
  isLoading = false;
  showPassword = false;
  showConfirmPassword = false;
  socialLoading: 'google' | 'linkedin' | null = null;
  fromOnboarding = false;

  ngOnInit(): void {
    this.fromOnboarding = this.route.snapshot.queryParams['from'] === 'onboarding';

    this.registerForm = this.fb.group({
      name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(255)]],
      email: ['', [Validators.required, Validators.email]],
      linkedin_url: ['', [Validators.pattern(/^https?:\/\/(www\.)?linkedin\.com\/in\/[\w-]+\/?$/)]],
      password: ['', [
        Validators.required,
        Validators.minLength(8),
        this.passwordStrengthValidator
      ]],
      password_confirmation: ['', [Validators.required]]
    }, {
      validators: this.passwordMatchValidator
    });

    // Pre-fill LinkedIn URL from pending onboarding data if available
    if (this.fromOnboarding) {
      const pendingData = this.onboardingService.getPendingOnboarding();
      if (pendingData?.linkedinUrl) {
        this.registerForm.patchValue({ linkedin_url: pendingData.linkedinUrl });
      }
    }
  }

  get name() {
    return this.registerForm.get('name');
  }

  get email() {
    return this.registerForm.get('email');
  }

  get password() {
    return this.registerForm.get('password');
  }

  get passwordConfirmation() {
    return this.registerForm.get('password_confirmation');
  }

  get linkedinUrl() {
    return this.registerForm.get('linkedin_url');
  }

  passwordStrengthValidator(control: AbstractControl): ValidationErrors | null {
    const value = control.value;
    if (!value) return null;

    const hasUpperCase = /[A-Z]/.test(value);
    const hasLowerCase = /[a-z]/.test(value);
    const hasNumber = /[0-9]/.test(value);
    const hasSymbol = /[!@#$%^&*(),.?":{}|<>]/.test(value);

    const valid = hasUpperCase && hasLowerCase && hasNumber && hasSymbol;

    return valid ? null : {
      passwordStrength: {
        hasUpperCase,
        hasLowerCase,
        hasNumber,
        hasSymbol
      }
    };
  }

  passwordMatchValidator(group: AbstractControl): ValidationErrors | null {
    const password = group.get('password')?.value;
    const confirmPassword = group.get('password_confirmation')?.value;

    if (password && confirmPassword && password !== confirmPassword) {
      return { passwordMismatch: true };
    }
    return null;
  }

  togglePasswordVisibility(): void {
    this.showPassword = !this.showPassword;
  }

  toggleConfirmPasswordVisibility(): void {
    this.showConfirmPassword = !this.showConfirmPassword;
  }

  getPasswordStrengthClass(): string {
    const value = this.password?.value || '';
    if (!value) return '';

    let strength = 0;
    if (/[A-Z]/.test(value)) strength++;
    if (/[a-z]/.test(value)) strength++;
    if (/[0-9]/.test(value)) strength++;
    if (/[!@#$%^&*(),.?":{}|<>]/.test(value)) strength++;
    if (value.length >= 8) strength++;

    if (strength <= 2) return 'weak';
    if (strength <= 4) return 'medium';
    return 'strong';
  }

  socialLogin(provider: 'google' | 'linkedin'): void {
    this.socialLoading = provider;
    this.errorMessage = '';
    this.authService.socialLogin(provider);
  }

  onSubmit(): void {
    if (this.registerForm.invalid) {
      this.registerForm.markAllAsTouched();
      return;
    }

    this.isLoading = true;
    this.errorMessage = '';
    this.fieldErrors = {};

    this.authService.register(this.registerForm.value).subscribe({
      next: () => {
        if (this.onboardingService.hasPendingOnboarding()) {
          this.autoSubmitOnboarding();
        } else {
          this.router.navigate(['/dashboard']);
        }
      },
      error: (error) => {
        this.isLoading = false;
        if (error.status === 422 && error.error?.errors) {
          this.fieldErrors = error.error.errors;
          this.errorMessage = error.error.message || 'Please fix the errors below.';
        } else if (error.status === 0) {
          this.errorMessage = 'Unable to connect to the server. Please try again.';
        } else {
          this.errorMessage = 'An error occurred. Please try again.';
        }
      }
    });
  }

  private async autoSubmitOnboarding(): Promise<void> {
    const pendingData = this.onboardingService.getPendingOnboarding();
    if (!pendingData) {
      this.router.navigate(['/dashboard']);
      return;
    }

    try {
      // Retrieve the CV file from IndexedDB
      const cvFile = await this.fileStorageService.getFile(CV_STORAGE_KEY);
      if (!cvFile) {
        // No CV file found, redirect to onboarding to re-upload
        this.onboardingService.clearPendingOnboarding();
        this.router.navigate(['/onboarding']);
        return;
      }

      // Build FormData and submit
      const formData = new FormData();
      formData.append('cv_file', cvFile);
      formData.append('focus_area', pendingData.focusArea);
      formData.append('linkedin_url', pendingData.linkedinUrl);
      formData.append('target_role', pendingData.targetRole);
      formData.append('location', pendingData.location);

      this.onboardingService.submitOnboarding(formData).subscribe({
        next: () => {
          // Clear pending data
          this.onboardingService.clearPendingOnboarding();
          this.fileStorageService.clearFile(CV_STORAGE_KEY);

          // Trigger parsing
          this.onboardingService.parseProfile().subscribe({
            next: (parseResponse) => {
              this.isLoading = false;
              this.router.navigate(['/onboarding/confirm'], {
                state: { profile: parseResponse.profile }
              });
            },
            error: () => {
              this.isLoading = false;
              // Navigate to confirm anyway - user can retry from there
              this.router.navigate(['/onboarding/confirm']);
            }
          });
        },
        error: () => {
          this.isLoading = false;
          this.onboardingService.clearPendingOnboarding();
          this.fileStorageService.clearFile(CV_STORAGE_KEY);
          this.router.navigate(['/onboarding']);
        }
      });
    } catch {
      this.isLoading = false;
      this.onboardingService.clearPendingOnboarding();
      this.router.navigate(['/onboarding']);
    }
  }

  getFieldError(field: string): string | null {
    if (this.fieldErrors[field] && this.fieldErrors[field].length > 0) {
      return this.fieldErrors[field][0];
    }
    return null;
  }
}
