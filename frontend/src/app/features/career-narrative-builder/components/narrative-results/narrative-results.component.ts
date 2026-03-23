import { Component, Input, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { NarrativeContent } from '../../../../core/models/user.model';

type InterviewTab = 'tell_me' | 'why_hire' | 'strength';

@Component({
  selector: 'app-narrative-results',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './narrative-results.component.html',
  styleUrls: ['./narrative-results.component.scss'],
})
export class NarrativeResultsComponent {
  @Input({ required: true }) narrative!: NarrativeContent;

  activeInterviewTab = signal<InterviewTab>('tell_me');
  copySuccess = signal<string | null>(null);

  get levelBadgeClass(): string {
    const level = this.narrative.market_position.level?.toLowerCase() ?? '';
    if (level.includes('strategic')) return 'cnb-hero__badge--strategic';
    if (level.includes('emerging')) return 'cnb-hero__badge--emerging';
    return 'cnb-hero__badge--execution';
  }

  setInterviewTab(tab: InterviewTab): void {
    this.activeInterviewTab.set(tab);
  }

  getInterviewText(): string {
    const tab = this.activeInterviewTab();
    const answers = this.narrative.interview_answers;
    switch (tab) {
      case 'tell_me': return answers.tell_me_about_yourself ?? '';
      case 'why_hire': return answers.why_should_we_hire_you ?? '';
      case 'strength': return answers.top_strength ?? '';
    }
  }

  copyToClipboard(text: string, label: string): void {
    navigator.clipboard.writeText(text).then(() => {
      this.copySuccess.set(label);
      setTimeout(() => this.copySuccess.set(null), 2000);
    });
  }
}
