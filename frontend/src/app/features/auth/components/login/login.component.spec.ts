import { ComponentFixture, TestBed, fakeAsync, tick } from '@angular/core/testing';
import { ReactiveFormsModule } from '@angular/forms';
import { Router, ActivatedRoute } from '@angular/router';
import { RouterTestingModule } from '@angular/router/testing';
import { of, throwError } from 'rxjs';
import { LoginComponent } from './login.component';
import { AuthService } from '../../../../core/services/auth.service';
import { PostLoginRedirectService } from '../../../../core/services/post-login-redirect.service';

describe('LoginComponent', () => {
  let component: LoginComponent;
  let fixture: ComponentFixture<LoginComponent>;
  let authServiceSpy: jest.Mocked<Partial<AuthService>>;
  let postLoginRedirectSpy: jest.Mocked<Partial<PostLoginRedirectService>>;
  let router: Router;

  const mockUser = {
    id: 1,
    name: 'Test User',
    email: 'test@example.com',
    email_verified_at: null,
    created_at: '2024-01-01T00:00:00.000Z',
    updated_at: '2024-01-01T00:00:00.000Z'
  };

  const mockAuthResponse = {
    message: 'Login successful',
    user: mockUser,
    token: 'test-token-12345',
    token_type: 'Bearer'
  };

  beforeEach(async () => {
    authServiceSpy = {
      login: jest.fn(),
      socialLogin: jest.fn()
    } as unknown as jest.Mocked<Partial<AuthService>>;

    postLoginRedirectSpy = {
      navigatePostLogin: jest.fn()
    } as jest.Mocked<Partial<PostLoginRedirectService>>;

    await TestBed.configureTestingModule({
      imports: [LoginComponent, ReactiveFormsModule, RouterTestingModule.withRoutes([])],
      providers: [
        { provide: AuthService, useValue: authServiceSpy },
        { provide: PostLoginRedirectService, useValue: postLoginRedirectSpy },
        {
          provide: ActivatedRoute,
          useValue: {
            snapshot: {
              queryParams: {}
            }
          }
        }
      ]
    }).compileComponents();

    router = TestBed.inject(Router);
    jest.spyOn(router, 'navigateByUrl').mockResolvedValue(true);

    fixture = TestBed.createComponent(LoginComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  describe('component initialization', () => {
    it('should create', () => {
      expect(component).toBeTruthy();
    });

    it('should initialize with empty form', () => {
      expect(component.loginForm.get('email')?.value).toBe('');
      expect(component.loginForm.get('password')?.value).toBe('');
    });

    it('should have invalid form when empty', () => {
      expect(component.loginForm.valid).toBeFalsy();
    });
  });

  describe('form validation', () => {
    it('should require email', () => {
      const email = component.loginForm.get('email');
      expect(email?.errors?.['required']).toBeTruthy();
    });

    it('should validate email format', () => {
      const email = component.loginForm.get('email');
      email?.setValue('invalid-email');
      expect(email?.errors?.['email']).toBeTruthy();

      email?.setValue('valid@email.com');
      expect(email?.errors).toBeNull();
    });

    it('should require password', () => {
      const password = component.loginForm.get('password');
      expect(password?.errors?.['required']).toBeTruthy();
    });

    it('should require minimum password length', () => {
      const password = component.loginForm.get('password');
      password?.setValue('short');
      expect(password?.errors?.['minlength']).toBeTruthy();

      password?.setValue('longpassword');
      expect(password?.errors).toBeNull();
    });

    it('should be valid when all fields are correctly filled', () => {
      component.loginForm.patchValue({
        email: 'test@example.com',
        password: 'Password123!'
      });
      expect(component.loginForm.valid).toBeTruthy();
    });
  });

  describe('form submission', () => {
    beforeEach(() => {
      component.loginForm.patchValue({
        email: 'test@example.com',
        password: 'Password123!'
      });
    });

    it('should not submit when form is invalid', () => {
      component.loginForm.patchValue({ email: '' });
      component.onSubmit();
      expect(authServiceSpy.login).not.toHaveBeenCalled();
    });

    it('should call authService.login on valid submit', fakeAsync(() => {
      authServiceSpy.login!.mockReturnValue(of(mockAuthResponse));

      component.onSubmit();
      tick();

      expect(authServiceSpy.login).toHaveBeenCalledWith({
        email: 'test@example.com',
        password: 'Password123!'
      });
    }));

    it('should call postLoginRedirect on successful login', fakeAsync(() => {
      authServiceSpy.login!.mockReturnValue(of(mockAuthResponse));

      component.onSubmit();
      tick();

      expect(postLoginRedirectSpy.navigatePostLogin).toHaveBeenCalledWith(undefined);
    }));

    it('should pass returnUrl to postLoginRedirect if provided', async () => {
      TestBed.resetTestingModule();

      const returnUrlRedirectSpy = {
        navigatePostLogin: jest.fn()
      } as jest.Mocked<Partial<PostLoginRedirectService>>;

      await TestBed.configureTestingModule({
        imports: [LoginComponent, ReactiveFormsModule, RouterTestingModule.withRoutes([])],
        providers: [
          { provide: AuthService, useValue: authServiceSpy },
          { provide: PostLoginRedirectService, useValue: returnUrlRedirectSpy },
          {
            provide: ActivatedRoute,
            useValue: {
              snapshot: {
                queryParams: { returnUrl: '/settings' }
              }
            }
          }
        ]
      }).compileComponents();

      const newFixture = TestBed.createComponent(LoginComponent);
      const newComponent = newFixture.componentInstance;
      newFixture.detectChanges();

      newComponent.loginForm.patchValue({
        email: 'test@example.com',
        password: 'Password123!'
      });

      authServiceSpy.login!.mockReturnValue(of(mockAuthResponse));
      newComponent.onSubmit();

      expect(returnUrlRedirectSpy.navigatePostLogin).toHaveBeenCalledWith('/settings');
    });

    it('should display error message on login failure', fakeAsync(() => {
      authServiceSpy.login!.mockReturnValue(
        throwError(() => ({
          status: 422,
          error: { message: 'Invalid credentials' }
        }))
      );

      component.onSubmit();
      tick();

      expect(component.errorMessage).toBe('Invalid credentials');
      expect(component.isLoading).toBeFalsy();
    }));

    it('should show connection error when server is unavailable', fakeAsync(() => {
      authServiceSpy.login!.mockReturnValue(
        throwError(() => ({ status: 0 }))
      );

      component.onSubmit();
      tick();

      expect(component.errorMessage).toBe('Unable to connect to the server. Please try again.');
    }));

    it('should set loading state during submission', fakeAsync(() => {
      authServiceSpy.login!.mockReturnValue(of(mockAuthResponse));

      expect(component.isLoading).toBeFalsy();
      component.onSubmit();
      expect(component.isLoading).toBeTruthy();
      tick();
    }));
  });

  describe('password visibility toggle', () => {
    it('should toggle password visibility', () => {
      expect(component.showPassword).toBeFalsy();
      component.togglePasswordVisibility();
      expect(component.showPassword).toBeTruthy();
      component.togglePasswordVisibility();
      expect(component.showPassword).toBeFalsy();
    });
  });
});
