import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { AdminService } from '../../../../core/services/admin.service';
import { User, UserRole, CreditTransaction, getRoleBadgeClass as badgeClassFn, getRoleLabel as roleLabelFn } from '../../../../core/models/user.model';

@Component({
  selector: 'app-admin-user-detail',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="user-detail">
      <a routerLink="/admin/users" class="user-detail__back">&larr; Back to Users</a>

      @if (isLoading()) {
        <div class="user-detail__loading">
          <div class="spinner"></div>
          <p>Loading user details...</p>
        </div>
      } @else if (error()) {
        <div class="user-detail__error">
          <p>{{ error() }}</p>
        </div>
      } @else if (user()) {
        <div class="user-detail__header">
          <div class="user-detail__avatar-section">
            @if (user()!.avatar) {
              <img class="user-detail__avatar" [src]="user()!.avatar" [alt]="user()!.name" referrerpolicy="no-referrer" />
            } @else {
              <span class="user-detail__avatar-placeholder">{{ user()!.name.charAt(0).toUpperCase() }}</span>
            }
            <div>
              <h1 class="user-detail__name">{{ user()!.name }}</h1>
              <p class="user-detail__email">{{ user()!.email }}</p>
            </div>
          </div>
          <span class="role-badge" [class]="getRoleBadgeClass(user()!.role)">{{ getRoleLabel(user()!.role) }}</span>
        </div>

        <div class="user-detail__grid">
          <!-- User Info -->
          <div class="detail-card">
            <h3 class="detail-card__title">User Information</h3>
            <div class="detail-card__row">
              <span class="detail-card__label">ID</span>
              <span class="detail-card__value">{{ user()!.id }}</span>
            </div>
            <div class="detail-card__row">
              <span class="detail-card__label">Provider</span>
              <span class="detail-card__value">{{ user()!.provider || 'Email' }}</span>
            </div>
            <div class="detail-card__row">
              <span class="detail-card__label">Credits</span>
              <span class="detail-card__value">{{ user()!.credits }}</span>
            </div>
            <div class="detail-card__row">
              <span class="detail-card__label">Joined</span>
              <span class="detail-card__value">{{ user()!.created_at | date:'medium' }}</span>
            </div>
            <div class="detail-card__row">
              <span class="detail-card__label">Last Updated</span>
              <span class="detail-card__value">{{ user()!.updated_at | date:'medium' }}</span>
            </div>
          </div>

          <!-- Update Role -->
          <div class="detail-card">
            <h3 class="detail-card__title">Update Role</h3>
            <div class="form-group">
              <label class="form-label" for="role">Role</label>
              <select
                id="role"
                class="form-select"
                [(ngModel)]="selectedRole"
                [disabled]="isUpdatingRole()">
                <option value="free">Free</option>
                <option value="pro">Pro</option>
                <option value="pro_plus">Pro+</option>
                <option value="elite">Elite</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <button
              class="btn-primary"
              (click)="updateRole()"
              [disabled]="isUpdatingRole() || selectedRole === user()!.role">
              @if (isUpdatingRole()) {
                Updating...
              } @else {
                Update Role
              }
            </button>
            @if (roleMessage()) {
              <p class="form-message" [class.form-message--success]="!roleError()" [class.form-message--error]="roleError()">
                {{ roleMessage() }}
              </p>
            }
          </div>

          <!-- Update Credits -->
          <div class="detail-card">
            <h3 class="detail-card__title">Update Credits</h3>
            <div class="form-group">
              <label class="form-label" for="credits">Credits</label>
              <input
                id="credits"
                type="number"
                class="form-input"
                [(ngModel)]="newCredits"
                min="0"
                [disabled]="isUpdatingCredits()" />
            </div>
            <div class="form-group">
              <label class="form-label" for="description">Description (optional)</label>
              <input
                id="description"
                type="text"
                class="form-input"
                [(ngModel)]="creditDescription"
                placeholder="Reason for credit change"
                [disabled]="isUpdatingCredits()" />
            </div>
            <button
              class="btn-primary"
              (click)="updateCredits()"
              [disabled]="isUpdatingCredits()">
              @if (isUpdatingCredits()) {
                Updating...
              } @else {
                Update Credits
              }
            </button>
            @if (creditsMessage()) {
              <p class="form-message" [class.form-message--success]="!creditsError()" [class.form-message--error]="creditsError()">
                {{ creditsMessage() }}
              </p>
            }
          </div>
        </div>

        <!-- Recent Transactions -->
        @if (transactions().length > 0) {
          <div class="transactions-section">
            <h3 class="transactions-section__title">Recent Credit Transactions</h3>
            <div class="transactions-table-wrapper">
              <table class="transactions-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Balance After</th>
                    <th>Description</th>
                  </tr>
                </thead>
                <tbody>
                  @for (txn of transactions(); track txn.id) {
                    <tr>
                      <td>{{ txn.created_at | date:'short' }}</td>
                      <td>
                        <span class="txn-type" [class.txn-type--positive]="txn.amount > 0" [class.txn-type--negative]="txn.amount < 0">
                          {{ txn.type }}
                        </span>
                      </td>
                      <td [class.text-positive]="txn.amount > 0" [class.text-negative]="txn.amount < 0">
                        {{ txn.amount > 0 ? '+' : '' }}{{ txn.amount }}
                      </td>
                      <td>{{ txn.balance_after }}</td>
                      <td>{{ txn.description || '-' }}</td>
                    </tr>
                  }
                </tbody>
              </table>
            </div>
          </div>
        }
      }
    </div>
  `,
  styles: [`
    .user-detail {
      max-width: 1100px;

      &__back {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        font-size: 0.875rem;
        color: #667eea;
        text-decoration: none;
        margin-bottom: 1.5rem;

        &:hover {
          color: #764ba2;
          text-decoration: none;
        }
      }

      &__loading {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1rem;
        padding: 3rem 0;
        color: #718096;
      }

      &__error {
        text-align: center;
        padding: 2rem;
        color: #e53e3e;
      }

      &__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
      }

      &__avatar-section {
        display: flex;
        align-items: center;
        gap: 1rem;
      }

      &__avatar {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #e2e8f0;
      }

      &__avatar-placeholder {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: #f0edff;
        color: #667eea;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        font-weight: 700;
        border: 3px solid #e2e8f0;
      }

      &__name {
        font-size: 1.375rem;
        font-weight: 700;
        color: #1a202c;
        margin: 0;
      }

      &__email {
        font-size: 0.875rem;
        color: #718096;
        margin: 0.125rem 0 0;
      }

      &__grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.25rem;
        margin-bottom: 2rem;
      }
    }

    .spinner {
      width: 36px;
      height: 36px;
      border: 3px solid #e2e8f0;
      border-top-color: #667eea;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    .role-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.25rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.025em;

      &--free {
        background: #edf2f7;
        color: #718096;
      }

      &--pro {
        background: #fefcbf;
        color: #975a16;
      }

      &--pro-plus {
        background: #e9d8fd;
        color: #6b46c1;
      }

      &--elite {
        background: linear-gradient(135deg, #fefcbf, #fed7e2);
        color: #97266d;
      }

      &--admin {
        background: #fed7d7;
        color: #9b2c2c;
      }
    }

    .detail-card {
      background: white;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
      padding: 1.25rem;

      &__title {
        font-size: 1rem;
        font-weight: 600;
        color: #1a202c;
        margin: 0 0 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #edf2f7;
      }

      &__row {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem 0;
        border-bottom: 1px solid #f7fafc;

        &:last-child {
          border-bottom: none;
        }
      }

      &__label {
        font-size: 0.8125rem;
        color: #718096;
        font-weight: 500;
      }

      &__value {
        font-size: 0.8125rem;
        color: #1a202c;
        font-weight: 500;
      }
    }

    .form-group {
      margin-bottom: 0.75rem;
    }

    .form-label {
      display: block;
      font-size: 0.8125rem;
      font-weight: 500;
      color: #4a5568;
      margin-bottom: 0.375rem;
    }

    .form-select,
    .form-input {
      width: 100%;
      padding: 0.5rem 0.75rem;
      border: 1px solid #e2e8f0;
      border-radius: 6px;
      font-size: 0.875rem;
      color: #1a202c;
      background: white;
      transition: border-color 0.2s;
      font-family: inherit;

      &:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
      }

      &:disabled {
        background: #f7fafc;
        opacity: 0.7;
      }
    }

    .btn-primary {
      width: 100%;
      padding: 0.5rem 1rem;
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 0.875rem;
      font-weight: 500;
      cursor: pointer;
      transition: opacity 0.2s, transform 0.2s;

      &:hover:not(:disabled) {
        opacity: 0.9;
        transform: translateY(-1px);
      }

      &:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
      }
    }

    .form-message {
      margin: 0.5rem 0 0;
      font-size: 0.8125rem;
      font-weight: 500;

      &--success { color: #38a169; }
      &--error { color: #e53e3e; }
    }

    .transactions-section {
      &__title {
        font-size: 1.125rem;
        font-weight: 600;
        color: #1a202c;
        margin: 0 0 1rem;
      }
    }

    .transactions-table-wrapper {
      background: white;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
      overflow-x: auto;
    }

    .transactions-table {
      width: 100%;
      border-collapse: collapse;

      th, td {
        padding: 0.625rem 1rem;
        text-align: left;
        font-size: 0.8125rem;
        white-space: nowrap;
      }

      th {
        background: #f7fafc;
        color: #718096;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.6875rem;
        letter-spacing: 0.025em;
        border-bottom: 2px solid #e2e8f0;
      }

      td {
        color: #4a5568;
        border-bottom: 1px solid #edf2f7;
      }

      tbody tr:hover {
        background: #fafbfc;
      }
    }

    .txn-type {
      display: inline-block;
      padding: 0.1rem 0.4rem;
      border-radius: 4px;
      font-size: 0.6875rem;
      font-weight: 600;
      text-transform: uppercase;

      &--positive {
        background: #c6f6d5;
        color: #276749;
      }

      &--negative {
        background: #fed7d7;
        color: #9b2c2c;
      }
    }

    .text-positive { color: #38a169 !important; font-weight: 600; }
    .text-negative { color: #e53e3e !important; font-weight: 600; }

    @media (max-width: 640px) {
      .user-detail__grid {
        grid-template-columns: 1fr;
      }
    }
  `]
})
export class AdminUserDetailComponent implements OnInit {
  private adminService = inject(AdminService);
  private route = inject(ActivatedRoute);

  user = signal<User | null>(null);
  transactions = signal<CreditTransaction[]>([]);
  isLoading = signal(true);
  error = signal('');

  // Role update
  selectedRole: UserRole = 'free';
  isUpdatingRole = signal(false);
  roleMessage = signal('');
  roleError = signal(false);

  // Credits update
  newCredits = 0;
  creditDescription = '';
  isUpdatingCredits = signal(false);
  creditsMessage = signal('');
  creditsError = signal(false);

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    if (id) {
      this.loadUser(id);
    } else {
      this.error.set('Invalid user ID.');
      this.isLoading.set(false);
    }
  }

  loadUser(id: number): void {
    this.isLoading.set(true);
    this.error.set('');

    this.adminService.getUser(id).subscribe({
      next: (response) => {
        this.user.set(response.user);
        this.transactions.set(response.recent_transactions);
        this.selectedRole = response.user.role;
        this.newCredits = response.user.credits;
        this.isLoading.set(false);
      },
      error: () => {
        this.error.set('Failed to load user details.');
        this.isLoading.set(false);
      }
    });
  }

  updateRole(): void {
    const currentUser = this.user();
    if (!currentUser) return;

    this.isUpdatingRole.set(true);
    this.roleMessage.set('');

    this.adminService.updateUserRole(currentUser.id, this.selectedRole).subscribe({
      next: (response) => {
        this.user.set(response.user);
        this.selectedRole = response.user.role;
        this.roleMessage.set('Role updated successfully.');
        this.roleError.set(false);
        this.isUpdatingRole.set(false);
      },
      error: () => {
        this.roleMessage.set('Failed to update role.');
        this.roleError.set(true);
        this.isUpdatingRole.set(false);
      }
    });
  }

  updateCredits(): void {
    const currentUser = this.user();
    if (!currentUser) return;

    this.isUpdatingCredits.set(true);
    this.creditsMessage.set('');

    this.adminService.updateUserCredits(
      currentUser.id,
      this.newCredits,
      this.creditDescription || undefined
    ).subscribe({
      next: (response) => {
        this.user.set(response.user);
        this.newCredits = response.user.credits;
        this.creditDescription = '';
        this.creditsMessage.set('Credits updated successfully.');
        this.creditsError.set(false);
        this.isUpdatingCredits.set(false);
        // Reload to get updated transactions
        this.loadUser(currentUser.id);
      },
      error: () => {
        this.creditsMessage.set('Failed to update credits.');
        this.creditsError.set(true);
        this.isUpdatingCredits.set(false);
      }
    });
  }

  getRoleBadgeClass = badgeClassFn;
  getRoleLabel = roleLabelFn;
}
