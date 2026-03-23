import { ComponentFixture, TestBed, fakeAsync, tick } from '@angular/core/testing';
import { ReactiveFormsModule, AbstractControl } from '@angular/forms';
import { Router, ActivatedRoute } from '@angular/router';
import { RouterTestingModule } from '@angular/router/testing';
import { of, throwError } from 'rxjs';
import { RegisterComponent } from './register.component';
import { AuthService } from '../../../../core/services/auth.service';
import { OnboardingService } from '../../../../core/services/onboarding.service';
import { FileStorageService } from '../../../../core/services/file-storage.service';

describe('RegisterComponent', () => {
  let component: RegisterComponent;
  let fixture: ComponentFixture<RegisterComponent>;
  let authServiceSpy: jest.Mocked<Partial<AuthService>>;
  let onboardingServiceSpy: jest.Mocked<Partial<OnboardingService>>;
  let fileStorageServiceSpy: jest.Mocked<Partial<FileStorageService>>;
  let router: Router;

  const mockUser = {
    id: 1,
    name: 'New User',
    email: 'new@example.com',
    email_verified_at: null,
    created_at: '2024-01-01T00:00:00.000Z',
    updated_at: '2024-01-01T00:00:00.000Z'
  };

  const mockAuthResponse = {
    message: 'User registered successfully',
    user: mockUser,
    token: 'test-token-12345',
    token_type: 'Bearer'
  };

  beforeEach(async () => {
    authServiceSpy = {
      register: jest.fn(),
      socialLogin: jest.fn()
    } as unknown as jest.Mocked<Partial<AuthService>>;

    onboardingServiceSpy = {
      hasPendingOnboarding: jest.fn().mockReturnValue(false),
      getPendingOnboarding: jest.fn().mockReturnValue(null),
      clearPendingOnboarding: jest.fn(),
      savePendingOnboarding: jest.fn(),
      submitOnboarding: jest.fn(),
      parseProfile: jest.fn(),
    } as unknown as jest.Mocked<Partial<OnboardingService>>;

    fileStorageServiceSpy = {
      getFile: jest.fn().mockResolvedValue(null),
      storeFile: jest.fn().mockResolvedValue(undefined),
      clearFile: jest.fn().mockResolvedValue(undefined),
    } as unknown as jest.Mocked<Partial<FileStorageService>>;

    await TestBed.configureTestingModule({
      imports: [RegisterComponent, ReactiveFormsModule, RouterTestingModule.withRoutes([])],
      providers: [
        { provide: AuthService, useValue: authServiceSpy },
        { provide: OnboardingService, useValue: onboardingServiceSpy },
        { provide: FileStorageService, useValue: fileStorageServiceSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { queryParams: {} } } }
      ]
    }).compileComponents();

    router = TestBed.inject(Router);
    jest.spyOn(router, 'navigate').mockResolvedValue(true);

    fixture = TestBed.createComponent(RegisterComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should initialize with empty form', () => {
    expect(component.registerForm.get('name')?.value).toBe('');
    expect(component.registerForm.get('email')?.value).toBe('');
    expect(component.registerForm.get('password')?.value).toBe('');
    expect(component.registerForm.get('password_confirmation')?.value).toBe('');
  });

  it('should have invalid form when empty', () => {
    expect(component.registerForm.valid).toBeFalsy();
  });

  describe('form validation', () => {
    it('should require name', () => {
      const name = component.registerForm.get('name');
      expect(name?.errors?.['required']).toBeTruthy();
    });

    it('should require name minimum length 2', () => {
      const name = component.registerForm.get('name');
      name?.setValue('A');
      expect(name?.errors?.['minlength']).toBeTruthy();
    });

    it('should require name maximum length 255', () => {
      const name = component.registerForm.get('name');
      name?.setValue('A'.repeat(256));
      expect(name?.errors?.['maxlength']).toBeTruthy();
    });

    it('should require email', () => {
      const email = component.registerForm.get('email');
      expect(email?.errors?.['required']).toBeTruthy();
    });

    it('should validate email format', () => {
      const email = component.registerForm.get('email');
      email?.setValue('invalid');
      expect(email?.errors?.['email']).toBeTruthy();

      email?.setValue('valid@email.com');
      expect(email?.errors).toBeNull();
    });

    it('should require password', () => {
      const password = component.registerForm.get('password');
      expect(password?.errors?.['required']).toBeTruthy();
    });

    it('should require password minimum length 8', () => {
      const password = component.registerForm.get('password');
      password?.setValue('Short1!');
      expect(password?.errors?.['minlength']).toBeTruthy();
    });

    it('should validate linkedin_url format when provided', () => {
      const linkedinUrl = component.registerForm.get('linkedin_url');
      linkedinUrl?.setValue('invalid-url');
      expect(linkedinUrl?.errors?.['pattern']).toBeTruthy();

      linkedinUrl?.setValue('https://linkedin.com/in/valid-profile');
      expect(linkedinUrl?.errors).toBeNull();
    });

    it('should allow empty linkedin_url', () => {
      const linkedinUrl = component.registerForm.get('linkedin_url');
      linkedinUrl?.setValue('');
      expect(linkedinUrl?.errors).toBeNull();
    });
  });

  describe('passwordStrengthValidator', () => {
    it('should pass with uppercase, lowercase, number, and symbol', () => {
      const result = component.passwordStrengthValidator({ value: 'Password1!' } as AbstractControl);
      expect(result).toBeNull();
    });

    it('should fail without uppercase', () => {
      const result = component.passwordStrengthValidator({ value: 'password1!' } as AbstractControl);
      expect(result?.['passwordStrength'].hasUpperCase).toBe(false);
    });

    it('should fail without lowercase', () => {
      const result = component.passwordStrengthValidator({ value: 'PASSWORD1!' } as AbstractControl);
      expect(result?.['passwordStrength'].hasLowerCase).toBe(false);
    });

    it('should fail without number', () => {
      const result = component.passwordStrengthValidator({ value: 'Password!' } as AbstractControl);
      expect(result?.['passwordStrength'].hasNumber).toBe(false);
    });

    it('should fail without symbol', () => {
      const result = component.passwordStrengthValidator({ value: 'Password1' } as AbstractControl);
      expect(result?.['passwordStrength'].hasSymbol).toBe(false);
    });

    it('should return null for empty value', () => {
      const result = component.passwordStrengthValidator({ value: '' } as AbstractControl);
      expect(result).toBeNull();
    });

    it('should return detailed error object with missing criteria', () => {
      const result = component.passwordStrengthValidator({ value: 'weakpass' } as AbstractControl);
      expect(result?.['passwordStrength']).toEqual({
        hasUpperCase: false,
        hasLowerCase: true,
        hasNumber: false,
        hasSymbol: false
      });
    });
  });

  describe('passwordMatchValidator', () => {
    it('should pass when passwords match', () => {
      component.registerForm.patchValue({
        password: 'Password1!',
        password_confirmation: 'Password1!'
      });
      expect(component.registerForm.errors?.['passwordMismatch']).toBeFalsy();
    });

    it('should fail when passwords do not match', () => {
      component.registerForm.patchValue({
        password: 'Password1!',
        password_confirmation: 'Different1!'
      });
      expect(component.registerForm.errors?.['passwordMismatch']).toBeTruthy();
    });

    it('should pass when both are empty', () => {
      component.registerForm.patchValue({
        password: '',
        password_confirmation: ''
      });
      expect(component.registerForm.errors?.['passwordMismatch']).toBeFalsy();
    });
  });

  describe('getPasswordStrengthClass', () => {
    it('should return empty string for empty password', () => {
      component.registerForm.get('password')?.setValue('');
      expect(component.getPasswordStrengthClass()).toBe('');
    });

    it('should return weak for low strength', () => {
      component.registerForm.get('password')?.setValue('ab');
      expect(component.getPasswordStrengthClass()).toBe('weak');
    });

    it('should return medium for medium strength', () => {
      component.registerForm.get('password')?.setValue('Password1');
      expect(component.getPasswordStrengthClass()).toBe('medium');
    });

    it('should return strong for full strength', () => {
      component.registerForm.get('password')?.setValue('Password1!');
      expect(component.getPasswordStrengthClass()).toBe('strong');
    });
  });

  describe('form submission', () => {
    const validFormData = {
      name: 'New User',
      email: 'new@example.com',
      linkedin_url: '',
      password: 'Password1!',
      password_confirmation: 'Password1!'
    };

    it('should not submit when form is invalid', () => {
      component.onSubmit();
      expect(authServiceSpy.register).not.toHaveBeenCalled();
    });

    it('should mark all fields as touched on invalid submit', () => {
      component.onSubmit();
      expect(component.registerForm.get('name')?.touched).toBeTruthy();
      expect(component.registerForm.get('email')?.touched).toBeTruthy();
    });

    it('should call authService.register on valid submit', fakeAsync(() => {
      component.registerForm.patchValue(validFormData);
      authServiceSpy.register!.mockReturnValue(of(mockAuthResponse));

      component.onSubmit();
      tick();

      expect(authServiceSpy.register).toHaveBeenCalledWith(validFormData);
    }));

    it('should navigate to dashboard on success', fakeAsync(() => {
      component.registerForm.patchValue(validFormData);
      authServiceSpy.register!.mockReturnValue(of(mockAuthResponse));

      component.onSubmit();
      tick();

      expect(router.navigate).toHaveBeenCalledWith(['/dashboard']);
    }));

    it('should display field errors from 422 response', fakeAsync(() => {
      component.registerForm.patchValue(validFormData);
      authServiceSpy.register!.mockReturnValue(
        throwError(() => ({
          status: 422,
          error: {
            message: 'Validation failed',
            errors: { email: ['Email already taken'] }
          }
        }))
      );

      component.onSubmit();
      tick();

      expect(component.fieldErrors['email']).toContain('Email already taken');
      expect(component.errorMessage).toBe('Validation failed');
    }));

    it('should display connection error for status 0', fakeAsync(() => {
      component.registerForm.patchValue(validFormData);
      authServiceSpy.register!.mockReturnValue(throwError(() => ({ status: 0 })));

      component.onSubmit();
      tick();

      expect(component.errorMessage).toBe('Unable to connect to the server. Please try again.');
    }));

    it('should display generic error for other failures', fakeAsync(() => {
      component.registerForm.patchValue(validFormData);
      authServiceSpy.register!.mockReturnValue(throwError(() => ({ status: 500 })));

      component.onSubmit();
      tick();

      expect(component.errorMessage).toBe('An error occurred. Please try again.');
    }));

    it('should set loading state during submission', fakeAsync(() => {
      component.registerForm.patchValue(validFormData);
      authServiceSpy.register!.mockReturnValue(of(mockAuthResponse));

      expect(component.isLoading).toBeFalsy();
      component.onSubmit();
      expect(component.isLoading).toBeTruthy();
      tick();
    }));
  });

  describe('visibility toggles', () => {
    it('should toggle password visibility', () => {
      expect(component.showPassword).toBeFalsy();
      component.togglePasswordVisibility();
      expect(component.showPassword).toBeTruthy();
      component.togglePasswordVisibility();
      expect(component.showPassword).toBeFalsy();
    });

    it('should toggle confirm password visibility', () => {
      expect(component.showConfirmPassword).toBeFalsy();
      component.toggleConfirmPasswordVisibility();
      expect(component.showConfirmPassword).toBeTruthy();
      component.toggleConfirmPasswordVisibility();
      expect(component.showConfirmPassword).toBeFalsy();
    });
  });

  describe('socialLogin', () => {
    it('should call authService.socialLogin with provider', () => {
      component.socialLogin('google');
      expect(authServiceSpy.socialLogin).toHaveBeenCalledWith('google');
      expect(component.socialLoading).toBe('google');
    });
  });

  describe('getFieldError', () => {
    it('should return first error for a field', () => {
      component.fieldErrors = { email: ['Email is required', 'Email is invalid'] };
      expect(component.getFieldError('email')).toBe('Email is required');
    });

    it('should return null when no errors for field', () => {
      component.fieldErrors = {};
      expect(component.getFieldError('email')).toBeNull();
    });
  });
});
