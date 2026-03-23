import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  AdminUsersResponse,
  AdminUserDetailResponse,
  AdminStatsResponse,
  UserRole,
  User
} from '../models/user.model';

@Injectable({
  providedIn: 'root'
})
export class AdminService {
  private readonly apiUrl = environment.apiUrl;
  private http = inject(HttpClient);

  getUsers(page: number = 1): Observable<AdminUsersResponse> {
    return this.http.get<AdminUsersResponse>(`${this.apiUrl}/admin/users`, {
      params: { page: page.toString() }
    });
  }

  getUser(id: number): Observable<AdminUserDetailResponse> {
    return this.http.get<AdminUserDetailResponse>(`${this.apiUrl}/admin/users/${id}`);
  }

  updateUserRole(id: number, role: UserRole): Observable<{ message: string; user: User }> {
    return this.http.put<{ message: string; user: User }>(
      `${this.apiUrl}/admin/users/${id}/role`,
      { role }
    );
  }

  updateUserCredits(id: number, credits: number, description?: string): Observable<{ message: string; user: User }> {
    return this.http.put<{ message: string; user: User }>(
      `${this.apiUrl}/admin/users/${id}/credits`,
      { credits, description }
    );
  }

  getStats(): Observable<AdminStatsResponse> {
    return this.http.get<AdminStatsResponse>(`${this.apiUrl}/admin/stats`);
  }
}
