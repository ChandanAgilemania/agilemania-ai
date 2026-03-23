import { Component, inject, signal, computed, OnInit, ViewChild } from '@angular/core';
import { FormBuilder, FormGroup, ReactiveFormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { switchMap } from 'rxjs';
import { ProfileService } from '../../../core/services/profile.service';
import { AuthService } from '../../../core/services/auth.service';
import { EvaluationService } from '../../../core/services/evaluation.service';
import { UserProfile, EvaluationStatusResponse, FocusAreaOption } from '../../../core/models/user.model';
import { OnboardingService } from '../../../core/services/onboarding.service';
import { IntlPhoneInputComponent } from '../../../shared/components/intl-phone-input/intl-phone-input.component';

@Component({
  selector: 'app-profile',
  standalone: true,
  imports: [ReactiveFormsModule, RouterLink, IntlPhoneInputComponent],
  templateUrl: './profile.component.html',
  styleUrls: ['./profile.component.scss'],
})
export class ProfileComponent implements OnInit {
  private fb = inject(FormBuilder);
  private profileService = inject(ProfileService);
  private authService = inject(AuthService);
  private evaluationService = inject(EvaluationService);
  private onboardingService = inject(OnboardingService);
  private router = inject(Router);

  @ViewChild('phoneInputRef') phoneInputRef!: IntlPhoneInputComponent;

  profile = signal<UserProfile | null>(null);
  isLoading = signal(true);
  isSaving = signal(false);
  isUploadingPhoto = signal(false);
  isReparsing = signal(false);
  isAnalyzing = signal(false);
  isDownloadingPdf = signal(false);
  successMessage = signal<string | null>(null);
  errorMessage = signal<string | null>(null);
  selectedPhoto: File | null = null;
  photoPreviewUrl = signal<string | null>(null);
  selectedCvSignal = signal<File | null>(null);
  selectedCvName = signal<string | null>(null);
  mobileCountryCode = signal<string>('+91');
  evaluationStatus = signal<EvaluationStatusResponse | null>(null);
  focusAreas = signal<FocusAreaOption[]>([]);

  // Dirty tracking
  private personalInfoDirty = signal(false);
  cvFormDirty = signal(false);
  private originalPersonalInfoJson = '';
  private originalCvFormJson = '';

  isDirty = computed(() =>
    this.personalInfoDirty() || this.cvFormDirty() || this.selectedCvSignal() !== null
  );

  canAnalyze = computed(() => {
    const p = this.profile();
    if (!p) return false;
    return p.status === 'parsed' || p.status === 'confirmed';
  });

  canViewAnalysis = computed(() => {
    const p = this.profile();
    if (!p || p.status !== 'confirmed') return false;
    return this.evaluationStatus()?.has_evaluation ?? false;
  });

  personalInfoForm!: FormGroup;
  cvForm!: FormGroup;

  ngOnInit(): void {
    this.initForms();
    this.setupDirtyTracking();
    this.loadProfile();
    this.loadEvaluationStatus();
    this.loadFocusAreas();
  }

  private loadFocusAreas(): void {
    this.onboardingService.getFocusAreas().subscribe({
      next: (response) => this.focusAreas.set(response.focus_areas),
      error: () => {},
    });
  }

  private initForms(): void {
    this.personalInfoForm = this.fb.group({
      parsed_name: [''],
      parsed_age: [''],
      parsed_phone: [''],
      parsed_mobile_country_code: [''],
      parsed_email: [''],
      parsed_experience_years: [null],
      parsed_qualification: [''],
      parsed_institute: [''],
      parsed_job_title: [''],
      parsed_certifications: [[]],
    });

    this.cvForm = this.fb.group({
      linkedin_url: [''],
      focus_area: [''],
      target_role: [''],
      location: [''],
    });
  }

  private setupDirtyTracking(): void {
    this.personalInfoForm.valueChanges.subscribe((val) => {
      this.personalInfoDirty.set(JSON.stringify(val) !== this.originalPersonalInfoJson);
    });

    this.cvForm.valueChanges.subscribe((val) => {
      this.cvFormDirty.set(JSON.stringify(val) !== this.originalCvFormJson);
    });
  }

  private captureOriginalValues(): void {
    this.originalPersonalInfoJson = JSON.stringify(this.personalInfoForm.value);
    this.originalCvFormJson = JSON.stringify(this.cvForm.value);
    this.personalInfoDirty.set(false);
    this.cvFormDirty.set(false);
  }

  private loadProfile(): void {
    this.isLoading.set(true);
    this.profileService.getProfile().subscribe({
      next: (response) => {
        this.isLoading.set(false);
        if (response.profile) {
          this.profile.set(response.profile);
          this.populateForms(response.profile);
        }
      },
      error: () => {
        this.isLoading.set(false);
        this.errorMessage.set('Failed to load profile.');
      },
    });
  }

  private loadEvaluationStatus(): void {
    this.evaluationService.getEvaluationStatus().subscribe({
      next: (status) => this.evaluationStatus.set(status),
      error: () => {},
    });
  }

  private populateForms(profile: UserProfile): void {
    this.personalInfoForm.patchValue({
      parsed_name: profile.parsed_name || '',
      parsed_age: profile.parsed_age || '',
      parsed_phone: profile.parsed_phone || '',
      parsed_mobile_country_code: profile.parsed_mobile_country_code || '+91',
      parsed_email: profile.parsed_email || '',
      parsed_experience_years: profile.parsed_experience_years,
      parsed_qualification: profile.parsed_qualification || '',
      parsed_institute: profile.parsed_institute || '',
      parsed_job_title: profile.parsed_job_title || '',
      parsed_certifications: profile.parsed_certifications || [],
    });

    this.cvForm.patchValue({
      linkedin_url: profile.linkedin_url || '',
      focus_area: profile.focus_area || '',
      target_role: profile.target_role || '',
      location: profile.location || '',
    });

    this.captureOriginalValues();

    if (profile.parsed_mobile_country_code) {
      this.mobileCountryCode.set(profile.parsed_mobile_country_code);
      setTimeout(() => {
        if (this.phoneInputRef) {
          this.phoneInputRef.setCountryByDialCode(profile.parsed_mobile_country_code!);
        }
      }, 200);
    }
  }

  onCountryChange(dialCode: string): void {
    this.mobileCountryCode.set(dialCode);
    this.personalInfoForm.patchValue({ parsed_mobile_country_code: dialCode });
  }

  onPhotoSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files.length > 0) {
      this.selectedPhoto = input.files[0];
      const reader = new FileReader();
      reader.onload = () => {
        this.photoPreviewUrl.set(reader.result as string);
      };
      reader.readAsDataURL(this.selectedPhoto);
    }
  }

  uploadPhoto(): void {
    if (!this.selectedPhoto) return;

    this.isUploadingPhoto.set(true);
    this.clearMessages();

    this.profileService.uploadPhoto(this.selectedPhoto).subscribe({
      next: (response) => {
        this.isUploadingPhoto.set(false);
        this.profile.set(response.profile);
        this.selectedPhoto = null;
        this.successMessage.set('Photo uploaded successfully.');
      },
      error: (err) => {
        this.isUploadingPhoto.set(false);
        this.errorMessage.set(err.error?.message || 'Failed to upload photo.');
      },
    });
  }

  savePersonalInfo(): void {
    this.isSaving.set(true);
    this.clearMessages();

    const data = this.personalInfoForm.value;
    data.parsed_mobile_country_code = this.mobileCountryCode();

    this.profileService.updateProfile(data).subscribe({
      next: (response) => {
        this.isSaving.set(false);
        this.profile.set(response.profile);
        this.captureOriginalValues();
        this.successMessage.set('Profile updated successfully.');
      },
      error: (err) => {
        this.isSaving.set(false);
        this.errorMessage.set(err.error?.message || 'Failed to update profile.');
      },
    });
  }

  saveCvSection(): void {
    this.isSaving.set(true);
    this.clearMessages();

    const cv = this.selectedCvSignal();
    const cvFormData = this.cvForm.value;

    if (cv) {
      // New CV file selected — upload and re-parse
      this.profileService.reparseProfile({
        cv_file: cv,
        linkedin_url: cvFormData.linkedin_url || undefined,
        focus_area: cvFormData.focus_area || undefined,
        target_role: cvFormData.target_role || undefined,
        location: cvFormData.location || undefined,
      }).subscribe({
        next: (response) => {
          this.isSaving.set(false);
          this.profile.set(response.profile);
          this.populateForms(response.profile);
          this.selectedCvSignal.set(null);
          this.selectedCvName.set(null);
          this.successMessage.set('CV uploaded and parsed successfully. Please review your updated info.');
        },
        error: (err) => {
          this.isSaving.set(false);
          this.errorMessage.set(err.error?.message || 'Failed to upload and parse CV.');
        },
      });
    } else {
      // No CV file — just save form fields
      this.profileService.updateProfile(cvFormData).subscribe({
        next: (response) => {
          this.isSaving.set(false);
          this.profile.set(response.profile);
          this.captureOriginalValues();
          this.successMessage.set('Career focus updated successfully.');
        },
        error: (err) => {
          this.isSaving.set(false);
          this.errorMessage.set(err.error?.message || 'Failed to update career focus.');
        },
      });
    }
  }

  onCvSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files.length > 0) {
      this.selectedCvSignal.set(input.files[0]);
      this.selectedCvName.set(input.files[0].name);
    }
  }

  reparseProfile(): void {
    const cv = this.selectedCvSignal();
    if (!cv) {
      this.errorMessage.set('Please select a CV file to re-parse.');
      return;
    }

    this.isReparsing.set(true);
    this.clearMessages();

    const cvFormData = this.cvForm.value;

    this.profileService.reparseProfile({
      cv_file: cv,
      linkedin_url: cvFormData.linkedin_url || undefined,
      focus_area: cvFormData.focus_area || undefined,
      target_role: cvFormData.target_role || undefined,
      location: cvFormData.location || undefined,
    }).subscribe({
      next: (response) => {
        this.isReparsing.set(false);
        this.profile.set(response.profile);
        this.populateForms(response.profile);
        this.selectedCvSignal.set(null);
        this.selectedCvName.set(null);
        this.successMessage.set('CV re-parsed successfully. Please review and save your updated info.');
      },
      error: (err) => {
        this.isReparsing.set(false);
        this.errorMessage.set(err.error?.message || 'Failed to re-parse CV.');
      },
    });
  }

  analyze(): void {
    this.isAnalyzing.set(true);
    this.clearMessages();

    const confirmData = {
      ...this.personalInfoForm.value,
      parsed_mobile_country_code: this.mobileCountryCode(),
    };

    const hasExistingEvaluation = this.evaluationStatus()?.has_evaluation ?? false;

    this.profileService.confirmProfile(confirmData).pipe(
      switchMap(() => this.authService.loadCurrentUser())
    ).subscribe({
      next: () => {
        this.isAnalyzing.set(false);
        this.evaluationService.clearEvaluation();
        this.router.navigate(['/analyze'], {
          queryParams: hasExistingEvaluation ? { force: 'true' } : {},
        });
      },
      error: (err) => {
        this.isAnalyzing.set(false);
        this.errorMessage.set(err.error?.message || 'Failed to start analysis.');
      },
    });
  }

  viewAnalysis(): void {
    this.router.navigate(['/analyze']);
  }

  downloadPdf(): void {
    const evalId = this.evaluationStatus()?.evaluation_id;
    if (!evalId) return;

    this.isDownloadingPdf.set(true);
    this.clearMessages();

    this.evaluationService.downloadReportPdf(evalId, 'SKILL_GAP').subscribe({
      next: (blob) => {
        this.isDownloadingPdf.set(false);
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'skill_gap_report.pdf';
        a.click();
        window.URL.revokeObjectURL(url);
        this.authService.loadCurrentUser().subscribe();
      },
      error: (err) => {
        this.isDownloadingPdf.set(false);
        this.errorMessage.set(err.error?.message || 'Failed to download report.');
      },
    });
  }

  getCertificationsDisplay(): string {
    const certs = this.personalInfoForm.get('parsed_certifications')?.value;
    return Array.isArray(certs) ? certs.join(', ') : '';
  }

  updateCertifications(event: Event): void {
    const input = event.target as HTMLInputElement;
    const certs = input.value.split(',').map(c => c.trim()).filter(c => c.length > 0);
    this.personalInfoForm.patchValue({ parsed_certifications: certs });
  }

  private clearMessages(): void {
    this.successMessage.set(null);
    this.errorMessage.set(null);
  }

  goToDashboard(): void {
    this.router.navigate(['/dashboard']);
  }

  goToCareerRiskScanner(): void {
    this.router.navigate(['/career-risk-scanner']);
  }

  goToCareerNarrativeBuilder(): void {
    this.router.navigate(['/career-narrative-builder']);
  }
}
