import { TestBed, fakeAsync, tick } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { Router } from '@angular/router';
import { AuthService } from './auth.service';
import { EvaluationService } from './evaluation.service';
import { environment } from '../../../environments/environment';

describe('AuthService', () => {
  let service: AuthService;
  let httpMock: HttpTestingController;
  let routerSpy: jest.Mocked<Router>;
  let evaluationServiceSpy: jest.Mocked<Partial<EvaluationService>>;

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

  let storedData: Record<string, string> = {};

  beforeEach(() => {
    routerSpy = {
      navigate: jest.fn()
    } as unknown as jest.Mocked<Router>;

    evaluationServiceSpy = {
      clearEvaluation: jest.fn(),
    } as unknown as jest.Mocked<Partial<EvaluationService>>;

    // Reset stored data and mocks
    storedData = {};
    jest.clearAllMocks();

    // Make localStorage mock behave like real localStorage
    (localStorage.getItem as jest.Mock).mockImplementation((key: string) => storedData[key] ?? null);
    (localStorage.setItem as jest.Mock).mockImplementation((key: string, value: string) => { storedData[key] = value; });
    (localStorage.removeItem as jest.Mock).mockImplementation((key: string) => { delete storedData[key]; });
    (localStorage.clear as jest.Mock).mockImplementation(() => { storedData = {}; });

    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule],
      providers: [
        AuthService,
        { provide: Router, useValue: routerSpy },
        { provide: EvaluationService, useValue: evaluationServiceSpy },
      ]
    });

    service = TestBed.inject(AuthService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  describe('initialization', () => {
    it('should be created', () => {
      expect(service).toBeTruthy();
    });

    it('should return null for currentUser when not authenticated', () => {
      expect(service.currentUser()).toBeNull();
    });

    it('should return false for isAuthenticated when no token', () => {
      expect(service.isAuthenticated()).toBeFalsy();
    });
  });

  describe('login', () => {
    it('should store token and user on successful login', fakeAsync(() => {
      const loginData = { email: 'test@example.com', password: 'Password123!' };

      service.login(loginData).subscribe(response => {
        expect(response.token).toBe(mockAuthResponse.token);
        expect(response.user).toEqual(mockUser);
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/login`);
      expect(req.request.method).toBe('POST');
      expect(req.request.body).toEqual(loginData);
      req.flush(mockAuthResponse);
      tick();

      expect(service.getToken()).toBe(mockAuthResponse.token);
      expect(service.currentUser()).toEqual(mockUser);
      expect(service.isAuthenticated()).toBeTruthy();
    }));

    it('should handle login error', fakeAsync(() => {
      const loginData = { email: 'test@example.com', password: 'wrong' };
      let errorResponse: any;

      service.login(loginData).subscribe({
        error: (error) => {
          errorResponse = error;
        }
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/login`);
      req.flush({ message: 'Invalid credentials' }, { status: 422, statusText: 'Unprocessable Entity' });
      tick();

      expect(errorResponse.status).toBe(422);
      expect(service.isAuthenticated()).toBeFalsy();
    }));
  });

  describe('register', () => {
    it('should store token and user on successful registration', fakeAsync(() => {
      const registerData = {
        name: 'Test User',
        email: 'test@example.com',
        password: 'Password123!',
        password_confirmation: 'Password123!'
      };

      const registerResponse = {
        ...mockAuthResponse,
        message: 'User registered successfully'
      };

      service.register(registerData).subscribe(response => {
        expect(response.token).toBe(registerResponse.token);
        expect(response.user).toEqual(mockUser);
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/register`);
      expect(req.request.method).toBe('POST');
      req.flush(registerResponse);
      tick();

      expect(service.isAuthenticated()).toBeTruthy();
    }));

    it('should handle registration validation errors', fakeAsync(() => {
      const registerData = {
        name: 'Test',
        email: 'invalid-email',
        password: 'weak',
        password_confirmation: 'weak'
      };
      let errorResponse: any;

      service.register(registerData).subscribe({
        error: (error) => {
          errorResponse = error;
        }
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/register`);
      req.flush(
        { message: 'Validation failed', errors: { email: ['Invalid email format'] } },
        { status: 422, statusText: 'Unprocessable Entity' }
      );
      tick();

      expect(errorResponse.status).toBe(422);
    }));
  });

  describe('logout', () => {
    it('should clear auth data and redirect on logout', fakeAsync(() => {
      // First, login to set up authenticated state
      const loginData = { email: 'test@example.com', password: 'Password123!' };
      service.login(loginData).subscribe();
      const loginReq = httpMock.expectOne(`${environment.apiUrl}/login`);
      loginReq.flush(mockAuthResponse);
      tick();

      // Verify we're logged in
      expect(service.getToken()).toBe('test-token-12345');

      // Now logout
      service.logout().subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/logout`);
      expect(req.request.method).toBe('POST');
      req.flush({ message: 'Successfully logged out' });
      tick();

      expect(service.getToken()).toBeNull();
      expect(service.currentUser()).toBeNull();
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/login']);
    }));
  });

  describe('loadCurrentUser', () => {
    it('should load and store user data', fakeAsync(() => {
      localStorage.setItem('auth_token', 'test-token');

      service.loadCurrentUser().subscribe(response => {
        expect(response.user).toEqual(mockUser);
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/user`);
      expect(req.request.method).toBe('GET');
      req.flush({ user: mockUser });
      tick();

      expect(service.currentUser()).toEqual(mockUser);
    }));
  });
});
