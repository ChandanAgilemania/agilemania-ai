import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { AdminService } from './admin.service';
import { environment } from '../../../environments/environment';

describe('AdminService', () => {
  let service: AdminService;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule],
      providers: [AdminService]
    });

    service = TestBed.inject(AdminService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });

  describe('getUsers', () => {
    it('should call GET /admin/users with page parameter', () => {
      service.getUsers(2).subscribe();

      const req = httpMock.expectOne(r =>
        r.url === `${environment.apiUrl}/admin/users` && r.params.get('page') === '2'
      );
      expect(req.request.method).toBe('GET');
      req.flush({ data: [], meta: {} });
    });

    it('should default page to 1', () => {
      service.getUsers().subscribe();

      const req = httpMock.expectOne(r =>
        r.url === `${environment.apiUrl}/admin/users` && r.params.get('page') === '1'
      );
      expect(req.request.method).toBe('GET');
      req.flush({ data: [], meta: {} });
    });
  });

  describe('getUser', () => {
    it('should call GET /admin/users/:id', () => {
      service.getUser(5).subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/admin/users/5`);
      expect(req.request.method).toBe('GET');
      req.flush({ user: {}, recent_transactions: [] });
    });
  });

  describe('updateUserRole', () => {
    it('should call PUT /admin/users/:id/role with role body', () => {
      service.updateUserRole(3, 'paid').subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/admin/users/3/role`);
      expect(req.request.method).toBe('PUT');
      expect(req.request.body).toEqual({ role: 'paid' });
      req.flush({ message: 'Role updated', user: {} });
    });
  });

  describe('updateUserCredits', () => {
    it('should call PUT /admin/users/:id/credits with credits and description', () => {
      service.updateUserCredits(3, 50, 'Bonus credits').subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/admin/users/3/credits`);
      expect(req.request.method).toBe('PUT');
      expect(req.request.body).toEqual({ credits: 50, description: 'Bonus credits' });
      req.flush({ message: 'Credits updated', user: {} });
    });

    it('should send undefined description when not provided', () => {
      service.updateUserCredits(3, 50).subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/admin/users/3/credits`);
      expect(req.request.body).toEqual({ credits: 50, description: undefined });
      req.flush({ message: 'Credits updated', user: {} });
    });
  });

  describe('getStats', () => {
    it('should call GET /admin/stats', () => {
      service.getStats().subscribe();

      const req = httpMock.expectOne(`${environment.apiUrl}/admin/stats`);
      expect(req.request.method).toBe('GET');
      req.flush({ total_users: 10, users_by_role: {} });
    });
  });
});
