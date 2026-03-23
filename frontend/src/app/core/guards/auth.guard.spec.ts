import { TestBed } from '@angular/core/testing';
import { Router, ActivatedRouteSnapshot, RouterStateSnapshot } from '@angular/router';
import { authGuard, guestGuard } from './auth.guard';
import { AuthService } from '../services/auth.service';

describe('Auth Guards', () => {
  let authServiceSpy: Partial<AuthService>;
  let routerSpy: jest.Mocked<Partial<Router>>;

  const mockRoute = {} as ActivatedRouteSnapshot;

  beforeEach(() => {
    authServiceSpy = {
      isAuthenticated: jest.fn() as any
    };

    routerSpy = {
      navigate: jest.fn()
    } as jest.Mocked<Partial<Router>>;

    TestBed.configureTestingModule({
      providers: [
        { provide: AuthService, useValue: authServiceSpy },
        { provide: Router, useValue: routerSpy }
      ]
    });
  });

  describe('authGuard', () => {
    it('should return true when user is authenticated', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(true);
      const mockState = { url: '/dashboard' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => authGuard(mockRoute, mockState));

      expect(result).toBe(true);
    });

    it('should redirect to /login when user is not authenticated', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/dashboard' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => authGuard(mockRoute, mockState));

      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/login'], {
        queryParams: { returnUrl: '/dashboard' }
      });
    });

    it('should pass returnUrl as query parameter when redirecting', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/settings/profile' } as RouterStateSnapshot;

      TestBed.runInInjectionContext(() => authGuard(mockRoute, mockState));

      expect(routerSpy.navigate).toHaveBeenCalledWith(['/login'], {
        queryParams: { returnUrl: '/settings/profile' }
      });
    });
  });

  describe('guestGuard', () => {
    it('should return true when user is not authenticated', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/login' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => guestGuard(mockRoute, mockState));

      expect(result).toBe(true);
    });

    it('should redirect to /dashboard when user is authenticated', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(true);
      const mockState = { url: '/login' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => guestGuard(mockRoute, mockState));

      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/dashboard']);
    });
  });
});
