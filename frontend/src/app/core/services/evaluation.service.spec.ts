import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { EvaluationService } from './evaluation.service';
import { environment } from '../../../environments/environment';
import {
  EvaluationResponse,
  EvaluationStartedResponse,
  EvaluationStatusResponse,
} from '../models/user.model';

describe('EvaluationService', () => {
  let service: EvaluationService;
  let httpMock: HttpTestingController;

  const mockEvaluationResponse: EvaluationResponse = {
    message: 'Evaluation completed successfully.',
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
      dimension_scores: [],
      reports_count: 3,
      created_at: '2026-02-23T10:00:00.000Z',
      updated_at: '2026-02-23T10:00:00.000Z',
    },
    report_preview: {
      available: true,
      skill_gap_summary: {
        title: 'Career Gap Analysis',
        executive_summary_bullets: ['Strong product strategy background'],
        scores: {},
        strengths: [],
        critical_gaps: [],
      },
      cv_previews: { preview_a: 'Conservative preview...', preview_b: 'Strong preview...' },
      linkedin_gap_summary: null,
    },
  };

  const mockStartedResponse: EvaluationStartedResponse = {
    message: 'Evaluation started.',
    evaluation_id: 42,
    status: 'pending',
    progress_step: 'starting',
  };

  const mockStatusResponse: EvaluationStatusResponse = {
    has_evaluation: true,
    evaluation_id: 1,
    status: 'completed',
    progress_step: 'completed',
    summary: {
      rri: 65.5,
      ats_score: 70.0,
      ai_index: 45.0,
      market_fit: 60.0,
      confidence: 'MEDIUM',
      dimension_count: 16,
      report_count: 3,
    },
    created_at: '2026-02-23T10:00:00.000Z',
  };

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule],
      providers: [EvaluationService],
    });

    service = TestBed.inject(EvaluationService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });

  describe('initial state', () => {
    it('should have null evaluation initially', () => {
      expect(service.evaluation()).toBeNull();
    });

    it('should not be evaluating initially', () => {
      expect(service.isEvaluating()).toBe(false);
    });

    it('should not be downloading initially', () => {
      expect(service.isDownloading()).toBe(false);
    });

    it('should have no error initially', () => {
      expect(service.evaluationError()).toBeNull();
    });

    it('should have hasEvaluation as false initially', () => {
      expect(service.hasEvaluation()).toBe(false);
    });

    it('should have null progressStep initially', () => {
      expect(service.progressStep()).toBeNull();
    });
  });

  describe('startEvaluation', () => {
    it('should set isEvaluating to true during request', () => {
      service.startEvaluation().subscribe();
      expect(service.isEvaluating()).toBe(true);

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluate`);
      req.flush(mockEvaluationResponse);

      // Cache hit: isEvaluating goes back to false
      expect(service.isEvaluating()).toBe(false);
    });

    it('should POST to /evaluate', () => {
      service.startEvaluation().subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluate`);
      expect(req.request.method).toBe('POST');
      req.flush(mockEvaluationResponse);
    });

    it('should update evaluation signal on cache hit (200)', () => {
      service.startEvaluation().subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluate`);
      req.flush(mockEvaluationResponse);

      expect(service.evaluation()).toEqual(mockEvaluationResponse);
      expect(service.hasEvaluation()).toBe(true);
      expect(service.progressStep()).toBe('completed');
    });

    it('should update progressStep on async start (202)', () => {
      service.startEvaluation().subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluate`);
      req.flush(mockStartedResponse);

      // Async: isEvaluating stays true, progress_step is set
      expect(service.isEvaluating()).toBe(true);
      expect(service.progressStep()).toBe('starting');
    });

    it('should update scores computed signal on cache hit', () => {
      service.startEvaluation().subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluate`);
      req.flush(mockEvaluationResponse);

      expect(service.scores()?.rri).toBe(65.5);
      expect(service.scores()?.ats_score).toBe(70.0);
    });

    it('should set error on failure', () => {
      service.startEvaluation().subscribe({ error: () => {} });

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluate`);
      req.flush({ message: 'Profile not confirmed' }, { status: 422, statusText: 'Unprocessable Entity' });

      expect(service.evaluationError()).toBe('Profile not confirmed');
      expect(service.isEvaluating()).toBe(false);
      expect(service.progressStep()).toBeNull();
    });
  });

  describe('getEvaluationStatus', () => {
    it('should GET /evaluation/status', () => {
      service.getEvaluationStatus().subscribe((response) => {
        expect(response.has_evaluation).toBe(true);
        expect(response.evaluation_id).toBe(1);
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluation/status`);
      expect(req.request.method).toBe('GET');
      req.flush(mockStatusResponse);
    });
  });

  describe('getEvaluationResults', () => {
    it('should GET /evaluation/{id}/results', () => {
      service.getEvaluationResults(42).subscribe((response) => {
        expect(response.evaluation.id).toBe(1);
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluation/42/results`);
      expect(req.request.method).toBe('GET');
      req.flush(mockEvaluationResponse);

      expect(service.evaluation()).toEqual(mockEvaluationResponse);
      expect(service.isEvaluating()).toBe(false);
      expect(service.progressStep()).toBe('completed');
    });
  });

  describe('downloadReportPdf', () => {
    it('should POST to /report/download with format=pdf and blob responseType', () => {
      service.downloadReportPdf(1, 'SKILL_GAP').subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/report/download`);
      expect(req.request.method).toBe('POST');
      expect(req.request.body).toEqual({
        evaluation_id: 1,
        report_type: 'SKILL_GAP',
        format: 'pdf',
      });
      expect(req.request.responseType).toBe('blob');
      req.flush(new Blob(['test'], { type: 'application/pdf' }));
    });
  });

  describe('downloadReportDocx', () => {
    it('should POST to /report/download with format=docx and blob responseType', () => {
      service.downloadReportDocx(1, 'CV_OPT').subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/report/download`);
      expect(req.request.method).toBe('POST');
      expect(req.request.body).toEqual({
        evaluation_id: 1,
        report_type: 'CV_OPT',
        format: 'docx',
      });
      expect(req.request.responseType).toBe('blob');
      req.flush(new Blob(['test'], { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' }));
    });
  });

  describe('viewReport', () => {
    it('should GET /evaluation/{id}/report/{type}', () => {
      service.viewReport(1, 'CV_OPT').subscribe((response) => {
        expect(response.report_type).toBe('CV_OPT');
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/evaluation/1/report/CV_OPT`);
      expect(req.request.method).toBe('GET');
      req.flush({ report_type: 'CV_OPT', version: 'RPT_V4', content: {} });
    });
  });

  describe('clearEvaluation', () => {
    it('should reset evaluation, error, and progressStep signals', () => {
      // First set some data via cache hit
      service.startEvaluation().subscribe();
      const req = httpMock.expectOne(`${environment.apiUrl}/evaluate`);
      req.flush(mockEvaluationResponse);

      expect(service.hasEvaluation()).toBe(true);
      expect(service.progressStep()).toBe('completed');

      // Clear
      service.clearEvaluation();
      expect(service.evaluation()).toBeNull();
      expect(service.evaluationError()).toBeNull();
      expect(service.progressStep()).toBeNull();
      expect(service.hasEvaluation()).toBe(false);
    });
  });
});
