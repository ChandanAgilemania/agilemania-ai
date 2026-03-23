import { Component, OnInit, inject, signal, ViewChild } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup } from '@angular/forms';
import { Router } from '@angular/router';
import { switchMap } from 'rxjs';
import { OnboardingService } from '../../../../core/services/onboarding.service';
import { AuthService } from '../../../../core/services/auth.service';
import { UserProfile, ParsedProfileData } from '../../../../core/models/user.model';
import { IntlPhoneInputComponent } from '../../../../shared/components/intl-phone-input/intl-phone-input.component';

@Component({
  selector: 'app-onboarding-confirm',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, IntlPhoneInputComponent],
  templateUrl: './onboarding-confirm.component.html',
  styleUrl: './onboarding-confirm.component.scss'
})
export class OnboardingConfirmComponent implements OnInit {
  private fb = inject(FormBuilder);
  private router = inject(Router);
  private onboardingService = inject(OnboardingService);
  private authService = inject(AuthService);

  @ViewChild('phoneInputRef') phoneInputRef!: IntlPhoneInputComponent;

  confirmForm!: FormGroup;
  isLoading = signal(true);
  isSubmitting = signal(false);
  errorMessage = signal('');
  profile = signal<UserProfile | null>(null);
  mobileCountryCode = signal<string>('+91');

  ngOnInit(): void {
    this.initForm();

    // Try to get profile from router state first
    const navigation = this.router.getCurrentNavigation();
    const state = navigation?.extras?.state || history.state;

    if (state?.profile) {
      this.populateForm(state.profile);
      this.profile.set(state.profile);
      this.isLoading.set(false);
    } else {
      // Fetch from API
      this.loadProfile();
    }
  }

  private initForm(): void {
    this.confirmForm = this.fb.group({
      parsed_name: [''],
      parsed_age: [''],
      parsed_phone: [''],
      parsed_mobile_country_code: ['+91'],
      parsed_email: [''],
      parsed_experience_years: [null],
      parsed_qualification: [''],
      parsed_institute: [''],
      parsed_job_title: [''],
      parsed_certifications: ['']
    });
  }

  onCountryChange(dialCode: string): void {
    this.mobileCountryCode.set(dialCode);
    this.confirmForm.patchValue({ parsed_mobile_country_code: dialCode });
  }

  private loadProfile(): void {
    this.isLoading.set(true);
    this.onboardingService.getProfile().subscribe({
      next: (response) => {
        this.profile.set(response.profile);
        this.populateForm(response.profile);
        this.isLoading.set(false);
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set('Failed to load profile data. Please try again.');
        console.error('Failed to load profile:', err);
      }
    });
  }

  private populateForm(profile: UserProfile): void {
    this.confirmForm.patchValue({
      parsed_name: profile.parsed_name || '',
      parsed_age: profile.parsed_age || '',
      parsed_phone: profile.parsed_phone || '',
      parsed_mobile_country_code: profile.parsed_mobile_country_code || '+91',
      parsed_email: profile.parsed_email || '',
      parsed_experience_years: profile.parsed_experience_years,
      parsed_qualification: profile.parsed_qualification || '',
      parsed_institute: profile.parsed_institute || '',
      parsed_job_title: profile.parsed_job_title || '',
      parsed_certifications: profile.parsed_certifications?.join(', ') || ''
    });

    if (profile.parsed_mobile_country_code) {
      this.mobileCountryCode.set(profile.parsed_mobile_country_code);
      // Sync the intl phone input country flag after the component renders
      setTimeout(() => {
        if (this.phoneInputRef) {
          this.phoneInputRef.setCountryByDialCode(profile.parsed_mobile_country_code!);
        }
      }, 200);
    }
  }

  onSubmit(): void {
    this.isSubmitting.set(true);
    this.errorMessage.set('');

    const formValues = this.confirmForm.value;

    // Convert certifications string back to array
    const certifications = formValues.parsed_certifications
      ? formValues.parsed_certifications.split(',').map((c: string) => c.trim()).filter((c: string) => c)
      : [];

    const data: ParsedProfileData = {
      parsed_name: formValues.parsed_name || null,
      parsed_age: formValues.parsed_age || null,
      parsed_phone: formValues.parsed_phone || null,
      parsed_mobile_country_code: this.mobileCountryCode() || null,
      parsed_email: formValues.parsed_email || null,
      parsed_experience_years: formValues.parsed_experience_years ? Number(formValues.parsed_experience_years) : null,
      parsed_qualification: formValues.parsed_qualification || null,
      parsed_institute: formValues.parsed_institute || null,
      parsed_job_title: formValues.parsed_job_title || null,
      parsed_certifications: certifications.length > 0 ? certifications : null
    };

    this.onboardingService.confirmProfile(data).pipe(
      switchMap(() => this.authService.loadCurrentUser())
    ).subscribe({
      next: () => {
        this.isSubmitting.set(false);
        this.router.navigate(['/analyze']);
      },
      error: (err) => {
        this.isSubmitting.set(false);
        this.errorMessage.set(err.error?.message || 'Failed to save profile. Please try again.');
      }
    });
  }

  goBack(): void {
    this.router.navigate(['/onboarding']);
  }
}
