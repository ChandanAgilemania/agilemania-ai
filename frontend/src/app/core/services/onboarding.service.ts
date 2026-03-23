import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  OnboardingFormData,
  OnboardingSubmitResponse,
  ParsedProfileResponse,
  UserProfile,
  LinkedinUrlUpdateResponse,
  ParsedProfileData,
  FocusAreaOption
} from '../models/user.model';

const PENDING_ONBOARDING_KEY = 'pending_onboarding';

@Injectable({
  providedIn: 'root'
})
export class OnboardingService {
  private readonly apiUrl = environment.apiUrl;

  constructor(private http: HttpClient) {}

  // ===== localStorage methods for pending onboarding =====

  savePendingOnboarding(data: OnboardingFormData): void {
    localStorage.setItem(PENDING_ONBOARDING_KEY, JSON.stringify(data));
  }

  getPendingOnboarding(): OnboardingFormData | null {
    try {
      const data = localStorage.getItem(PENDING_ONBOARDING_KEY);
      return data ? JSON.parse(data) : null;
    } catch {
      return null;
    }
  }

  clearPendingOnboarding(): void {
    localStorage.removeItem(PENDING_ONBOARDING_KEY);
  }

  hasPendingOnboarding(): boolean {
    return !!localStorage.getItem(PENDING_ONBOARDING_KEY);
  }

  // ===== API methods =====

  getFocusAreas(): Observable<{ focus_areas: FocusAreaOption[] }> {
    return this.http.get<{ focus_areas: FocusAreaOption[] }>(
      `${this.apiUrl}/focus-areas`
    );
  }

  submitOnboarding(formData: FormData): Observable<OnboardingSubmitResponse> {
    return this.http.post<OnboardingSubmitResponse>(
      `${this.apiUrl}/onboarding/submit`,
      formData
    );
  }

  parseProfile(): Observable<ParsedProfileResponse> {
    return this.http.post<ParsedProfileResponse>(
      `${this.apiUrl}/onboarding/parse`,
      {}
    );
  }

  confirmProfile(data: ParsedProfileData): Observable<ParsedProfileResponse> {
    return this.http.post<ParsedProfileResponse>(
      `${this.apiUrl}/onboarding/confirm`,
      data
    );
  }

  getProfile(): Observable<{ profile: UserProfile }> {
    return this.http.get<{ profile: UserProfile }>(
      `${this.apiUrl}/profile`
    );
  }

  updateLinkedinUrl(linkedinUrl: string): Observable<LinkedinUrlUpdateResponse> {
    return this.http.post<LinkedinUrlUpdateResponse>(
      `${this.apiUrl}/user/linkedin-url`,
      { linkedin_url: linkedinUrl }
    );
  }
}
