import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { CreditsResponse } from '../models/user.model';

@Injectable({
  providedIn: 'root'
})
export class CreditService {
  private readonly apiUrl = environment.apiUrl;
  private http = inject(HttpClient);

  getCredits(): Observable<CreditsResponse> {
    return this.http.get<CreditsResponse>(`${this.apiUrl}/credits`);
  }

  deductCredits(amount: number, description: string): Observable<{ message: string; credits_remaining: number }> {
    return this.http.post<{ message: string; credits_remaining: number }>(
      `${this.apiUrl}/credits/deduct`,
      { amount, description }
    );
  }
}
