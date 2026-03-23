import { Component, Input, Output, EventEmitter, signal, OnInit, OnChanges, SimpleChanges } from '@angular/core';
import { DecimalPipe, LowerCasePipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ReportViewResponse, GapTableEntry, LearningGoalsResponse } from '../../../../core/models/user.model';
import { CV_TABS, LINKEDIN_TABS, ReportTab, FREE_CV_TAB_KEY, FREE_LINKEDIN_TAB_KEY } from './report-renderer.map';

@Component({
  selector: 'app-report-renderer',
  standalone: true,
  imports: [DecimalPipe, LowerCasePipe, RouterLink],
  templateUrl: './report-renderer.component.html',
  styleUrls: ['./report-renderer.component.scss'],
})
export class ReportRendererComponent implements OnInit, OnChanges {
  @Input() report: ReportViewResponse | null = null;
  @Input() type: 'CV' | 'LINKEDIN' = 'CV';
  @Input() userCredits = 0;
  @Input() isFreeUser = false;
  @Output() download = new EventEmitter<string>();
  @Output() downloadDocx = new EventEmitter<string>();
  @Output() generatePremiumCv = new EventEmitter<void>();
  @Input() generatedCvText: string | null = null;
  @Input() isGeneratingCv = false;
  @Input() cvGenerationError: string | null = null;
  @Input() learningGoals: LearningGoalsResponse | null = null;

  activeSubTab = signal<string>('');
  expandedPanels = signal<Set<string>>(new Set());

  get tabs(): ReportTab[] {
    return this.type === 'CV' ? CV_TABS : LINKEDIN_TABS;
  }

  get content(): Record<string, unknown> {
    return (this.report?.content ?? {}) as Record<string, unknown>;
  }

  get reportType(): string {
    return this.type === 'CV' ? 'CV_OPT' : 'LINKEDIN_OPT';
  }

  get isVersionSupported(): boolean {
    const version = this.report?.version;
    return !version || version === 'v3' || version === 'RPT_V3' || version === 'v4' || version === 'RPT_V4';
  }

  // --- Score helpers ---

  get beforeScores(): { ats_alignment_0_100?: number; capability_alignment_0_100?: number; role_readiness_index_0_100?: number } {
    return (this.content['before_scores'] ?? {}) as Record<string, number>;
  }

  get afterScores(): { ats_alignment_0_100?: number; capability_alignment_0_100?: number; role_readiness_index_0_100?: number } {
    return (this.content['after_scores'] ?? {}) as Record<string, number>;
  }

  get hasBeforeAfter(): boolean {
    return this.beforeScores.ats_alignment_0_100 !== undefined && this.afterScores.ats_alignment_0_100 !== undefined;
  }

  get beforeScore(): number {
    return this.beforeScores.ats_alignment_0_100 ?? 0;
  }

  get afterScore(): number {
    return this.afterScores.ats_alignment_0_100 ?? 0;
  }

  get scoreDelta(): number {
    return this.afterScore - this.beforeScore;
  }

  // --- CV Content Getters ---

  get topAtsKeywords(): { keyword: string; priority: string; where_to_add: string }[] {
    return (this.content['top_ats_keywords'] ?? []) as { keyword: string; priority: string; where_to_add: string }[];
  }

  get gapTable(): GapTableEntry[] {
    // RPT_V4 uses 'dimension_rows', RPT_V3 uses 'gap_table'
    return (this.content['dimension_rows'] ?? this.content['gap_table'] ?? []) as GapTableEntry[];
  }

  get roadmap(): { short_term_0_2w?: string[]; near_term_2_12w?: string[]; long_term_3_12m?: string[] } {
    return (this.content['roadmap'] ?? {}) as Record<string, string[]>;
  }

  get cvPreviews(): { preview_a?: string; preview_b?: string } {
    return (this.content['cv_previews'] ?? {}) as Record<string, string>;
  }

  get cvVariants(): { variant: string; content_text: string }[] {
    return this.report?.cv_variants ?? [];
  }

  get roleReadinessReport(): { summary?: string; key_findings?: string[] } | null {
    return (this.content['role_readiness_report'] ?? null) as { summary?: string; key_findings?: string[] } | null;
  }

  get certifications(): { dimension: string; certification: string }[] {
    return this.gapTable
      .filter(g => {
        const cert = g.optional_certification || g.suggested_certifications;
        return cert && cert.trim().length > 0;
      })
      .map(g => ({ dimension: g.dimension_name, certification: (g.optional_certification || g.suggested_certifications) }));
  }

  // --- LinkedIn Content Getters ---

  get headlineOptions(): string[] {
    return (this.content['headline_options'] ?? []) as string[];
  }

  get aboutShort(): string {
    return (this.content['about_short'] ?? '') as string;
  }

  get aboutLong(): string {
    return (this.content['about_long'] ?? '') as string;
  }

  get experienceRewrites(): { role_title: string; company: string; rewrite_bullets: string[] }[] {
    return (this.content['experience_rewrites'] ?? []) as { role_title: string; company: string; rewrite_bullets: string[] }[];
  }

  get skillsOptimized(): { pinned_top_15?: string[]; grouped?: Record<string, string[]> } {
    return (this.content['skills_optimized'] ?? {}) as { pinned_top_15?: string[]; grouped?: Record<string, string[]> };
  }

  get keywordCoverage(): { keyword: string; present: boolean; where_to_add: string; exact_phrase: string }[] {
    return (this.content['keyword_coverage_table'] ?? []) as { keyword: string; present: boolean; where_to_add: string; exact_phrase: string }[];
  }

  get missingKeywords() {
    return this.keywordCoverage.filter(k => !k.present);
  }

  get presentKeywords() {
    return this.keywordCoverage.filter(k => k.present);
  }

  get visibilityPlan(): Record<string, unknown> {
    return (this.content['two_week_visibility_plan'] ?? {}) as Record<string, unknown>;
  }

  get profileChanges(): string[] {
    return (this.visibilityPlan['day_1_2_profile_changes'] ?? []) as string[];
  }

  get fivePosts(): { title: string; outline: string[] }[] {
    return (this.visibilityPlan['five_posts'] ?? []) as { title: string; outline: string[] }[];
  }

  get commentStrategy(): { who_to_comment_on: string; topics: string[] }[] {
    return (this.visibilityPlan['comment_strategy'] ?? []) as { who_to_comment_on: string; topics: string[] }[];
  }

  get followUp(): string[] {
    return (this.visibilityPlan['follow_up'] ?? []) as string[];
  }

  // --- LinkedIn Gaps Tab Getters (NEW) ---

  get linkedinVisibilityScores(): { before_0_100: number; after_0_100: number } | null {
    // RPT_V4 uses 'visibility_scores', RPT_V3 uses 'linkedin_visibility_scores'
    return (this.content['visibility_scores'] ?? this.content['linkedin_visibility_scores'] ?? null) as { before_0_100: number; after_0_100: number } | null;
  }

  get linkedinBeforeScore(): number {
    return this.linkedinVisibilityScores?.before_0_100 ?? 0;
  }

  get linkedinAfterScore(): number {
    return this.linkedinVisibilityScores?.after_0_100 ?? 0;
  }

  get linkedinScoreDelta(): number {
    return this.linkedinAfterScore - this.linkedinBeforeScore;
  }

  get hasLinkedinScores(): boolean {
    return this.linkedinVisibilityScores !== null;
  }

  get gapNarrative(): string {
    return (this.content['gap_narrative'] ?? '') as string;
  }

  get skillsMissingOnLinkedin(): { skill: string; found_in_cv: string; add_to_section: string }[] {
    return (this.content['skills_missing_on_linkedin'] ?? []) as { skill: string; found_in_cv: string; add_to_section: string }[];
  }

  get experienceGaps(): { achievement: string; role_context: string; action_recommendation: string }[] {
    return (this.content['experience_gaps'] ?? []) as { achievement: string; role_context: string; action_recommendation: string }[];
  }

  get recruiterKeywords(): { keyword: string; importance: string; where_to_place: string }[] {
    return (this.content['recruiter_keywords'] ?? []) as { keyword: string; importance: string; where_to_place: string }[];
  }

  // --- LinkedIn Gating Getters ---

  get linkedinDataStatus(): string {
    return (this.content['linkedin_data_status'] ?? 'UNAVAILABLE') as string;
  }

  get needsLinkedinDataBanner(): boolean {
    const explicitFlag = this.content['needs_linkedin_data_banner'];
    if (explicitFlag !== undefined) return !!explicitFlag;
    return this.linkedinDataStatus !== 'OK';
  }

  get isLinkedinDataOk(): boolean {
    return this.linkedinDataStatus === 'OK';
  }

  getSectionBadgeClass(section: string): string {
    const s = section?.toLowerCase() ?? '';
    if (s.includes('skill')) return 'section-badge--skills';
    if (s.includes('about')) return 'section-badge--about';
    if (s.includes('headline')) return 'section-badge--headline';
    if (s.includes('experience')) return 'section-badge--experience';
    return 'section-badge--default';
  }

  getImportanceClass(importance: string): string {
    return importance?.toLowerCase() === 'high' ? 'importance-badge--high' : 'importance-badge--medium';
  }

  // --- Tab locking for free users ---

  isTabLocked(tabKey: string): boolean {
    if (!this.isFreeUser) return false;
    const freeKey = this.type === 'CV' ? FREE_CV_TAB_KEY : FREE_LINKEDIN_TAB_KEY;
    return tabKey !== freeKey;
  }

  // --- Utility methods ---

  ngOnInit(): void {
    if (!this.activeSubTab()) {
      this.activeSubTab.set(this.tabs[0]?.key ?? '');
    }
  }

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['type'] && !changes['type'].firstChange) {
      this.activeSubTab.set(this.tabs[0]?.key ?? '');
    }
  }

  setSubTab(key: string): void {
    this.activeSubTab.set(key);
  }

  onDownload(): void {
    this.download.emit(this.reportType);
  }

  onDownloadDocx(): void {
    this.downloadDocx.emit(this.reportType);
  }

  getScoreClass(score: number): string {
    if (score >= 75) return 'score--high';
    if (score >= 50) return 'score--medium';
    return 'score--low';
  }

  getEvidenceClass(level: string): string {
    const l = level?.toLowerCase() ?? '';
    if (l === 'strong' || l === 'l3' || l === 'l4') return 'evidence--strong';
    if (l === 'moderate' || l === 'l2') return 'evidence--moderate';
    return 'evidence--weak';
  }

  evidenceLabel(level: string): string {
    const map: Record<string, string> = {
      'L0': 'Missing',
      'L1': 'Keyword-only',
      'L2': 'Responsibilities shown',
      'L3': 'Impact shown',
      'L4': 'Ownership & trade-offs',
    };
    return map[level] ?? level;
  }

  isPresent(level: string): boolean {
    const l = level?.toLowerCase() ?? '';
    return l === 'strong' || l === 'moderate' || l === 'l2' || l === 'l3' || l === 'l4';
  }

  /** Friendly display names for LinkedIn skill group keys. */
  private readonly SKILL_GROUP_LABELS: Record<string, string> = {
    'Tools_Tech': 'Tools & Technology',
    'Delivery_Product_Project': 'Delivery, Product & Project',
    'Data_Analytics': 'Data & Analytics',
    'Leadership_Collaboration': 'Leadership & Collaboration',
    'Strategy_Business': 'Strategy & Business',
    'Design_UX': 'Design & UX',
    'Marketing_Growth': 'Marketing & Growth',
    'Quality_Testing': 'Quality & Testing',
    'Security_Compliance': 'Security & Compliance',
    'Cloud_Infrastructure': 'Cloud & Infrastructure',
  };

  getGroupLabel(key: string): string {
    return this.SKILL_GROUP_LABELS[key] ?? key.replace(/_/g, ' ');
  }

  getGroupKeys(): string[] {
    return Object.keys(this.skillsOptimized?.grouped ?? {});
  }

  getGroupSkills(key: string): string[] {
    return this.skillsOptimized?.grouped?.[key] ?? [];
  }

  togglePanel(id: string): void {
    const current = new Set(this.expandedPanels());
    if (current.has(id)) {
      current.delete(id);
    } else {
      current.add(id);
    }
    this.expandedPanels.set(current);
  }

  isPanelExpanded(id: string): boolean {
    return this.expandedPanels().has(id);
  }

  get canDownload(): boolean {
    return this.userCredits > 0;
  }
}
