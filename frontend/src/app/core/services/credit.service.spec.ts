import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { CreditService } from './credit.service';
import { environment } from '../../../environments/environment';

describe('CreditService', () => {
  let service: CreditService;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule],
      providers: [CreditService]
    });

    service = TestBed.inject(CreditService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });

  describe('getCredits', () => {
    it('should call GET /credits', () => {
      service.getCredits().subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/credits`);
      expect(req.request.method).toBe('GET');
      req.flush({ credits: 10, role: 'free', transactions: [] });
    });

    it('should return credits response with transactions', () => {
      const mockResponse = {
        credits: 25,
        role: 'pro',
        transactions: [{ id: 1, amount: -1, type: 'usage' }]
      };

      service.getCredits().subscribe(response => {
        expect(response.credits).toBe(25);
        expect(response.role).toBe('pro');
        expect(response.transactions.length).toBe(1);
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/credits`);
      req.flush(mockResponse);
    });
  });

  describe('deductCredits', () => {
    it('should call POST /credits/deduct with amount and description', () => {
      service.deductCredits(3, 'API usage').subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/credits/deduct`);
      expect(req.request.method).toBe('POST');
      expect(req.request.body).toEqual({ amount: 3, description: 'API usage' });
      req.flush({ message: 'Credits deducted successfully.', credits_remaining: 7 });
    });

    it('should return remaining credits on success', () => {
      service.deductCredits(2, 'Test').subscribe(response => {
        expect(response.message).toBe('Credits deducted successfully.');
        expect(response.credits_remaining).toBe(8);
      });

      const req = httpMock.expectOne(`${environment.apiUrl}/credits/deduct`);
      req.flush({ message: 'Credits deducted successfully.', credits_remaining: 8 });
    });
  });
});
