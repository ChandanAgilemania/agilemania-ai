import { Component, inject, signal, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { CreditService } from '../../../core/services/credit.service';
import { PaymentService } from '../../../core/services/payment.service';
import {
  User,
  CreditTransaction,
  getRoleLabel,
  getRoleBadgeClass,
} from '../../../core/models/user.model';
import { environment } from '../../../../environments/environment';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink],
  templateUrl: './dashboard.component.html',
  styleUrl: './dashboard.component.scss'
})
export class DashboardComponent implements OnInit {
  public authService = inject(AuthService);
  private creditService = inject(CreditService);
  private paymentService = inject(PaymentService);

  user: User | null = null;
  isLoading = false;

  // Transaction history
  showTransactions = signal(false);
  transactions = signal<CreditTransaction[]>([]);
  transactionsLoaded = signal(false);

  // Upgrade state
  isUpgrading = signal(false);
  paymentError = signal<string | null>(null);

  ngOnInit(): void {
    this.user = this.authService.currentUser();
  }

  getRoleBadgeClass(): string {
    return getRoleBadgeClass(this.user?.role);
  }

  getRoleLabel(): string {
    return getRoleLabel(this.user?.role);
  }

  logoutAll(): void {
    this.isLoading = true;
    this.authService.logoutAll().subscribe({
      complete: () => {
        this.isLoading = false;
      },
      error: () => {
        this.isLoading = false;
      }
    });
  }

  toggleTransactions(): void {
    this.showTransactions.update(v => !v);
    if (this.showTransactions() && !this.transactionsLoaded()) {
      this.loadTransactions();
    }
  }

  private loadTransactions(): void {
    this.creditService.getCredits().subscribe({
      next: (resp) => {
        this.transactions.set(resp.transactions ?? []);
        this.transactionsLoaded.set(true);
      },
      error: () => {
        this.transactions.set([]);
        this.transactionsLoaded.set(true);
      }
    });
  }

  getTransactionTypeClass(type: string): string {
    switch (type) {
      case 'initial': return 'tx-type-badge--initial';
      case 'usage': return 'tx-type-badge--usage';
      case 'upgrade': return 'tx-type-badge--upgrade';
      case 'admin_grant': return 'tx-type-badge--admin';
      case 'refund': return 'tx-type-badge--refund';
      default: return 'tx-type-badge--initial';
    }
  }

  upgradeToPro(): void {
    this.isUpgrading.set(true);
    this.paymentError.set(null);

    this.paymentService.createOrder('pro').subscribe({
      next: (order) => {
        const options: RazorpayOptions = {
          key: order.key_id || environment.razorpayKeyId,
          amount: order.amount,
          currency: order.currency,
          name: 'Agilemania AI',
          description: 'Pro Plan - Monthly Subscription',
          order_id: order.order_id,
          prefill: {
            name: order.user_name,
            email: order.user_email,
          },
          handler: (response: RazorpayResponse) => {
            this.verifyPayment(response);
          },
          modal: {
            ondismiss: () => {
              this.isUpgrading.set(false);
            },
          },
          theme: {
            color: '#667eea',
          },
        };

        const rzp = new window.Razorpay(options);
        rzp.open();
      },
      error: (err) => {
        this.isUpgrading.set(false);
        this.paymentError.set(err.error?.message || 'Failed to initiate payment. Please try again.');
      },
    });
  }

  private verifyPayment(response: RazorpayResponse): void {
    this.paymentService.verifyPayment({
      razorpay_order_id: response.razorpay_order_id,
      razorpay_payment_id: response.razorpay_payment_id,
      razorpay_signature: response.razorpay_signature,
    }).subscribe({
      next: () => {
        this.isUpgrading.set(false);
        // Refresh user data to update role, credits, isFree signal etc.
        this.authService.loadCurrentUser().subscribe({
          next: () => {
            this.user = this.authService.currentUser();
            // Reload transactions to show the new upgrade transaction
            this.transactionsLoaded.set(false);
            if (this.showTransactions()) {
              this.loadTransactions();
            }
          }
        });
      },
      error: (err) => {
        this.isUpgrading.set(false);
        this.paymentError.set(err.error?.message || 'Payment verification failed. Please contact support.');
      },
    });
  }
}
