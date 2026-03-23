import { Component, computed, inject, OnDestroy, OnInit } from '@angular/core';
import { EvaluationService } from '../../../../core/services/evaluation.service';

interface ProgressStep {
  key: string;
  label: string;
}

@Component({
  selector: 'app-evaluation-loading',
  standalone: true,
  template: `
    <div class="eval-loading">
      <div class="eval-loading__spinner">
        <div class="eval-loading__spinner-ring"></div>
      </div>
      <h2 class="eval-loading__title">Analyzing Your Profile</h2>
      <p class="eval-loading__message">{{ currentMessage() }}</p>
      <div class="eval-loading__steps">
        @for (step of steps; track step.key; let i = $index) {
          <div class="eval-loading__step"
            [class.eval-loading__step--active]="i === activeIndex()"
            [class.eval-loading__step--done]="i < activeIndex()">
            <span class="eval-loading__step-icon">{{ i < activeIndex() ? '\u2713' : (i === activeIndex() ? '\u25CF' : '\u25CB') }}</span>
            <span class="eval-loading__step-text">{{ step.label }}</span>
          </div>
        }
      </div>
    </div>
  `,
  styles: [`
    .eval-loading {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 400px;
      padding: 2rem;
      text-align: center;
    }

    .eval-loading__spinner {
      width: 64px;
      height: 64px;
      margin-bottom: 1.5rem;
    }

    .eval-loading__spinner-ring {
      width: 100%;
      height: 100%;
      border: 4px solid #e2e8f0;
      border-top-color: #667eea;
      border-radius: 50%;
      animation: eval-spin 1s linear infinite;
    }

    @keyframes eval-spin {
      to { transform: rotate(360deg); }
    }

    .eval-loading__title {
      font-size: 1.5rem;
      font-weight: 700;
      color: #1a202c;
      margin-bottom: 0.5rem;
    }

    .eval-loading__message {
      color: #718096;
      margin-bottom: 2rem;
    }

    .eval-loading__steps {
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
      text-align: left;
    }

    .eval-loading__step {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      color: #a0aec0;
      font-size: 0.9rem;
      transition: color 0.3s ease;
    }

    .eval-loading__step--active {
      color: #667eea;
      font-weight: 600;
    }

    .eval-loading__step--done {
      color: #48bb78;
    }

    .eval-loading__step-icon {
      width: 20px;
      text-align: center;
    }
  `],
})
export class EvaluationLoadingComponent implements OnInit, OnDestroy {
  private evaluationService = inject(EvaluationService);

  /** Map of backend progress_step keys to display steps */
  steps: ProgressStep[] = [
    { key: 'starting', label: 'Starting evaluation...' },
    { key: 'cv_processing', label: 'Processing your CV and profile data' },
    { key: 'ai_evaluation', label: 'AI is analyzing your profile' },
    { key: 'generating_report', label: 'Generating your optimization report' },
    { key: 'saving_results', label: 'Finalizing your results' },
  ];

  /** Compute active step index from the service's progress signal */
  activeIndex = computed(() => {
    const step = this.evaluationService.progressStep();
    if (!step) return 0;
    if (step === 'completed') return this.steps.length; // all done
    const idx = this.steps.findIndex(s => s.key === step);
    return idx >= 0 ? idx : 0;
  });

  /** Compute message based on progress */
  currentMessage = computed(() => {
    const step = this.evaluationService.progressStep();
    if (step === 'completed') return 'Evaluation complete!';
    if (step === 'ai_evaluation' || step === 'generating_report') {
      return 'This may take a few minutes...';
    }
    return 'This may take a minute...';
  });

  // Fallback timer: if no real progress updates come in, advance a minimum step
  // so the UI doesn't appear frozen
  private fallbackTimeout: ReturnType<typeof setTimeout> | null = null;

  ngOnInit(): void {
    // Set a fallback: if after 10 seconds still on 'starting', advance to step 1
    this.fallbackTimeout = setTimeout(() => {
      if (this.activeIndex() === 0) {
        // No backend progress received yet — this is expected if queue is slow to start
        // The signal will update once polling kicks in
      }
    }, 10000);
  }

  ngOnDestroy(): void {
    if (this.fallbackTimeout) {
      clearTimeout(this.fallbackTimeout);
    }
  }
}
