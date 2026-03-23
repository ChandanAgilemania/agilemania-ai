import { ComponentFixture, TestBed, fakeAsync, tick } from '@angular/core/testing';
import { of, throwError, Subject } from 'rxjs';
import { DashboardComponent } from './dashboard.component';
import { AuthService } from '../../../core/services/auth.service';
import { CreditService } from '../../../core/services/credit.service';
import { PaymentService } from '../../../core/services/payment.service';
import { RouterTestingModule } from '@angular/router/testing';

describe('DashboardComponent', () => {
  let component: DashboardComponent;
  let fixture: ComponentFixture<DashboardComponent>;
  let authServiceSpy: jest.Mocked<Partial<AuthService>>;
  let creditServiceSpy: jest.Mocked<Partial<CreditService>>;
  let paymentServiceSpy: jest.Mocked<Partial<PaymentService>>;

  const mockUser = {
    id: 1,
    name: 'Test User',
    email: 'test@example.com',
    role: 'free' as const,
    credits: 5,
    email_verified_at: null,
    created_at: '2024-01-01T00:00:00.000Z',
    updated_at: '2024-01-01T00:00:00.000Z'
  };

  beforeEach(async () => {
    authServiceSpy = {
      currentUser: jest.fn().mockReturnValue(mockUser) as any,
      isAdmin: jest.fn().mockReturnValue(false) as any,
      isFree: jest.fn().mockReturnValue(true) as any,
      logout: jest.fn().mockReturnValue(of({ message: 'Logged out' })),
      logoutAll: jest.fn().mockReturnValue(of({ message: 'Logged out all' })),
      loadCurrentUser: jest.fn().mockReturnValue(of({ user: mockUser })),
      userCredits: jest.fn().mockReturnValue(5) as any,
      userRole: jest.fn().mockReturnValue('free') as any,
      userAvatar: jest.fn().mockReturnValue(null) as any,
    } as unknown as jest.Mocked<Partial<AuthService>>;

    creditServiceSpy = {
      getCredits: jest.fn().mockReturnValue(of({
        credits: 5,
        role: 'free',
        transactions: [],
      })),
    } as unknown as jest.Mocked<Partial<CreditService>>;

    paymentServiceSpy = {
      createOrder: jest.fn().mockReturnValue(of({
        order_id: 'order_123',
        amount: 99000,
        currency: 'INR',
        key_id: 'rzp_test',
        user_name: 'Test User',
        user_email: 'test@example.com',
      })),
      verifyPayment: jest.fn().mockReturnValue(of({
        message: 'Payment verified',
        user: mockUser,
        credits_remaining: 25,
      })),
    } as unknown as jest.Mocked<Partial<PaymentService>>;

    await TestBed.configureTestingModule({
      imports: [DashboardComponent, RouterTestingModule],
      providers: [
        { provide: AuthService, useValue: authServiceSpy },
        { provide: CreditService, useValue: creditServiceSpy },
        { provide: PaymentService, useValue: paymentServiceSpy },
      ]
    }).compileComponents();

    fixture = TestBed.createComponent(DashboardComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load user from authService on init', () => {
    expect(component.user).toEqual(mockUser);
  });

  describe('getRoleBadgeClass', () => {
    it('should return role-badge--admin for admin user', () => {
      component.user = { ...mockUser, role: 'admin' };
      expect(component.getRoleBadgeClass()).toBe('role-badge--admin');
    });

    it('should return role-badge--pro for pro user', () => {
      component.user = { ...mockUser, role: 'pro' };
      expect(component.getRoleBadgeClass()).toBe('role-badge--pro');
    });

    it('should return role-badge--pro-plus for pro_plus user', () => {
      component.user = { ...mockUser, role: 'pro_plus' };
      expect(component.getRoleBadgeClass()).toBe('role-badge--pro-plus');
    });

    it('should return role-badge--elite for elite user', () => {
      component.user = { ...mockUser, role: 'elite' };
      expect(component.getRoleBadgeClass()).toBe('role-badge--elite');
    });

    it('should return role-badge--free for free user', () => {
      component.user = { ...mockUser, role: 'free' };
      expect(component.getRoleBadgeClass()).toBe('role-badge--free');
    });

    it('should return role-badge--free when role is undefined', () => {
      component.user = null;
      expect(component.getRoleBadgeClass()).toBe('role-badge--free');
    });
  });

  describe('getRoleLabel', () => {
    it('should return Admin for admin', () => {
      component.user = { ...mockUser, role: 'admin' };
      expect(component.getRoleLabel()).toBe('Admin');
    });

    it('should return Pro for pro', () => {
      component.user = { ...mockUser, role: 'pro' };
      expect(component.getRoleLabel()).toBe('Pro');
    });

    it('should return Pro+ for pro_plus', () => {
      component.user = { ...mockUser, role: 'pro_plus' };
      expect(component.getRoleLabel()).toBe('Pro+');
    });

    it('should return Elite for elite', () => {
      component.user = { ...mockUser, role: 'elite' };
      expect(component.getRoleLabel()).toBe('Elite');
    });

    it('should return Free for free and default', () => {
      component.user = { ...mockUser, role: 'free' };
      expect(component.getRoleLabel()).toBe('Free');
    });
  });

  describe('logoutAll', () => {
    it('should call authService.logoutAll', fakeAsync(() => {
      component.logoutAll();
      tick();
      expect(authServiceSpy.logoutAll).toHaveBeenCalled();
    }));

    it('should set isLoading during logoutAll', () => {
      const subject = new Subject<any>();
      authServiceSpy.logoutAll!.mockReturnValue(subject.asObservable());
      component.logoutAll();
      expect(component.isLoading).toBeTruthy();
      subject.complete();
    });
  });

  describe('toggleTransactions', () => {
    it('should toggle showTransactions and load transactions on first open', fakeAsync(() => {
      expect(component.showTransactions()).toBe(false);
      component.toggleTransactions();
      tick();
      expect(component.showTransactions()).toBe(true);
      expect(creditServiceSpy.getCredits).toHaveBeenCalled();
    }));

    it('should not reload transactions when toggling off', fakeAsync(() => {
      component.toggleTransactions();
      tick();
      creditServiceSpy.getCredits!.mockClear();
      component.toggleTransactions();
      expect(component.showTransactions()).toBe(false);
      expect(creditServiceSpy.getCredits).not.toHaveBeenCalled();
    }));
  });

  describe('getTransactionTypeClass', () => {
    it('should return correct class for each type', () => {
      expect(component.getTransactionTypeClass('initial')).toBe('tx-type-badge--initial');
      expect(component.getTransactionTypeClass('usage')).toBe('tx-type-badge--usage');
      expect(component.getTransactionTypeClass('upgrade')).toBe('tx-type-badge--upgrade');
      expect(component.getTransactionTypeClass('admin_grant')).toBe('tx-type-badge--admin');
      expect(component.getTransactionTypeClass('refund')).toBe('tx-type-badge--refund');
      expect(component.getTransactionTypeClass('unknown')).toBe('tx-type-badge--initial');
    });
  });

  describe('upgradeToPro', () => {
    it('should call paymentService.createOrder', fakeAsync(() => {
      // Mock window.Razorpay
      const openSpy = jest.fn();
      (window as any).Razorpay = jest.fn().mockImplementation(() => ({ open: openSpy }));

      component.upgradeToPro();
      tick();

      expect(paymentServiceSpy.createOrder).toHaveBeenCalledWith('pro');
      expect((window as any).Razorpay).toHaveBeenCalled();
      expect(openSpy).toHaveBeenCalled();

      delete (window as any).Razorpay;
    }));

    it('should set paymentError on createOrder failure', fakeAsync(() => {
      paymentServiceSpy.createOrder!.mockReturnValue(throwError(() => ({ error: { message: 'Failed' } })));
      component.upgradeToPro();
      tick();
      expect(component.paymentError()).toBe('Failed');
      expect(component.isUpgrading()).toBe(false);
    }));
  });
});
