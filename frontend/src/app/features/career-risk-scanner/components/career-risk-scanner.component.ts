import { Component, inject, signal, computed, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { Subscription, EMPTY } from 'rxjs';
import { switchMap, last } from 'rxjs/operators';
import { CareerRiskScannerService } from '../../../core/services/career-risk-scanner.service';
import {
  CrsSection,
  CrsScanResult,
} from '../../../core/models/user.model';
import { CrsResultsComponent } from './crs-results/crs-results.component';

type WizardState = 'loading' | 'wizard' | 'submitting' | 'polling' | 'results' | 'error';

@Component({
  selector: 'app-career-risk-scanner',
  standalone: true,
  imports: [CommonModule, RouterLink, CrsResultsComponent],
  templateUrl: './career-risk-scanner.component.html',
  styleUrls: ['./career-risk-scanner.component.scss'],
})
export class CareerRiskScannerComponent implements OnInit, OnDestroy {
  private crsService = inject(CareerRiskScannerService);
  private subscriptions = new Subscription();

  // State
  state = signal<WizardState>('loading');
  sections = signal<CrsSection[]>([]);
  currentSectionIndex = signal(0);
  answers = signal<Record<number, number>>({});
  scanResult = signal<CrsScanResult | null>(null);
  errorMessage = signal<string | null>(null);
  pollingMessage = signal('Computing your risk scores...');

  // Computed
  totalSections = computed(() => this.sections().length);
  currentSection = computed(() => this.sections()[this.currentSectionIndex()] ?? null);
  isFirstSection = computed(() => this.currentSectionIndex() === 0);
  isLastSection = computed(() => this.currentSectionIndex() === this.totalSections() - 1);
  progressPercent = computed(() => {
    const total = this.totalSections();
    if (total === 0) return 0;
    return Math.round(((this.currentSectionIndex() + 1) / total) * 100);
  });

  currentSectionValid = computed(() => {
    const section = this.currentSection();
    if (!section) return false;
    const ans = this.answers();
    return section.questions.every(q => q.is_optional || ans[q.question_number] !== undefined);
  });

  ngOnInit(): void {
    this.loadQuestions();
  }

  ngOnDestroy(): void {
    this.subscriptions.unsubscribe();
  }

  private loadQuestions(): void {
    this.state.set('loading');
    const sub = this.crsService.getQuestions().subscribe({
      next: (response) => {
        this.sections.set(response.sections);
        this.state.set('wizard');
      },
      error: (err) => {
        this.errorMessage.set(err.error?.message || 'Failed to load questions.');
        this.state.set('error');
      },
    });
    this.subscriptions.add(sub);
  }

  selectOption(questionNumber: number, optionIndex: number): void {
    this.answers.update(current => ({
      ...current,
      [questionNumber]: optionIndex,
    }));
  }

  isSelected(questionNumber: number, optionIndex: number): boolean {
    return this.answers()[questionNumber] === optionIndex;
  }

  nextSection(): void {
    if (!this.isLastSection()) {
      this.currentSectionIndex.update(i => i + 1);
    }
  }

  prevSection(): void {
    if (!this.isFirstSection()) {
      this.currentSectionIndex.update(i => i - 1);
    }
  }

  submitScan(): void {
    this.state.set('submitting');

    const sub = this.crsService.submitScan(this.answers()).pipe(
      switchMap(() => {
        this.state.set('polling');
        this.startPollingMessages();
        // pollUntilComplete emits intermediates then final status (inclusive takeWhile)
        // Use last() to only process the final emission (completed or failed)
        return this.crsService.pollUntilComplete().pipe(last());
      }),
      switchMap((status) => {
        if (status.status === 'completed' && status.scan_id) {
          return this.crsService.getScanResult(status.scan_id);
        }
        if (status.status === 'failed') {
          throw new Error(status.error_message || 'Scan failed. Please try again.');
        }
        throw new Error('Unexpected scan status: ' + status.status);
      })
    ).subscribe({
      next: (result) => {
        this.scanResult.set(result);
        this.state.set('results');
      },
      error: (err) => {
        this.errorMessage.set(err.message || err.error?.message || 'Something went wrong.');
        this.state.set('error');
      },
    });
    this.subscriptions.add(sub);
  }

  private pollingInterval: ReturnType<typeof setInterval> | null = null;
  private pollingMessages = [
    'Computing your risk scores...',
    'Analyzing career dimensions...',
    'Identifying risk drivers...',
    'Evaluating protective strengths...',
    'Generating your personalized report...',
  ];

  private startPollingMessages(): void {
    let index = 0;
    this.pollingInterval = setInterval(() => {
      index = (index + 1) % this.pollingMessages.length;
      this.pollingMessage.set(this.pollingMessages[index]);
    }, 4000);
  }

  retry(): void {
    this.errorMessage.set(null);
    if (this.pollingInterval) {
      clearInterval(this.pollingInterval);
      this.pollingInterval = null;
    }
    this.loadQuestions();
  }
}
