import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, timer, switchMap, takeWhile } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  NarrativeBuildTriggerResponse,
  NarrativeBuildStatusResponse,
  NarrativeBuildResponse,
} from '../models/user.model';

@Injectable({
  providedIn: 'root',
})
export class CareerNarrativeService {
  private http = inject(HttpClient);
  private apiUrl = environment.apiUrl;

  /**
   * Trigger narrative generation.
   * POST /api/v1/career-narrative/generate
   */
  generateNarrative(): Observable<NarrativeBuildTriggerResponse> {
    return this.http.post<NarrativeBuildTriggerResponse>(
      `${this.apiUrl}/career-narrative/generate`, {}
    );
  }

  /**
   * Get narrative generation status.
   * GET /api/v1/career-narrative/status
   */
  getNarrativeStatus(): Observable<NarrativeBuildStatusResponse> {
    return this.http.get<NarrativeBuildStatusResponse>(
      `${this.apiUrl}/career-narrative/status`
    );
  }

  /**
   * View full narrative result.
   * GET /api/v1/career-narrative/{id}
   */
  viewNarrative(id: number): Observable<NarrativeBuildResponse> {
    return this.http.get<NarrativeBuildResponse>(
      `${this.apiUrl}/career-narrative/${id}`
    );
  }

  /**
   * Poll narrative status every 3 seconds until completed or failed.
   */
  pollUntilComplete(): Observable<NarrativeBuildStatusResponse> {
    return timer(0, 3000).pipe(
      switchMap(() => this.getNarrativeStatus()),
      takeWhile(
        (status) => status.status !== 'completed' && status.status !== 'failed',
        true
      ),
    );
  }
}
