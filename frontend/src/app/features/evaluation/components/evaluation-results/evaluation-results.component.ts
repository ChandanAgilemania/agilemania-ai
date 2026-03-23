import { Component, inject, signal, OnInit } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { Router } from '@angular/router';
import { EvaluationService } from '../../../../core/services/evaluation.service';
import { AuthService } from '../../../../core/services/auth.service';
import { EvaluationLoadingComponent } from '../evaluation-loading/evaluation-loading.component';
import { InsufficientCreditsModalComponent } from '../../../../shared/components/insufficient-credits-modal/insufficient-credits-modal.component';
import { EvaluationResponse, DimensionScore } from '../../../../core/models/user.model';

@Component({
  selector: 'app-evaluation-results',
  standalone: true,
  imports: [DecimalPipe, EvaluationLoadingComponent, InsufficientCreditsModalComponent],
  templateUrl: './evaluation-results.component.html',
  styleUrls: ['./evaluation-results.component.scss'],
})
export class EvaluationResultsComponent implements OnInit {
  private evaluationService = inject(EvaluationService);
  private authService = inject(AuthService);
  private router = inject(Router);

  // State signals
  isLoading = signal(true);
  error = signal<string | null>(null);
  showCreditsModal = signal(false);
  downloadingType = signal<string | null>(null);

  // Data from service
  get evaluation() { return this.evaluationService.evaluation; }
  get isEvaluating() { return this.evaluationService.isEvaluating; }
  get scores() { return this.evaluationService.scores; }
  get reportPreview() { return this.evaluationService.reportPreview; }

  get user() { return this.authService.currentUser; }
  get userCredits() { return this.authService.userCredits; }

  ngOnInit(): void {
    // If we already have evaluation data (from a previous load), show it
    if (this.evaluation()) {
      this.isLoading.set(false);
      return;
    }

    // Otherwise, start the evaluation
    this.runEvaluation();
  }

  runEvaluation(): void {
    this.isLoading.set(true);
    this.error.set(null);

    this.evaluationService.startEvaluation().subscribe({
      next: (response) => {
        // Cache hit: full evaluation returned synchronously
        if ('evaluation' in response && response.evaluation) {
          this.isLoading.set(false);
        }
        // Async: will need to poll — handled by analyze component
      },
      error: (err) => {
        this.isLoading.set(false);
        this.error.set(err.error?.message || 'Evaluation failed. Please try again.');
      },
    });
  }

  downloadReport(reportType: string): void {
    const credits = this.userCredits();
    if (credits < 1) {
      this.showCreditsModal.set(true);
      return;
    }

    const evaluationId = this.evaluation()?.evaluation?.id;
    if (!evaluationId) return;

    this.downloadingType.set(reportType);

    this.evaluationService.downloadReportPdf(evaluationId, reportType).subscribe({
      next: (blob) => {
        this.downloadingType.set(null);
        this.authService.loadCurrentUser().subscribe();
        this.handlePdfDownload(reportType, blob);
      },
      error: (err) => {
        this.downloadingType.set(null);
        if (err.status === 403) {
          this.showCreditsModal.set(true);
        } else {
          this.error.set('Download failed. Please try again.');
        }
      },
    });
  }

  closeCreditsModal(): void {
    this.showCreditsModal.set(false);
  }

  handleUpgrade(): void {
    this.showCreditsModal.set(false);
    // Navigate to upgrade page or show upgrade options
    this.router.navigate(['/dashboard']);
  }

  getScoreClass(score: number): string {
    if (score >= 75) return 'score--high';
    if (score >= 50) return 'score--medium';
    return 'score--low';
  }

  getStrengths(): unknown[] {
    return this.reportPreview()?.skill_gap_summary?.strengths || [];
  }

  getGaps(): unknown[] {
    return this.reportPreview()?.skill_gap_summary?.critical_gaps || [];
  }

  getSummaryBullets(): string[] {
    return this.reportPreview()?.skill_gap_summary?.executive_summary_bullets || [];
  }

  getCvPreviewA(): string {
    return this.reportPreview()?.cv_previews?.preview_a || '';
  }

  getCvPreviewB(): string {
    return this.reportPreview()?.cv_previews?.preview_b || '';
  }

  getDimensionScores(): DimensionScore[] {
    return this.evaluation()?.evaluation?.dimension_scores || [];
  }

  private handlePdfDownload(reportType: string, blob: Blob): void {
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `${reportType.toLowerCase()}_report.pdf`;
    a.click();
    window.URL.revokeObjectURL(url);
  }
}
