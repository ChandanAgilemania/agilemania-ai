import { TestBed } from '@angular/core/testing';
import { Router, ActivatedRouteSnapshot, RouterStateSnapshot } from '@angular/router';
import { adminGuard, paidGuard } from './role.guard';
import { AuthService } from '../services/auth.service';

describe('Role Guards', () => {
  let authServiceSpy: Partial<AuthService>;
  let routerSpy: jest.Mocked<Partial<Router>>;

  const mockRoute = {} as ActivatedRouteSnapshot;

  beforeEach(() => {
    authServiceSpy = {
      isAuthenticated: jest.fn() as any,
      isAdmin: jest.fn() as any,
      isPaid: jest.fn() as any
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

  describe('adminGuard', () => {
    it('should return true when user is authenticated and is admin', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(true);
      (authServiceSpy.isAdmin as jest.Mock).mockReturnValue(true);
      const mockState = { url: '/admin' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => adminGuard(mockRoute, mockState));

      expect(result).toBe(true);
    });

    it('should redirect to /login when user is not authenticated', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(false);
      (authServiceSpy.isAdmin as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/admin' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => adminGuard(mockRoute, mockState));

      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/login'], {
        queryParams: { returnUrl: '/admin' }
      });
    });

    it('should pass returnUrl when redirecting unauthenticated user', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(false);
      (authServiceSpy.isAdmin as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/admin/users' } as RouterStateSnapshot;

      TestBed.runInInjectionContext(() => adminGuard(mockRoute, mockState));

      expect(routerSpy.navigate).toHaveBeenCalledWith(['/login'], {
        queryParams: { returnUrl: '/admin/users' }
      });
    });

    it('should redirect to /dashboard when authenticated but not admin', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(true);
      (authServiceSpy.isAdmin as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/admin' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => adminGuard(mockRoute, mockState));

      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/dashboard']);
    });
  });

  describe('paidGuard', () => {
    it('should return true when user is authenticated and is paid', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(true);
      (authServiceSpy.isPaid as jest.Mock).mockReturnValue(true);
      (authServiceSpy.isAdmin as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/premium' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => paidGuard(mockRoute, mockState));

      expect(result).toBe(true);
    });

    it('should return true when user is authenticated and is admin', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(true);
      (authServiceSpy.isPaid as jest.Mock).mockReturnValue(false);
      (authServiceSpy.isAdmin as jest.Mock).mockReturnValue(true);
      const mockState = { url: '/premium' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => paidGuard(mockRoute, mockState));

      expect(result).toBe(true);
    });

    it('should redirect to /login when not authenticated', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(false);
      (authServiceSpy.isPaid as jest.Mock).mockReturnValue(false);
      (authServiceSpy.isAdmin as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/premium' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => paidGuard(mockRoute, mockState));

      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/login'], {
        queryParams: { returnUrl: '/premium' }
      });
    });

    it('should redirect to /dashboard when authenticated but free tier', () => {
      (authServiceSpy.isAuthenticated as jest.Mock).mockReturnValue(true);
      (authServiceSpy.isPaid as jest.Mock).mockReturnValue(false);
      (authServiceSpy.isAdmin as jest.Mock).mockReturnValue(false);
      const mockState = { url: '/premium' } as RouterStateSnapshot;

      const result = TestBed.runInInjectionContext(() => paidGuard(mockRoute, mockState));

      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/dashboard']);
    });
  });
});
