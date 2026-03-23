import { Component, inject, signal, OnInit, OnDestroy } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { forkJoin, Subscription, last } from 'rxjs';
import { switchMap } from 'rxjs/operators';
import { EvaluationService } from '../../../core/services/evaluation.service';
import { AuthService } from '../../../core/services/auth.service';
import { EvaluationLoadingComponent } from '../../evaluation/components/evaluation-loading/evaluation-loading.component';
import { ReportTabsComponent } from './report-tabs/report-tabs.component';
import {
  EvaluationResponse,
  EvaluationStartedResponse,
  ReportViewResponse,
  LearningGoalsResponse,
} from '../../../core/models/user.model';

type AnalyzeState = 'checking' | 'evaluating' | 'loading-reports' | 'results' | 'error';

@Component({
  selector: 'app-analyze',
  standalone: true,
  imports: [EvaluationLoadingComponent, ReportTabsComponent],
  templateUrl: './analyze.component.html',
  styleUrls: ['./analyze.component.scss'],
})
export class AnalyzeComponent implements OnInit, OnDestroy {
  private evaluationService = inject(EvaluationService);
  private authService = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private pollSub?: Subscription;
  private forceReanalysis = false;

  state = signal<AnalyzeState>('checking');
  error = signal<string | null>(null);

  evaluationData = signal<EvaluationResponse | null>(null);
  evaluationId = signal<number | null>(null);
  cvOptReport = signal<ReportViewResponse | null>(null);
  linkedinOptReport = signal<ReportViewResponse | null>(null);

  // Learning goals (Next Steps tab)
  learningGoals = signal<LearningGoalsResponse | null>(null);

  // Premium CV generation state
  generatedCvText = signal<string | null>(null);
  isGeneratingCv = signal<boolean>(false);
  cvGenerationError = signal<string | null>(null);

  get userCredits() { return this.authService.userCredits; }
  get isFreeUser() { return this.authService.isFree; }

  ngOnInit(): void {
    this.forceReanalysis = this.route.snapshot.queryParamMap.get('force') === 'true';
    this.checkStatusAndProceed();
  }

  ngOnDestroy(): void {
    this.pollSub?.unsubscribe();
  }

  private checkStatusAndProceed(): void {
    this.state.set('checking');

    // Force re-analysis: skip all cache/existing checks
    if (this.forceReanalysis) {
      this.runEvaluation(true);
      return;
    }

    // If we already have evaluation data in service, use it
    const existing = this.evaluationService.evaluation();
    if (existing) {
      this.evaluationData.set(existing);
      this.evaluationId.set(existing.evaluation.id);
      this.loadReports(existing.evaluation.id);
      return;
    }

    // Check evaluation status
    this.evaluationService.getEvaluationStatus().subscribe({
      next: (status) => {
        if (status.has_evaluation && status.evaluation_id) {
          if (status.status === 'pending' || status.status === 'running') {
            // Evaluation is in progress — start polling
            this.evaluationId.set(status.evaluation_id);
            this.state.set('evaluating');
            this.startPolling(status.evaluation_id);
          } else if (status.status === 'completed') {
            // Already evaluated — load reports directly
            this.evaluationId.set(status.evaluation_id);
            this.loadReports(status.evaluation_id);
          } else if (status.status === 'failed') {
            // Previous evaluation failed — run a new one
            this.runEvaluation();
          } else {
            // Completed (legacy: no status field) — load reports
            this.evaluationId.set(status.evaluation_id);
            this.loadReports(status.evaluation_id);
          }
        } else {
          // No evaluation yet — run it
          this.runEvaluation();
        }
      },
      error: () => {
        // Can't get status — run evaluation
        this.runEvaluation();
      },
    });
  }

  runEvaluation(force: boolean = false): void {
    this.state.set('evaluating');
    this.error.set(null);
    this.evaluationService.clearEvaluation();

    this.evaluationService.startEvaluation(force).subscribe({
      next: (response) => {
        // Refresh user data to reflect credit deduction
        this.authService.loadCurrentUser().subscribe();

        // Cache hit: full evaluation returned synchronously (200)
        if ('evaluation' in response && response.evaluation) {
          const evalResponse = response as EvaluationResponse;
          this.evaluationData.set(evalResponse);
          this.evaluationId.set(evalResponse.evaluation.id);
          this.loadReports(evalResponse.evaluation.id);
        } else {
          // Async: evaluation started (202) — start polling
          const startedResponse = response as EvaluationStartedResponse;
          this.evaluationId.set(startedResponse.evaluation_id);
          this.startPolling(startedResponse.evaluation_id);
        }
      },
      error: (err) => {
        // 409: evaluation already in progress — start polling
        if (err.status === 409 && err.error?.evaluation_id) {
          this.evaluationId.set(err.error.evaluation_id);
          this.startPolling(err.error.evaluation_id);
          return;
        }
        // 403: insufficient credits
        if (err.status === 403 && err.error?.credits_available !== undefined) {
          this.state.set('error');
          this.error.set(
            `Insufficient credits. You have ${err.error.credits_available} credits but need 1 to run an evaluation. Please upgrade your plan.`
          );
          return;
        }
        this.state.set('error');
        this.error.set(err.error?.message || 'Evaluation failed. Please try again.');
      },
    });
  }

  /**
   * Poll for evaluation status until completed or failed,
   * then fetch full results.
   */
  private startPolling(evaluationId: number): void {
    this.pollSub?.unsubscribe();
    this.pollSub = this.evaluationService.pollUntilComplete().subscribe({
      next: (status) => {
        if (status.status === 'completed') {
          // Fetch full results
          this.evaluationService.getEvaluationResults(evaluationId).subscribe({
            next: (evalResponse) => {
              this.evaluationData.set(evalResponse);
              this.loadReports(evaluationId);
            },
            error: () => {
              this.state.set('error');
              this.error.set('Failed to load evaluation results. Please try again.');
            },
          });
        } else if (status.status === 'failed') {
          this.state.set('error');
          this.error.set(status.error_message || 'Evaluation failed. Please try again.');
        }
      },
      error: (err) => {
        this.state.set('error');
        this.error.set('Lost connection while evaluating. Please try again.');
      },
    });
  }

  private loadReports(evaluationId: number): void {
    this.state.set('loading-reports');

    forkJoin({
      cvOpt: this.evaluationService.viewReport(evaluationId, 'CV_OPT'),
      linkedinOpt: this.evaluationService.viewReport(evaluationId, 'LINKEDIN_OPT'),
    }).subscribe({
      next: ({ cvOpt, linkedinOpt }) => {
        this.cvOptReport.set(cvOpt);
        this.linkedinOptReport.set(linkedinOpt);
        this.state.set('results');

        // Load learning goals for Next Steps tab
        this.evaluationService.getLearningGoals().subscribe({
          next: (goals) => this.learningGoals.set(goals),
        });

        // Check if a premium CV already exists for this evaluation
        this.loadExistingGeneratedCv(evaluationId);
      },
      error: () => {
        this.state.set('error');
        this.error.set('Failed to load reports. Please try again.');
      },
    });
  }

  /**
   * Check if a premium CV was already generated and load it.
   */
  private loadExistingGeneratedCv(evaluationId: number): void {
    this.evaluationService.getGeneratedCvStatus(evaluationId).subscribe({
      next: (status) => {
        if (status.has_generated_cv && status.status === 'completed') {
          this.evaluationService.viewGeneratedCv(evaluationId).subscribe({
            next: (result) => this.generatedCvText.set(result.final_cv_text),
          });
        } else if (status.has_generated_cv && (status.status === 'pending' || status.status === 'running')) {
          // Generation already in progress — start polling
          this.isGeneratingCv.set(true);
          this.pollCvGeneration(evaluationId);
        }
      },
    });
  }

  /**
   * Trigger premium CV generation.
   */
  onGeneratePremiumCv(): void {
    const evalId = this.evaluationId();
    if (!evalId) return;

    this.isGeneratingCv.set(true);
    this.cvGenerationError.set(null);

    this.evaluationService.generatePremiumCv(evalId).subscribe({
      next: (response) => {
        // Refresh credits
        this.authService.loadCurrentUser().subscribe();

        if (response.already_exists) {
          // Already generated — just load it
          this.evaluationService.viewGeneratedCv(evalId).subscribe({
            next: (result) => {
              this.generatedCvText.set(result.final_cv_text);
              this.isGeneratingCv.set(false);
            },
            error: () => {
              this.isGeneratingCv.set(false);
              this.cvGenerationError.set('Failed to load generated CV.');
            },
          });
        } else {
          // Started — poll until complete
          this.pollCvGeneration(evalId);
        }
      },
      error: (err) => {
        this.isGeneratingCv.set(false);
        if (err.status === 403 && err.error?.credits_available !== undefined) {
          this.cvGenerationError.set(
            `Insufficient credits. You have ${err.error.credits_available} credits but need 1.`
          );
        } else if (err.status === 409) {
          // Already in progress — start polling
          this.pollCvGeneration(evalId);
        } else {
          this.cvGenerationError.set(err.error?.message || 'Failed to start CV generation.');
        }
      },
    });
  }

  /**
   * Poll CV generation status until done, then load the result.
   */
  private pollCvGeneration(evaluationId: number): void {
    this.evaluationService.pollGeneratedCvUntilComplete(evaluationId).pipe(
      last(),
      switchMap((status) => {
        if (status.status === 'completed') {
          return this.evaluationService.viewGeneratedCv(evaluationId);
        }
        throw new Error(status.error_message || 'CV generation failed.');
      })
    ).subscribe({
      next: (result) => {
        this.generatedCvText.set(result.final_cv_text);
        this.isGeneratingCv.set(false);
      },
      error: (err) => {
        this.isGeneratingCv.set(false);
        this.cvGenerationError.set(err.message || 'CV generation failed.');
      },
    });
  }

  downloadReport(reportType: string): void {
    const evaluationId = this.evaluationId();
    if (!evaluationId) return;

    this.evaluationService.downloadReportPdf(evaluationId, reportType).subscribe({
      next: (blob) => {
        this.authService.loadCurrentUser().subscribe();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${reportType.toLowerCase()}_report.pdf`;
        a.click();
        window.URL.revokeObjectURL(url);
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Download failed. Please try again.');
      },
    });
  }

  downloadReportDocx(reportType: string): void {
    const evaluationId = this.evaluationId();
    if (!evaluationId) return;

    this.evaluationService.downloadReportDocx(evaluationId, reportType).subscribe({
      next: (blob) => {
        this.authService.loadCurrentUser().subscribe();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${reportType.toLowerCase()}_optimized_cv.docx`;
        a.click();
        window.URL.revokeObjectURL(url);
      },
      error: (err) => {
        this.error.set(err.error?.message || 'DOCX download failed. Please try again.');
      },
    });
  }

  goToProfile(): void {
    this.router.navigate(['/profile']);
  }
}
