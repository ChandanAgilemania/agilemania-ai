import { Injectable, inject, signal, computed } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { Observable, tap, catchError, throwError, BehaviorSubject } from 'rxjs';
import { environment } from '../../../environments/environment';
import { EvaluationService } from './evaluation.service';
import {
  User,
  UserRole,
  LoginRequest,
  RegisterRequest,
  AuthResponse,
  UserResponse,
  MessageResponse,
  OAuthRedirectResponse
} from '../models/user.model';

const TOKEN_KEY = 'auth_token';
const USER_KEY = 'auth_user';

@Injectable({
  providedIn: 'root'
})
export class AuthService {
  private readonly apiUrl = environment.apiUrl;

  // Using signals for reactive state management
  private currentUserSignal = signal<User | null>(this.getStoredUser());
  private isLoadingSignal = signal<boolean>(false);

  // Public computed signals
  readonly currentUser = this.currentUserSignal.asReadonly();
  readonly isAuthenticated = computed(() => !!this.currentUserSignal() && !!this.getToken());
  readonly isLoading = this.isLoadingSignal.asReadonly();

  // Role-based computed signals
  readonly userRole = computed<UserRole | null>(() => this.currentUserSignal()?.role ?? null);
  readonly isAdmin = computed(() => this.currentUserSignal()?.role === 'admin');
  readonly isPaidTier = computed(() => {
    const role = this.currentUserSignal()?.role;
    return role === 'pro' || role === 'pro_plus' || role === 'elite';
  });
  readonly isPaid = this.isPaidTier;
  readonly isPro = computed(() => this.currentUserSignal()?.role === 'pro');
  readonly isProPlus = computed(() => this.currentUserSignal()?.role === 'pro_plus');
  readonly isElite = computed(() => this.currentUserSignal()?.role === 'elite');
  readonly isFree = computed(() => this.currentUserSignal()?.role === 'free');
  readonly userCredits = computed(() => this.currentUserSignal()?.credits ?? 0);
  readonly userAvatar = computed(() => this.currentUserSignal()?.avatar ?? null);

  // Profile/evaluation computed signals
  readonly profileStatus = computed(() => this.currentUserSignal()?.profile_status ?? null);
  readonly hasConfirmedProfile = computed(() => this.currentUserSignal()?.profile_status === 'confirmed');
  readonly hasEvaluation = computed(() => this.currentUserSignal()?.has_evaluation ?? false);

  // BehaviorSubject for components that need Observable
  private authState$ = new BehaviorSubject<boolean>(this.hasValidToken());

  private evaluationService = inject(EvaluationService);

  constructor(
    private http: HttpClient,
    private router: Router
  ) {
    // Initialize auth state on service creation
    this.initializeAuthState();
  }

  private initializeAuthState(): void {
    if (this.hasValidToken()) {
      this.loadCurrentUser().subscribe({
        error: () => this.clearAuth()
      });
    }
  }

  private hasValidToken(): boolean {
    return !!this.getToken();
  }

  private getStoredUser(): User | null {
    try {
      const userJson = localStorage.getItem(USER_KEY);
      return userJson ? JSON.parse(userJson) : null;
    } catch {
      return null;
    }
  }

  getToken(): string | null {
    return localStorage.getItem(TOKEN_KEY);
  }

  private setToken(token: string): void {
    localStorage.setItem(TOKEN_KEY, token);
  }

  private setUser(user: User): void {
    localStorage.setItem(USER_KEY, JSON.stringify(user));
    this.currentUserSignal.set(user);
    this.authState$.next(true);
  }

  private clearAuth(): void {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    this.currentUserSignal.set(null);
    this.authState$.next(false);
    this.evaluationService.clearEvaluation();
  }

  /**
   * Public method for the auth interceptor to clear all state on 401.
   * Clears auth data, evaluation state, and navigates to login.
   */
  forceLogout(): void {
    this.clearAuth();
    this.router.navigate(['/login']);
  }

  register(data: RegisterRequest): Observable<AuthResponse> {
    this.isLoadingSignal.set(true);
    return this.http.post<AuthResponse>(`${this.apiUrl}/register`, data).pipe(
      tap(response => {
        this.setToken(response.token);
        this.setUser(response.user);
        this.isLoadingSignal.set(false);
      }),
      catchError(error => {
        this.isLoadingSignal.set(false);
        return throwError(() => error);
      })
    );
  }

  login(data: LoginRequest): Observable<AuthResponse> {
    this.isLoadingSignal.set(true);
    return this.http.post<AuthResponse>(`${this.apiUrl}/login`, data).pipe(
      tap(response => {
        // Clear stale evaluation data from any previous session
        this.evaluationService.clearEvaluation();
        this.setToken(response.token);
        this.setUser(response.user);
        this.isLoadingSignal.set(false);
      }),
      catchError(error => {
        this.isLoadingSignal.set(false);
        return throwError(() => error);
      })
    );
  }

  /**
   * Initiates OAuth login flow by redirecting to the provider's auth page.
   * The backend returns the provider's redirect URL, then we do a full-page redirect.
   */
  socialLogin(provider: 'google' | 'linkedin'): void {
    this.isLoadingSignal.set(true);
    this.http.get<OAuthRedirectResponse>(`${this.apiUrl}/auth/${provider}/redirect`).subscribe({
      next: (response) => {
        // Full page redirect to OAuth provider
        window.location.href = response.redirect_url;
      },
      error: (error) => {
        this.isLoadingSignal.set(false);
        console.error('OAuth redirect error:', error);
      }
    });
  }

  /**
   * Handles the OAuth callback by storing the token and user data from URL params.
   * Called by the OAuthCallbackComponent after the backend redirects back to the frontend.
   */
  handleOAuthCallback(token: string, userData: string): boolean {
    try {
      const user: User = JSON.parse(decodeURIComponent(userData));
      this.setToken(token);
      this.setUser(user);
      this.isLoadingSignal.set(false);
      return true;
    } catch (error) {
      console.error('Error handling OAuth callback:', error);
      this.isLoadingSignal.set(false);
      return false;
    }
  }

  logout(): Observable<MessageResponse> {
    this.isLoadingSignal.set(true);
    return this.http.post<MessageResponse>(`${this.apiUrl}/logout`, {}).pipe(
      tap(() => {
        this.clearAuth();
        this.isLoadingSignal.set(false);
        this.router.navigate(['/login']);
      }),
      catchError(error => {
        // Clear auth even if API call fails
        this.clearAuth();
        this.isLoadingSignal.set(false);
        this.router.navigate(['/login']);
        return throwError(() => error);
      })
    );
  }

  logoutAll(): Observable<MessageResponse> {
    this.isLoadingSignal.set(true);
    return this.http.post<MessageResponse>(`${this.apiUrl}/logout-all`, {}).pipe(
      tap(() => {
        this.clearAuth();
        this.isLoadingSignal.set(false);
        this.router.navigate(['/login']);
      }),
      catchError(error => {
        this.clearAuth();
        this.isLoadingSignal.set(false);
        this.router.navigate(['/login']);
        return throwError(() => error);
      })
    );
  }

  loadCurrentUser(): Observable<UserResponse> {
    this.isLoadingSignal.set(true);
    return this.http.get<UserResponse>(`${this.apiUrl}/user`).pipe(
      tap(response => {
        this.setUser(response.user);
        this.isLoadingSignal.set(false);
      }),
      catchError(error => {
        this.isLoadingSignal.set(false);
        return throwError(() => error);
      })
    );
  }

  // Observable for components that prefer RxJS
  getAuthState(): Observable<boolean> {
    return this.authState$.asObservable();
  }
}
