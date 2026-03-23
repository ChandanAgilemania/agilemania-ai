import { Component, signal, inject, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { RouterLink, Router } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { OnboardingService } from '../../../core/services/onboarding.service';
import { FileStorageService } from '../../../core/services/file-storage.service';
import { OnboardingFormData, FocusAreaOption } from '../../../core/models/user.model';

const CV_STORAGE_KEY = 'pending_cv_file';

@Component({
  selector: 'app-onboarding',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './onboarding.component.html',
  styleUrl: './onboarding.component.scss'
})
export class OnboardingComponent implements OnInit {
  private fb = inject(FormBuilder);
  private router = inject(Router);
  private authService = inject(AuthService);
  private onboardingService = inject(OnboardingService);
  private fileStorageService = inject(FileStorageService);

  onboardingForm: FormGroup;
  selectedFileName = signal<string>('');
  isDragOver = signal(false);
  isSubmitting = signal(false);
  submitError = signal<string>('');

  private cvFile: File | null = null;

  focusAreas = signal<FocusAreaOption[]>([]);
  isLoadingFocusAreas = signal(true);

  countries = [
    'India', 'United States', 'United Kingdom', 'Canada', 'Australia',
    'Singapore', 'UAE', 'Germany', 'Netherlands', 'Japan', 'France',
    'Sweden', 'Switzerland', 'Ireland', 'New Zealand', 'Malaysia', 'Philippines', 'Indonesia', 'Thailand',
    'Vietnam', 'South Korea', 'China', 'Other'
  ];

  ngOnInit(): void {
    this.onboardingService.getFocusAreas().subscribe({
      next: (response) => {
        this.focusAreas.set(response.focus_areas);
        this.isLoadingFocusAreas.set(false);
      },
      error: () => {
        this.isLoadingFocusAreas.set(false);
      },
    });
  }

  constructor() {
    this.onboardingForm = this.fb.group({
      focusArea: ['', Validators.required],
      cvFile: [null, Validators.required],
      linkedinUrl: ['', [Validators.required, Validators.pattern(/^https?:\/\/(www\.)?linkedin\.com\/in\/[\w-]+\/?$/)]],
      targetRole: ['', Validators.required],
      location: ['', Validators.required]
    });
  }

  onFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files.length > 0) {
      this.setFile(input.files[0]);
    }
  }

  onDragOver(event: DragEvent): void {
    event.preventDefault();
    event.stopPropagation();
    this.isDragOver.set(true);
  }

  onDragLeave(event: DragEvent): void {
    event.preventDefault();
    event.stopPropagation();
    this.isDragOver.set(false);
  }

  onDrop(event: DragEvent): void {
    event.preventDefault();
    event.stopPropagation();
    this.isDragOver.set(false);

    if (event.dataTransfer?.files && event.dataTransfer.files.length > 0) {
      const file = event.dataTransfer.files[0];
      const allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
      ];
      if (allowedTypes.includes(file.type)) {
        this.setFile(file);
      }
    }
  }

  private setFile(file: File): void {
    this.cvFile = file;
    this.selectedFileName.set(file.name);
    this.onboardingForm.patchValue({ cvFile: file });
    this.onboardingForm.get('cvFile')?.markAsTouched();
  }

  removeFile(): void {
    this.cvFile = null;
    this.selectedFileName.set('');
    this.onboardingForm.patchValue({ cvFile: null });
  }

  onSubmit(): void {
    if (this.onboardingForm.invalid) {
      this.onboardingForm.markAllAsTouched();
      return;
    }

    if (this.authService.isAuthenticated()) {
      this.submitToApi();
    } else {
      this.savePendingAndRedirect();
    }
  }

  private submitToApi(): void {
    if (!this.cvFile) return;

    this.isSubmitting.set(true);
    this.submitError.set('');

    const formData = new FormData();
    formData.append('cv_file', this.cvFile);
    formData.append('focus_area', this.onboardingForm.get('focusArea')?.value);
    formData.append('linkedin_url', this.onboardingForm.get('linkedinUrl')?.value);
    formData.append('target_role', this.onboardingForm.get('targetRole')?.value);
    formData.append('location', this.onboardingForm.get('location')?.value);

    this.onboardingService.submitOnboarding(formData).subscribe({
      next: () => {
        // After submit, trigger parsing
        this.onboardingService.parseProfile().subscribe({
          next: (parseResponse) => {
            this.isSubmitting.set(false);
            this.router.navigate(['/onboarding/confirm'], {
              state: { profile: parseResponse.profile }
            });
          },
          error: (err) => {
            this.isSubmitting.set(false);
            this.submitError.set(err.error?.message || 'Failed to parse profile. Please try again.');
          }
        });
      },
      error: (err) => {
        this.isSubmitting.set(false);
        if (err.status === 422 && err.error?.errors) {
          const firstError = Object.values(err.error.errors).flat()[0];
          this.submitError.set(firstError as string || 'Validation failed.');
        } else {
          this.submitError.set(err.error?.message || 'Failed to submit. Please try again.');
        }
      }
    });
  }

  private async savePendingAndRedirect(): Promise<void> {
    const formValues = this.onboardingForm.value;

    // Save form data (without file) to localStorage
    const pendingData: OnboardingFormData = {
      focusArea: formValues.focusArea,
      linkedinUrl: formValues.linkedinUrl,
      targetRole: formValues.targetRole,
      location: formValues.location
    };
    this.onboardingService.savePendingOnboarding(pendingData);

    // Save CV file to IndexedDB
    if (this.cvFile) {
      try {
        await this.fileStorageService.storeFile(CV_STORAGE_KEY, this.cvFile);
      } catch (e) {
        console.error('Failed to store CV file in IndexedDB:', e);
      }
    }

    // Redirect to register page with from=onboarding query param
    this.router.navigate(['/register'], { queryParams: { from: 'onboarding' } });
  }

  goBack(): void {
    this.router.navigate(['/']);
  }
}
