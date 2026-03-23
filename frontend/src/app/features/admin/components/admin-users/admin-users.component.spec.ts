import { ComponentFixture, TestBed, fakeAsync, tick } from '@angular/core/testing';
import { of, throwError } from 'rxjs';
import { AdminUsersComponent } from './admin-users.component';
import { AdminService } from '../../../../core/services/admin.service';
import { RouterTestingModule } from '@angular/router/testing';

describe('AdminUsersComponent', () => {
  let component: AdminUsersComponent;
  let fixture: ComponentFixture<AdminUsersComponent>;
  let adminServiceSpy: jest.Mocked<Partial<AdminService>>;

  const mockUsersResponse = {
    users: [
      { id: 1, name: 'User One', email: 'one@test.com', role: 'admin', credits: 999, provider: 'google', avatar: null, created_at: '2024-01-01' },
      { id: 2, name: 'User Two', email: 'two@test.com', role: 'pro', credits: 50, provider: null, avatar: null, created_at: '2024-01-02' },
      { id: 3, name: 'User Three', email: 'three@test.com', role: 'free', credits: 5, provider: null, avatar: null, created_at: '2024-01-03' },
    ],
    pagination: {
      current_page: 1,
      last_page: 3,
      per_page: 20,
      total: 50,
    }
  };

  beforeEach(async () => {
    adminServiceSpy = {
      getUsers: jest.fn().mockReturnValue(of(mockUsersResponse))
    };

    await TestBed.configureTestingModule({
      imports: [AdminUsersComponent, RouterTestingModule],
      providers: [
        { provide: AdminService, useValue: adminServiceSpy }
      ]
    }).compileComponents();

    fixture = TestBed.createComponent(AdminUsersComponent);
    component = fixture.componentInstance;
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load users on init', fakeAsync(() => {
    fixture.detectChanges();
    tick();

    expect(adminServiceSpy.getUsers).toHaveBeenCalledWith(1);
    expect(component.users().length).toBe(3);
  }));

  it('should set isLoading to true while loading', () => {
    expect(component.isLoading()).toBe(true);
  });

  it('should set isLoading to false after loading completes', fakeAsync(() => {
    fixture.detectChanges();
    tick();

    expect(component.isLoading()).toBe(false);
  }));

  it('should display users from service response', fakeAsync(() => {
    fixture.detectChanges();
    tick();

    expect(component.users()).toEqual(mockUsersResponse.users);
  }));

  it('should set error signal on service failure', fakeAsync(() => {
    adminServiceSpy.getUsers!.mockReturnValue(throwError(() => new Error('Network error')));
    fixture.detectChanges();
    tick();

    expect(component.error()).toBe('Failed to load users. Please try again.');
    expect(component.isLoading()).toBe(false);
  }));

  it('should retry loading users when loadUsers is called again', fakeAsync(() => {
    adminServiceSpy.getUsers!.mockReturnValueOnce(throwError(() => new Error('fail')));
    fixture.detectChanges();
    tick();
    expect(component.error()).toBeTruthy();

    adminServiceSpy.getUsers!.mockReturnValue(of(mockUsersResponse));
    component.loadUsers();
    tick();

    expect(component.error()).toBe('');
    expect(component.users().length).toBe(3);
  }));

  describe('pagination', () => {
    beforeEach(fakeAsync(() => {
      fixture.detectChanges();
      tick();
    }));

    it('should update currentPage and lastPage from response', () => {
      expect(component.currentPage()).toBe(1);
      expect(component.lastPage()).toBe(3);
    });

    it('should call loadUsers with new page on goToPage', fakeAsync(() => {
      const page2Response = {
        ...mockUsersResponse,
        pagination: { ...mockUsersResponse.pagination, current_page: 2 }
      };
      adminServiceSpy.getUsers!.mockReturnValue(of(page2Response));

      component.goToPage(2);
      tick();

      expect(component.currentPage()).toBe(2);
      expect(adminServiceSpy.getUsers).toHaveBeenCalledWith(2);
    }));
  });

  describe('getRoleBadgeClass', () => {
    it('should return role-badge--admin for admin', () => {
      expect(component.getRoleBadgeClass('admin')).toBe('role-badge--admin');
    });

    it('should return role-badge--pro for pro', () => {
      expect(component.getRoleBadgeClass('pro')).toBe('role-badge--pro');
    });

    it('should return role-badge--pro-plus for pro_plus', () => {
      expect(component.getRoleBadgeClass('pro_plus')).toBe('role-badge--pro-plus');
    });

    it('should return role-badge--elite for elite', () => {
      expect(component.getRoleBadgeClass('elite')).toBe('role-badge--elite');
    });

    it('should return role-badge--free for free and default', () => {
      expect(component.getRoleBadgeClass('free')).toBe('role-badge--free');
      expect(component.getRoleBadgeClass('unknown')).toBe('role-badge--free');
    });
  });
});
