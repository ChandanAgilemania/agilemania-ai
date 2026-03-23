import { Component, Input, Output, EventEmitter, signal } from '@angular/core';
import { ReportViewResponse, LearningGoalsResponse } from '../../../../core/models/user.model';
import { ReportRendererComponent } from '../report-renderer/report-renderer.component';

@Component({
  selector: 'app-report-tabs',
  standalone: true,
  imports: [ReportRendererComponent],
  templateUrl: './report-tabs.component.html',
  styleUrls: ['./report-tabs.component.scss'],
})
export class ReportTabsComponent {
  @Input() cvOptReport: ReportViewResponse | null = null;
  @Input() linkedinOptReport: ReportViewResponse | null = null;
  @Input() userCredits = 0;
  @Input() isFreeUser = false;
  @Input() generatedCvText: string | null = null;
  @Input() isGeneratingCv = false;
  @Input() cvGenerationError: string | null = null;
  @Input() learningGoals: LearningGoalsResponse | null = null;
  @Output() download = new EventEmitter<string>();
  @Output() downloadDocx = new EventEmitter<string>();
  @Output() generatePremiumCv = new EventEmitter<void>();

  activeTab = signal<'cv' | 'linkedin'>('cv');

  setTab(tab: 'cv' | 'linkedin'): void {
    this.activeTab.set(tab);
  }

  onDownload(reportType: string): void {
    this.download.emit(reportType);
  }

  onDownloadDocx(reportType: string): void {
    this.downloadDocx.emit(reportType);
  }

  onGeneratePremiumCv(): void {
    this.generatePremiumCv.emit();
  }
}
