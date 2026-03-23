import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { AdminService } from '../../../../core/services/admin.service';
import { AdminStatsResponse } from '../../../../core/models/user.model';

@Component({
  selector: 'app-admin-dashboard',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="admin-dashboard">
      <h1 class="admin-dashboard__title">Admin Dashboard</h1>

      @if (isLoading()) {
        <div class="admin-dashboard__loading">
          <div class="spinner"></div>
          <p>Loading statistics...</p>
        </div>
      } @else if (error()) {
        <div class="admin-dashboard__error">
          <p>{{ error() }}</p>
          <button class="btn-retry" (click)="loadStats()">Retry</button>
        </div>
      } @else if (stats()) {
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--primary">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.total_users }}</span>
              <span class="stat-card__label">Total Users</span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--green">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.users_by_role.free }}</span>
              <span class="stat-card__label">Free Users</span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--gold">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.users_by_role.pro }}</span>
              <span class="stat-card__label">Pro Users</span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--purple">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.users_by_role.pro_plus }}</span>
              <span class="stat-card__label">Pro+ Users</span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--gold">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.users_by_role.elite }}</span>
              <span class="stat-card__label">Elite Users</span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--red">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.users_by_role.admin }}</span>
              <span class="stat-card__label">Admins</span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--blue">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                <polyline points="10 17 15 12 10 7"></polyline>
                <line x1="15" y1="12" x2="3" y2="12"></line>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.users_with_oauth }}</span>
              <span class="stat-card__label">OAuth Users</span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--purple">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                <polyline points="17 6 23 6 23 12"></polyline>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.recent_signups }}</span>
              <span class="stat-card__label">Recent Signups (7d)</span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--gold">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path>
                <path d="M12 18V6"></path>
              </svg>
            </div>
            <div class="stat-card__content">
              <span class="stat-card__value">{{ stats()!.total_credits_in_circulation }}</span>
              <span class="stat-card__label">Total Credits</span>
            </div>
          </div>
        </div>
      }
    </div>
  `,
  styles: [`
    .admin-dashboard {
      max-width: 1100px;

      &__title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1a202c;
        margin: 0 0 1.5rem;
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

    .btn-retry {
      margin-top: 0.75rem;
      padding: 0.5rem 1.25rem;
      background: #667eea;
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 0.875rem;
      font-weight: 500;
      cursor: pointer;
      transition: background 0.2s;

      &:hover {
        background: #764ba2;
      }
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1.25rem;
    }

    .stat-card {
      background: white;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
      padding: 1.25rem;
      display: flex;
      align-items: center;
      gap: 1rem;
      transition: transform 0.2s, box-shadow 0.2s;

      &:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      }

      &__icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        flex-shrink: 0;

        &--primary {
          background: linear-gradient(135deg, #667eea, #764ba2);
        }

        &--green {
          background: linear-gradient(135deg, #48bb78, #38a169);
        }

        &--gold {
          background: linear-gradient(135deg, #f6ad55, #ed8936);
        }

        &--red {
          background: linear-gradient(135deg, #fc8181, #e53e3e);
        }

        &--blue {
          background: linear-gradient(135deg, #63b3ed, #4299e1);
        }

        &--purple {
          background: linear-gradient(135deg, #b794f4, #9f7aea);
        }
      }

      &__content {
        display: flex;
        flex-direction: column;
      }

      &__value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1a202c;
        line-height: 1.2;
      }

      &__label {
        font-size: 0.8125rem;
        color: #718096;
        margin-top: 0.125rem;
      }
    }

    @media (max-width: 640px) {
      .stats-grid {
        grid-template-columns: 1fr;
      }
    }
  `]
})
export class AdminDashboardComponent implements OnInit {
  private adminService = inject(AdminService);

  stats = signal<AdminStatsResponse | null>(null);
  isLoading = signal(true);
  error = signal('');

  ngOnInit(): void {
    this.loadStats();
  }

  loadStats(): void {
    this.isLoading.set(true);
    this.error.set('');

    this.adminService.getStats().subscribe({
      next: (response) => {
        this.stats.set(response);
        this.isLoading.set(false);
      },
      error: (err) => {
        this.error.set('Failed to load statistics. Please try again.');
        this.isLoading.set(false);
      }
    });
  }
}
