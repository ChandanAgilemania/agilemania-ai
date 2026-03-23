import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { signal } from '@angular/core';
import { EvaluationResultsComponent } from './evaluation-results.component';
import { EvaluationService } from '../../../../core/services/evaluation.service';
import { AuthService } from '../../../../core/services/auth.service';
import { EvaluationResponse } from '../../../../core/models/user.model';
import { of, throwError } from 'rxjs';

describe('EvaluationResultsComponent', () => {
  let component: EvaluationResultsComponent;
  let fixture: ComponentFixture<EvaluationResultsComponent>;
  let mockEvaluationService: any;
  let mockAuthService: any;

  const mockEvalResponse: EvaluationResponse = {
    message: 'Evaluation completed.',
    from_cache: false,
    evaluation: {
      id: 1,
      user_id: 1,
      focus_area_id: 5,
      target_role: 'Senior PM',
      target_country: 'India',
      scores: {
        rri: 65.5,
        rri_adjusted: 65.5,
        ats_score: 70.0,
        evidence_score: 0,
        framework_score: 0,
        ai_index: 45.0,
        market_fit: 60.0,
      },
      detected_level: 'L3',
      target_level: 'L3',
      confidence: 'MEDIUM',
      candidate_fact_pack: null,
      risk_flags: null,
      dimension_scores: [
        {
          id: 1,
          dimension_id: 1,
          dimension_code: 'PRO-D01',
          dimension_name: 'Title + Summary',
          ats_match_cv: 1,
          ats_match_li: 0,
          evidence_cv: 3,
          evidence_li: 0,
          fw_listed: 1,
          fw_applied: 1,
          value_signal: 'HIGH',
          jd_weight: 5,
          required_level: 'L3',
          must_have: true,
          final_dimension_score: 4.0,
          gap_type: null,
          rec_short: null,
          rec_near: null,
          rec_long: null,
        },
      ],
      reports_count: 3,
      created_at: '2026-02-23T10:00:00.000Z',
      updated_at: '2026-02-23T10:00:00.000Z',
    },
    report_preview: {
      available: true,
      skill_gap_summary: {
        title: 'Career Gap Analysis',
        executive_summary_bullets: ['Strong background in PM'],
        scores: { rri: 65.5 },
        strengths: [{ dimension_code: 'PRO-D01', why: 'Strong title' }],
        critical_gaps: [{ dimension_code: 'PRO-D10', why: 'Missing AI skills' }],
      },
      cv_previews: { preview_a: 'Conservative...', preview_b: 'Strong...' },
      linkedin_gap_summary: null,
    },
  };

  beforeEach(async () => {
    const evaluationSignal = signal<EvaluationResponse | null>(null);

    mockEvaluationService = {
      evaluation: evaluationSignal.asReadonly(),
      isEvaluating: signal(false).asReadonly(),
      isDownloading: signal(false).asReadonly(),
      evaluationError: signal<string | null>(null).asReadonly(),
      scores: signal(null).asReadonly(),
      reportPreview: signal(null).asReadonly(),
      hasEvaluation: signal(false).asReadonly(),
      startEvaluation: jest.fn().mockReturnValue(of(mockEvalResponse)),
      downloadReport: jest.fn().mockReturnValue(of({ message: 'OK', credits_remaining: 4, report: {} })),
      downloadReportPdf: jest.fn().mockReturnValue(of(new Blob(['test'], { type: 'application/pdf' }))),
      clearEvaluation: jest.fn(),
    };

    mockAuthService = {
      currentUser: signal({ id: 1, name: 'Test', credits: 5 }).asReadonly(),
      userCredits: signal(5).asReadonly(),
      loadCurrentUser: jest.fn().mockReturnValue(of({})),
    };

    await TestBed.configureTestingModule({
      imports: [EvaluationResultsComponent],
      providers: [
        provideRouter([]),
        { provide: EvaluationService, useValue: mockEvaluationService },
        { provide: AuthService, useValue: mockAuthService },
      ],
    }).compileComponents();

    fixture = TestBed.createComponent(EvaluationResultsComponent);
    component = fixture.componentInstance;
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should call runEvaluation on init when no existing evaluation', () => {
    fixture.detectChanges();
    expect(mockEvaluationService.startEvaluation).toHaveBeenCalled();
  });

  it('should not call runEvaluation when evaluation already exists', () => {
    // Override the evaluation signal to return data
    (mockEvaluationService.evaluation as any) = signal(mockEvalResponse).asReadonly();
    fixture.detectChanges();
    expect(mockEvaluationService.startEvaluation).not.toHaveBeenCalled();
  });

  it('should return correct score class for high scores', () => {
    expect(component.getScoreClass(80)).toBe('score--high');
    expect(component.getScoreClass(75)).toBe('score--high');
  });

  it('should return correct score class for medium scores', () => {
    expect(component.getScoreClass(60)).toBe('score--medium');
    expect(component.getScoreClass(50)).toBe('score--medium');
  });

  it('should return correct score class for low scores', () => {
    expect(component.getScoreClass(40)).toBe('score--low');
    expect(component.getScoreClass(0)).toBe('score--low');
  });

  it('should show credits modal when user has no credits', () => {
    (mockAuthService.userCredits as any) = signal(0).asReadonly();
    component.downloadReport('SKILL_GAP');
    expect(component.showCreditsModal()).toBe(true);
  });

  it('should close credits modal', () => {
    component.showCreditsModal.set(true);
    component.closeCreditsModal();
    expect(component.showCreditsModal()).toBe(false);
  });

  it('should call downloadReport service method with correct params', () => {
    // Set evaluation data to get evaluationId
    (mockEvaluationService.evaluation as any) = signal(mockEvalResponse).asReadonly();
    fixture.detectChanges();

    component.downloadReport('SKILL_GAP');

    expect(mockEvaluationService.downloadReportPdf).toHaveBeenCalledWith(1, 'SKILL_GAP');
  });

  it('should get empty arrays when no report preview', () => {
    expect(component.getStrengths()).toEqual([]);
    expect(component.getGaps()).toEqual([]);
    expect(component.getSummaryBullets()).toEqual([]);
    expect(component.getDimensionScores()).toEqual([]);
  });
});
