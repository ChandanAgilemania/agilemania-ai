import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { UserProfile } from '../models/user.model';

export interface ProfileUpdateResponse {
  message: string;
  profile: UserProfile;
}

export interface PhotoUploadResponse {
  message: string;
  photo_path: string;
  profile: UserProfile;
}

export interface ReparseResponse {
  message: string;
  profile: UserProfile;
}

@Injectable({
  providedIn: 'root',
})
export class ProfileService {
  private http = inject(HttpClient);
  private apiUrl = environment.apiUrl;

  /**
   * Update personal info fields on the user profile.
   * PUT /api/v1/profile
   */
  updateProfile(data: Partial<UserProfile>): Observable<ProfileUpdateResponse> {
    return this.http.put<ProfileUpdateResponse>(`${this.apiUrl}/profile`, data);
  }

  /**
   * Upload or update profile photo.
   * POST /api/v1/profile/photo
   */
  uploadPhoto(file: File): Observable<PhotoUploadResponse> {
    const formData = new FormData();
    formData.append('photo', file);
    return this.http.post<PhotoUploadResponse>(`${this.apiUrl}/profile/photo`, formData);
  }

  /**
   * Re-upload CV and re-trigger OpenAI parsing.
   * POST /api/v1/profile/reparse
   */
  reparseProfile(data: {
    cv_file: File;
    linkedin_url?: string;
    focus_area?: string;
    target_role?: string;
    location?: string;
  }): Observable<ReparseResponse> {
    const formData = new FormData();
    formData.append('cv_file', data.cv_file);
    if (data.linkedin_url) formData.append('linkedin_url', data.linkedin_url);
    if (data.focus_area) formData.append('focus_area', data.focus_area);
    if (data.target_role) formData.append('target_role', data.target_role);
    if (data.location) formData.append('location', data.location);
    return this.http.post<ReparseResponse>(`${this.apiUrl}/profile/reparse`, formData);
  }

  /**
   * Get user profile.
   * GET /api/v1/profile
   */
  getProfile(): Observable<{ profile: UserProfile | null }> {
    return this.http.get<{ profile: UserProfile | null }>(`${this.apiUrl}/profile`);
  }

  /**
   * Confirm profile data (sets status to 'confirmed').
   * POST /api/v1/onboarding/confirm
   */
  confirmProfile(data: Record<string, unknown>): Observable<ProfileUpdateResponse> {
    return this.http.post<ProfileUpdateResponse>(`${this.apiUrl}/onboarding/confirm`, data);
  }
}
