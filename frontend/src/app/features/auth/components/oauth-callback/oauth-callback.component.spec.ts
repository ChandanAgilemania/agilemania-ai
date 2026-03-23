import { TestBed } from '@angular/core/testing';
import { ReactiveFormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { OAuthCallbackComponent } from './oauth-callback.component';
import { AuthService } from '../../../../core/services/auth.service';
import { OnboardingService } from '../../../../core/services/onboarding.service';
import { FileStorageService } from '../../../../core/services/file-storage.service';
import { PostLoginRedirectService } from '../../../../core/services/post-login-redirect.service';

describe('OAuthCallbackComponent', () => {
  let authServiceSpy: jest.Mocked<Partial<AuthService>>;
  let routerSpy: jest.Mocked<Partial<Router>>;
  let onboardingServiceSpy: jest.Mocked<Partial<OnboardingService>>;
  let fileStorageServiceSpy: jest.Mocked<Partial<FileStorageService>>;
  let postLoginRedirectSpy: jest.Mocked<Partial<PostLoginRedirectService>>;

  beforeEach(() => {
    authServiceSpy = {
      handleOAuthCallback: jest.fn()
    } as unknown as jest.Mocked<Partial<AuthService>>;

    routerSpy = {
      navigate: jest.fn()
    } as jest.Mocked<Partial<Router>>;

    onboardingServiceSpy = {
      hasPendingOnboarding: jest.fn().mockReturnValue(false),
      getPendingOnboarding: jest.fn().mockReturnValue(null),
      clearPendingOnboarding: jest.fn(),
      submitOnboarding: jest.fn(),
      parseProfile: jest.fn(),
      updateLinkedinUrl: jest.fn(),
    } as unknown as jest.Mocked<Partial<OnboardingService>>;

    fileStorageServiceSpy = {
      getFile: jest.fn().mockResolvedValue(null),
      clearFile: jest.fn().mockResolvedValue(undefined),
    } as unknown as jest.Mocked<Partial<FileStorageService>>;

    postLoginRedirectSpy = {
      navigatePostLogin: jest.fn()
    } as jest.Mocked<Partial<PostLoginRedirectService>>;
  });

  function createComponent(queryParams: Record<string, string>) {
    TestBed.resetTestingModule();
    TestBed.configureTestingModule({
      imports: [OAuthCallbackComponent, ReactiveFormsModule],
      providers: [
        { provide: AuthService, useValue: authServiceSpy },
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { queryParams } } },
        { provide: OnboardingService, useValue: onboardingServiceSpy },
        { provide: FileStorageService, useValue: fileStorageServiceSpy },
        { provide: PostLoginRedirectService, useValue: postLoginRedirectSpy },
      ]
    });

    const fixture = TestBed.createComponent(OAuthCallbackComponent);
    const component = fixture.componentInstance;
    fixture.detectChanges(); // triggers ngOnInit
    return { fixture, component };
  }

  it('should create', () => {
    authServiceSpy.handleOAuthCallback!.mockReturnValue(true);
    const { component } = createComponent({ token: 'test', user: '{}' });
    expect(component).toBeTruthy();
  });

  describe('error handling', () => {
    it('should display error when error query param is present', () => {
      const { component } = createComponent({ error: 'true', message: 'OAuth denied' });

      expect(component.error).toBe('OAuth denied');
    });

    it('should use default error when message param is missing', () => {
      const { component } = createComponent({ error: 'true' });

      expect(component.error).toBe('Authentication failed. Please try again.');
    });

    it('should display error when token is missing', () => {
      const { component } = createComponent({ user: '{}' });

      expect(component.error).toBe('Invalid callback. Missing authentication data.');
    });

    it('should display error when user data is missing', () => {
      const { component } = createComponent({ token: 'test' });

      expect(component.error).toBe('Invalid callback. Missing authentication data.');
    });

    it('should display error when handleOAuthCallback returns false', () => {
      authServiceSpy.handleOAuthCallback!.mockReturnValue(false);
      const { component } = createComponent({ token: 'test', user: '{"id":1}' });

      expect(component.error).toBe('Failed to process authentication data. Please try again.');
    });
  });

  describe('success flow', () => {
    it('should call authService.handleOAuthCallback with token and user', () => {
      authServiceSpy.handleOAuthCallback!.mockReturnValue(true);
      createComponent({ token: 'abc123', user: '{"id":1,"name":"User"}' });

      expect(authServiceSpy.handleOAuthCallback).toHaveBeenCalledWith('abc123', '{"id":1,"name":"User"}');
    });

    it('should call postLoginRedirect on successful callback', () => {
      authServiceSpy.handleOAuthCallback!.mockReturnValue(true);
      createComponent({ token: 'abc123', user: '{"id":1}' });

      expect(postLoginRedirectSpy.navigatePostLogin).toHaveBeenCalled();
    });

    it('should show LinkedIn form when needs_linkedin_url is 1', () => {
      authServiceSpy.handleOAuthCallback!.mockReturnValue(true);
      const { component } = createComponent({ token: 'abc123', user: '{"id":1}', needs_linkedin_url: '1' });

      expect(component.showLinkedinForm).toBe(true);
      expect(routerSpy.navigate).not.toHaveBeenCalled();
    });
  });

  describe('goToLogin', () => {
    it('should navigate to /login', () => {
      authServiceSpy.handleOAuthCallback!.mockReturnValue(false);
      const { component } = createComponent({ token: 'test', user: '{}' });

      component.goToLogin();

      expect(routerSpy.navigate).toHaveBeenCalledWith(['/login']);
    });
  });

  describe('skipLinkedin', () => {
    it('should hide LinkedIn form and navigate to dashboard', () => {
      authServiceSpy.handleOAuthCallback!.mockReturnValue(true);
      const { component } = createComponent({ token: 'abc123', user: '{"id":1}', needs_linkedin_url: '1' });

      expect(component.showLinkedinForm).toBe(true);

      component.skipLinkedin();

      expect(component.showLinkedinForm).toBe(false);
      expect(postLoginRedirectSpy.navigatePostLogin).toHaveBeenCalled();
    });
  });
});
