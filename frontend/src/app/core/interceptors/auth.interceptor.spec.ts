import { TestBed } from '@angular/core/testing';
import { HttpRequest, HttpResponse, HttpErrorResponse, HttpHandlerFn } from '@angular/common/http';
import { of, throwError } from 'rxjs';
import { authInterceptor } from './auth.interceptor';
import { AuthService } from '../services/auth.service';

describe('authInterceptor', () => {
  let authServiceSpy: Partial<AuthService>;

  beforeEach(() => {
    authServiceSpy = {
      getToken: jest.fn(),
      forceLogout: jest.fn()
    };

    localStorage.clear();
    jest.clearAllMocks();

    TestBed.configureTestingModule({
      providers: [
        { provide: AuthService, useValue: authServiceSpy }
      ]
    });
  });

  it('should add Authorization header when token exists', () => {
    (authServiceSpy.getToken as jest.Mock).mockReturnValue('test-token-123');
    const req = new HttpRequest('GET', '/api/test');
    const mockNext: HttpHandlerFn = jest.fn((r) => of(new HttpResponse({ status: 200 })));

    TestBed.runInInjectionContext(() => {
      authInterceptor(req, mockNext).subscribe();
    });

    const passedReq = (mockNext as jest.Mock).mock.calls[0][0] as HttpRequest<any>;
    expect(passedReq.headers.get('Authorization')).toBe('Bearer test-token-123');
  });

  it('should add Accept: application/json header always', () => {
    (authServiceSpy.getToken as jest.Mock).mockReturnValue(null);
    const req = new HttpRequest('GET', '/api/test');
    const mockNext: HttpHandlerFn = jest.fn((r) => of(new HttpResponse({ status: 200 })));

    TestBed.runInInjectionContext(() => {
      authInterceptor(req, mockNext).subscribe();
    });

    const passedReq = (mockNext as jest.Mock).mock.calls[0][0] as HttpRequest<any>;
    expect(passedReq.headers.get('Accept')).toBe('application/json');
  });

  it('should not add Authorization header when no token', () => {
    (authServiceSpy.getToken as jest.Mock).mockReturnValue(null);
    const req = new HttpRequest('GET', '/api/test');
    const mockNext: HttpHandlerFn = jest.fn((r) => of(new HttpResponse({ status: 200 })));

    TestBed.runInInjectionContext(() => {
      authInterceptor(req, mockNext).subscribe();
    });

    const passedReq = (mockNext as jest.Mock).mock.calls[0][0] as HttpRequest<any>;
    expect(passedReq.headers.has('Authorization')).toBe(false);
  });

  it('should call forceLogout on 401 error', () => {
    (authServiceSpy.getToken as jest.Mock).mockReturnValue('expired-token');
    const req = new HttpRequest('GET', '/api/test');
    const mockNext: HttpHandlerFn = jest.fn(() =>
      throwError(() => new HttpErrorResponse({ status: 401, statusText: 'Unauthorized' }))
    );

    TestBed.runInInjectionContext(() => {
      authInterceptor(req, mockNext).subscribe({
        error: () => {}
      });
    });

    expect(authServiceSpy.forceLogout).toHaveBeenCalled();
  });

  it('should pass through non-401 errors unchanged', () => {
    (authServiceSpy.getToken as jest.Mock).mockReturnValue('test-token');
    const req = new HttpRequest('GET', '/api/test');
    const serverError = new HttpErrorResponse({ status: 500, statusText: 'Server Error' });
    const mockNext: HttpHandlerFn = jest.fn(() => throwError(() => serverError));
    let receivedError: HttpErrorResponse | undefined;

    TestBed.runInInjectionContext(() => {
      authInterceptor(req, mockNext).subscribe({
        error: (err) => { receivedError = err; }
      });
    });

    expect(receivedError?.status).toBe(500);
    expect(authServiceSpy.forceLogout).not.toHaveBeenCalled();
  });

  it('should pass through successful responses unchanged', () => {
    (authServiceSpy.getToken as jest.Mock).mockReturnValue('test-token');
    const req = new HttpRequest('GET', '/api/test');
    const mockResponse = new HttpResponse({ status: 200, body: { data: 'test' } });
    const mockNext: HttpHandlerFn = jest.fn(() => of(mockResponse));
    let receivedResponse: HttpResponse<any> | undefined;

    TestBed.runInInjectionContext(() => {
      authInterceptor(req, mockNext).subscribe({
        next: (res) => { receivedResponse = res as HttpResponse<any>; }
      });
    });

    expect(receivedResponse?.status).toBe(200);
    expect(receivedResponse?.body).toEqual({ data: 'test' });
  });
});
