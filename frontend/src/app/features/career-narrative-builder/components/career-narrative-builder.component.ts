import { Component, inject, signal, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { Subscription, last, switchMap } from 'rxjs';
import { CareerNarrativeService } from '../../../core/services/career-narrative.service';
import { AuthService } from '../../../core/services/auth.service';
import { NarrativeContent } from '../../../core/models/user.model';
import { NarrativeResultsComponent } from './narrative-results/narrative-results.component';

type NarrativeState = 'loading' | 'generating' | 'polling' | 'results' | 'error';

@Component({
  selector: 'app-career-narrative-builder',
  standalone: true,
  imports: [CommonModule, RouterLink, NarrativeResultsComponent],
  templateUrl: './career-narrative-builder.component.html',
  styleUrls: ['./career-narrative-builder.component.scss'],
})
export class CareerNarrativeBuilderComponent implements OnInit, OnDestroy {
  private narrativeService = inject(CareerNarrativeService);
  private authService = inject(AuthService);
  private subscriptions = new Subscription();

  state = signal<NarrativeState>('loading');
  narrativeContent = signal<NarrativeContent | null>(null);
  errorMessage = signal<string | null>(null);
  pollingMessage = signal('Building your career narrative...');

  private pollingInterval: ReturnType<typeof setInterval> | null = null;
  private pollingMessages = [
    'Building your career narrative...',
    'Analyzing your market position...',
    'Crafting your career story...',
    'Identifying your strengths...',
    'Preparing interview answers...',
    'Generating your personal brand themes...',
  ];

  ngOnInit(): void {
    this.checkExistingOrGenerate();
  }

  ngOnDestroy(): void {
    this.subscriptions.unsubscribe();
    if (this.pollingInterval) {
      clearInterval(this.pollingInterval);
    }
  }

  private checkExistingOrGenerate(): void {
    this.state.set('loading');

    const sub = this.narrativeService.getNarrativeStatus().subscribe({
      next: (status) => {
        if (status.has_narrative && status.status === 'completed' && status.narrative_build_id) {
          // Already generated — load it
          this.loadNarrative(status.narrative_build_id);
        } else if (status.has_narrative && (status.status === 'pending' || status.status === 'running')) {
          // Already in progress — poll
          this.state.set('polling');
          this.startPollingMessages();
          this.pollUntilDone();
        } else {
          // No narrative exists — trigger generation
          this.triggerGeneration();
        }
      },
      error: () => {
        // Can't check status — try generating
        this.triggerGeneration();
      },
    });
    this.subscriptions.add(sub);
  }

  private triggerGeneration(): void {
    this.state.set('generating');

    const sub = this.narrativeService.generateNarrative().subscribe({
      next: (response) => {
        this.authService.loadCurrentUser().subscribe();

        if (response.already_exists && response.narrative_build_id) {
          this.loadNarrative(response.narrative_build_id);
        } else {
          this.state.set('polling');
          this.startPollingMessages();
          this.pollUntilDone();
        }
      },
      error: (err) => {
        if (err.status === 403) {
          this.errorMessage.set(
            `Insufficient credits. You have ${err.error?.credits_available ?? 0} credits but need 1.`
          );
        } else if (err.status === 409) {
          // Already in progress — poll
          this.state.set('polling');
          this.startPollingMessages();
          this.pollUntilDone();
          return;
        } else if (err.status === 422) {
          this.errorMessage.set(err.error?.message || 'Please complete an evaluation first.');
        } else {
          this.errorMessage.set(err.error?.message || 'Failed to start narrative generation.');
        }
        this.state.set('error');
      },
    });
    this.subscriptions.add(sub);
  }

  private pollUntilDone(): void {
    const sub = this.narrativeService.pollUntilComplete().pipe(
      last(),
      switchMap((status) => {
        if (status.status === 'completed' && status.narrative_build_id) {
          return this.narrativeService.viewNarrative(status.narrative_build_id);
        }
        throw new Error(status.error_message || 'Narrative generation failed.');
      })
    ).subscribe({
      next: (result) => {
        this.clearPollingMessages();
        if (result.narrative_json) {
          this.narrativeContent.set(result.narrative_json);
          this.state.set('results');
        } else {
          this.errorMessage.set('Narrative generation completed but no content was returned.');
          this.state.set('error');
        }
      },
      error: (err) => {
        this.clearPollingMessages();
        this.errorMessage.set(err.message || 'Narrative generation failed.');
        this.state.set('error');
      },
    });
    this.subscriptions.add(sub);
  }

  private loadNarrative(id: number): void {
    this.state.set('loading');

    const sub = this.narrativeService.viewNarrative(id).subscribe({
      next: (result) => {
        if (result.narrative_json) {
          this.narrativeContent.set(result.narrative_json);
          this.state.set('results');
        } else {
          this.errorMessage.set('No narrative content found.');
          this.state.set('error');
        }
      },
      error: () => {
        this.errorMessage.set('Failed to load your career narrative.');
        this.state.set('error');
      },
    });
    this.subscriptions.add(sub);
  }

  private startPollingMessages(): void {
    let index = 0;
    this.pollingInterval = setInterval(() => {
      index = (index + 1) % this.pollingMessages.length;
      this.pollingMessage.set(this.pollingMessages[index]);
    }, 4000);
  }

  private clearPollingMessages(): void {
    if (this.pollingInterval) {
      clearInterval(this.pollingInterval);
      this.pollingInterval = null;
    }
  }

  retry(): void {
    this.errorMessage.set(null);
    this.clearPollingMessages();
    this.checkExistingOrGenerate();
  }
}
