import { Injectable, inject, signal, computed } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, tap, catchError, throwError, timer, switchMap, takeWhile } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  CrsQuestionsResponse,
  CrsSubmitResponse,
  CrsScanStatusResponse,
  CrsScanResult,
} from '../models/user.model';

@Injectable({
  providedIn: 'root',
})
export class CareerRiskScannerService {
  private http = inject(HttpClient);
  private apiUrl = environment.apiUrl;

  // Signals for reactive state
  private questionsSignal = signal<CrsQuestionsResponse | null>(null);
  private scanResultSignal = signal<CrsScanResult | null>(null);
  private scanStatusSignal = signal<CrsScanStatusResponse | null>(null);
  private isLoadingSignal = signal<boolean>(false);
  private errorSignal = signal<string | null>(null);

  // Public readonly signals
  readonly questions = this.questionsSignal.asReadonly();
  readonly scanResult = this.scanResultSignal.asReadonly();
  readonly scanStatus = this.scanStatusSignal.asReadonly();
  readonly isLoading = this.isLoadingSignal.asReadonly();
  readonly error = this.errorSignal.asReadonly();

  // Computed signals
  readonly hasScanResult = computed(() => !!this.scanResultSignal());

  /**
   * Fetch CRS questions grouped by section.
   * GET /api/v1/career-risk-scanner/questions
   */
  getQuestions(): Observable<CrsQuestionsResponse> {
    this.isLoadingSignal.set(true);
    this.errorSignal.set(null);

    return this.http.get<CrsQuestionsResponse>(
      `${this.apiUrl}/career-risk-scanner/questions`
    ).pipe(
      tap((response) => {
        this.questionsSignal.set(response);
        this.isLoadingSignal.set(false);
      }),
      catchError((error) => {
        this.isLoadingSignal.set(false);
        const message = error.error?.message || 'Failed to load questions.';
        this.errorSignal.set(message);
        return throwError(() => error);
      })
    );
  }

  /**
   * Submit scan answers.
   * POST /api/v1/career-risk-scanner/submit
   */
  submitScan(answers: Record<number, number>): Observable<CrsSubmitResponse> {
    this.isLoadingSignal.set(true);
    this.errorSignal.set(null);

    return this.http.post<CrsSubmitResponse>(
      `${this.apiUrl}/career-risk-scanner/submit`,
      { answers }
    ).pipe(
      tap(() => {
        this.isLoadingSignal.set(false);
      }),
      catchError((error) => {
        this.isLoadingSignal.set(false);
        const message = error.error?.message || 'Failed to submit scan.';
        this.errorSignal.set(message);
        return throwError(() => error);
      })
    );
  }

  /**
   * Get current scan status.
   * GET /api/v1/career-risk-scanner/status
   */
  getScanStatus(): Observable<CrsScanStatusResponse> {
    return this.http.get<CrsScanStatusResponse>(
      `${this.apiUrl}/career-risk-scanner/status`
    ).pipe(
      tap((status) => {
        this.scanStatusSignal.set(status);
      })
    );
  }

  /**
   * Get full scan result.
   * GET /api/v1/career-risk-scanner/result/{scanId}
   */
  getScanResult(scanId: number): Observable<CrsScanResult> {
    return this.http.get<CrsScanResult>(
      `${this.apiUrl}/career-risk-scanner/result/${scanId}`
    ).pipe(
      tap((result) => {
        this.scanResultSignal.set(result);
        this.isLoadingSignal.set(false);
      })
    );
  }

  /**
   * Poll scan status every 3 seconds until completed or failed.
   */
  pollUntilComplete(): Observable<CrsScanStatusResponse> {
    return timer(0, 3000).pipe(
      switchMap(() => this.getScanStatus()),
      takeWhile(
        (status) => status.status !== 'completed' && status.status !== 'failed',
        true // inclusive: emit the final completed/failed status
      ),
    );
  }

  /**
   * Clear scan state (e.g., to retake the scan).
   */
  clearScan(): void {
    this.questionsSignal.set(null);
    this.scanResultSignal.set(null);
    this.scanStatusSignal.set(null);
    this.errorSignal.set(null);
    this.isLoadingSignal.set(false);
  }
}
