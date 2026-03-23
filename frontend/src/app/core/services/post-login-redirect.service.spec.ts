import { TestBed } from '@angular/core/testing';
import { Router } from '@angular/router';
import { PostLoginRedirectService } from './post-login-redirect.service';
import { AuthService } from './auth.service';
import { signal } from '@angular/core';

describe('PostLoginRedirectService', () => {
  let service: PostLoginRedirectService;
  let routerSpy: jest.Mocked<Partial<Router>>;
  let authServiceMock: Partial<AuthService>;

  const profileStatusSignal = signal<string | null>(null);

  beforeEach(() => {
    routerSpy = {
      navigate: jest.fn().mockResolvedValue(true),
      navigateByUrl: jest.fn().mockResolvedValue(true),
    };

    authServiceMock = {
      profileStatus: profileStatusSignal.asReadonly() as unknown as AuthService['profileStatus'],
    };

    TestBed.configureTestingModule({
      providers: [
        PostLoginRedirectService,
        { provide: Router, useValue: routerSpy },
        { provide: AuthService, useValue: authServiceMock },
      ],
    });

    service = TestBed.inject(PostLoginRedirectService);
  });

  afterEach(() => {
    profileStatusSignal.set(null);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });

  describe('navigatePostLogin', () => {
    it('should navigate to /profile when profile is confirmed', () => {
      profileStatusSignal.set('confirmed');
      service.navigatePostLogin();
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/profile']);
    });

    it('should navigate to /onboarding/confirm when profile is parsed', () => {
      profileStatusSignal.set('parsed');
      service.navigatePostLogin();
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/onboarding/confirm']);
    });

    it('should navigate to /onboarding/confirm when profile is pending', () => {
      profileStatusSignal.set('pending');
      service.navigatePostLogin();
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/onboarding/confirm']);
    });

    it('should navigate to /onboarding when no profile exists', () => {
      profileStatusSignal.set(null);
      service.navigatePostLogin();
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/onboarding']);
    });

    it('should honor explicit returnUrl', () => {
      profileStatusSignal.set('confirmed');
      service.navigatePostLogin('/settings');
      expect(routerSpy.navigateByUrl).toHaveBeenCalledWith('/settings');
      expect(routerSpy.navigate).not.toHaveBeenCalled();
    });

    it('should ignore /dashboard as returnUrl and use profile status', () => {
      profileStatusSignal.set('confirmed');
      service.navigatePostLogin('/dashboard');
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/profile']);
      expect(routerSpy.navigateByUrl).not.toHaveBeenCalled();
    });

    it('should ignore / as returnUrl and use profile status', () => {
      profileStatusSignal.set('confirmed');
      service.navigatePostLogin('/');
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/profile']);
      expect(routerSpy.navigateByUrl).not.toHaveBeenCalled();
    });
  });
});
