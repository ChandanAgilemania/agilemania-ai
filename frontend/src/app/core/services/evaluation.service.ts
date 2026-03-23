import { Injectable, inject, signal, computed } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, tap, catchError, throwError, timer, switchMap, takeWhile } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  EvaluationResponse,
  EvaluationStatusResponse,
  EvaluationStartedResponse,
  DownloadResponse,
  ReportViewResponse,
  GenerateCvTriggerResponse,
  GeneratedCvStatusResponse,
  GeneratedCvResponse,
  LearningGoalsResponse,
} from '../models/user.model';

@Injectable({
  providedIn: 'root',
})
export class EvaluationService {
  private http = inject(HttpClient);
  private apiUrl = environment.apiUrl;

  // Signals for reactive state
  private evaluationSignal = signal<EvaluationResponse | null>(null);
  private isEvaluatingSignal = signal<boolean>(false);
  private isDownloadingSignal = signal<boolean>(false);
  private evaluationErrorSignal = signal<string | null>(null);
  private progressStepSignal = signal<string | null>(null);

  // Public readonly signals
  readonly evaluation = this.evaluationSignal.asReadonly();
  readonly isEvaluating = this.isEvaluatingSignal.asReadonly();
  readonly isDownloading = this.isDownloadingSignal.asReadonly();
  readonly evaluationError = this.evaluationErrorSignal.asReadonly();
  readonly progressStep = this.progressStepSignal.asReadonly();

  // Computed signals
  readonly hasEvaluation = computed(() => !!this.evaluationSignal());
  readonly scores = computed(() => this.evaluationSignal()?.evaluation?.scores ?? null);
  readonly reportPreview = computed(() => this.evaluationSignal()?.report_preview ?? null);

  /**
   * Start the evaluation pipeline.
   * Returns the full response for cache hits (200), or a started response for async (202).
   * POST /api/v1/evaluate
   */
  startEvaluation(force: boolean = false): Observable<EvaluationStartedResponse | EvaluationResponse> {
    this.isEvaluatingSignal.set(true);
    this.evaluationErrorSignal.set(null);
    this.progressStepSignal.set('starting');

    return this.http.post<EvaluationStartedResponse | EvaluationResponse>(
      `${this.apiUrl}/evaluate`, { force }
    ).pipe(
      tap((response: EvaluationStartedResponse | EvaluationResponse) => {
        // Cache hit: response has 'evaluation' property (full EvaluationResponse)
        if ('evaluation' in response && response.evaluation) {
          this.evaluationSignal.set(response as EvaluationResponse);
          this.isEvaluatingSignal.set(false);
          this.progressStepSignal.set('completed');
        }
        // Async: response has 'progress_step' (EvaluationStartedResponse)
        if ('progress_step' in response && response.progress_step) {
          this.progressStepSignal.set(response.progress_step);
        }
      }),
      catchError((error) => {
        this.isEvaluatingSignal.set(false);
        this.progressStepSignal.set(null);
        const message = error.error?.message || error.error?.error || 'Evaluation failed. Please try again.';
        this.evaluationErrorSignal.set(message);
        return throwError(() => error);
      })
    );
  }

  /**
   * Poll evaluation status every 3 seconds until completed or failed.
   * Emits progress updates and completes when evaluation is done.
   */
  pollUntilComplete(): Observable<EvaluationStatusResponse> {
    return timer(0, 3000).pipe(
      switchMap(() => this.getEvaluationStatus()),
      tap((status) => {
        if (status.progress_step) {
          this.progressStepSignal.set(status.progress_step);
        }
      }),
      takeWhile(
        (status) => status.status !== 'completed' && status.status !== 'failed',
        true // inclusive: emit the final completed/failed status
      ),
    );
  }

  /**
   * Fetch full evaluation results after async completion.
   * GET /api/v1/evaluation/{evaluationId}/results
   */
  getEvaluationResults(evaluationId: number): Observable<EvaluationResponse> {
    return this.http.get<EvaluationResponse>(
      `${this.apiUrl}/evaluation/${evaluationId}/results`
    ).pipe(
      tap((response) => {
        this.evaluationSignal.set(response);
        this.isEvaluatingSignal.set(false);
        this.progressStepSignal.set('completed');
      })
    );
  }

  /**
   * Get evaluation status for the current user.
   * GET /api/v1/evaluation/status
   */
  getEvaluationStatus(): Observable<EvaluationStatusResponse> {
    return this.http.get<EvaluationStatusResponse>(`${this.apiUrl}/evaluation/status`);
  }

  /**
   * Download a full report as PDF (deducts credits).
   * POST /api/v1/report/download with format=pdf
   */
  downloadReportPdf(evaluationId: number, reportType: string): Observable<Blob> {
    return this.http.post(`${this.apiUrl}/report/download`, {
      evaluation_id: evaluationId,
      report_type: reportType,
      format: 'pdf',
    }, {
      responseType: 'blob',
    });
  }

  /**
   * Download a full report as DOCX (deducts credits).
   * POST /api/v1/report/download with format=docx
   */
  downloadReportDocx(evaluationId: number, reportType: string): Observable<Blob> {
    return this.http.post(`${this.apiUrl}/report/download`, {
      evaluation_id: evaluationId,
      report_type: reportType,
      format: 'docx',
    }, {
      responseType: 'blob',
    });
  }

  /**
   * View a report (free, no credits).
   * GET /api/v1/evaluation/{evaluationId}/report/{reportType}
   */
  viewReport(evaluationId: number, reportType: string): Observable<ReportViewResponse> {
    return this.http.get<ReportViewResponse>(
      `${this.apiUrl}/evaluation/${evaluationId}/report/${reportType}`
    );
  }

  // --- Premium CV Generation ---

  /**
   * Trigger premium CV generation.
   * POST /api/v1/evaluation/{evaluationId}/generate-cv
   */
  generatePremiumCv(evaluationId: number): Observable<GenerateCvTriggerResponse> {
    return this.http.post<GenerateCvTriggerResponse>(
      `${this.apiUrl}/evaluation/${evaluationId}/generate-cv`, {}
    );
  }

  /**
   * Get CV generation status.
   * GET /api/v1/evaluation/{evaluationId}/generated-cv/status
   */
  getGeneratedCvStatus(evaluationId: number): Observable<GeneratedCvStatusResponse> {
    return this.http.get<GeneratedCvStatusResponse>(
      `${this.apiUrl}/evaluation/${evaluationId}/generated-cv/status`
    );
  }

  /**
   * Poll CV generation status every 3 seconds until completed or failed.
   */
  pollGeneratedCvUntilComplete(evaluationId: number): Observable<GeneratedCvStatusResponse> {
    return timer(0, 3000).pipe(
      switchMap(() => this.getGeneratedCvStatus(evaluationId)),
      takeWhile(
        (status) => status.status !== 'completed' && status.status !== 'failed',
        true
      ),
    );
  }

  /**
   * View the full generated CV result (free, no credits).
   * GET /api/v1/evaluation/{evaluationId}/generated-cv
   */
  viewGeneratedCv(evaluationId: number): Observable<GeneratedCvResponse> {
    return this.http.get<GeneratedCvResponse>(
      `${this.apiUrl}/evaluation/${evaluationId}/generated-cv`
    );
  }

  /**
   * Get learning goals for the user's focus area (Next Steps tab).
   */
  getLearningGoals(): Observable<LearningGoalsResponse> {
    return this.http.get<LearningGoalsResponse>(
      `${this.apiUrl}/evaluation/learning-goals`
    );
  }

  /**
   * Clear the evaluation state (e.g., when re-running).
   */
  clearEvaluation(): void {
    this.evaluationSignal.set(null);
    this.evaluationErrorSignal.set(null);
    this.progressStepSignal.set(null);
  }
}
