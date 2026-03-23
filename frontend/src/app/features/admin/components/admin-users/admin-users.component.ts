import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { AdminService } from '../../../../core/services/admin.service';
import { User, getRoleBadgeClass as badgeClassFn, getRoleLabel as roleLabelFn } from '../../../../core/models/user.model';

@Component({
  selector: 'app-admin-users',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="admin-users">
      <h1 class="admin-users__title">User Management</h1>

      @if (isLoading()) {
        <div class="admin-users__loading">
          <div class="spinner"></div>
          <p>Loading users...</p>
        </div>
      } @else if (error()) {
        <div class="admin-users__error">
          <p>{{ error() }}</p>
          <button class="btn-retry" (click)="loadUsers()">Retry</button>
        </div>
      } @else {
        <div class="users-table-wrapper">
          <table class="users-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Credits</th>
                <th>Provider</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              @for (user of users(); track user.id) {
                <tr>
                  <td class="users-table__name">
                    <div class="users-table__name-cell">
                      @if (user.avatar) {
                        <img class="users-table__avatar" [src]="user.avatar" [alt]="user.name" referrerpolicy="no-referrer" />
                      } @else {
                        <span class="users-table__avatar-placeholder">{{ user.name.charAt(0).toUpperCase() }}</span>
                      }
                      {{ user.name }}
                    </div>
                  </td>
                  <td>{{ user.email }}</td>
                  <td>
                    <span class="role-badge" [class]="getRoleBadgeClass(user.role)">{{ getRoleLabel(user.role) }}</span>
                  </td>
                  <td>{{ user.credits }}</td>
                  <td>{{ user.provider || 'Email' }}</td>
                  <td>{{ user.created_at | date:'mediumDate' }}</td>
                  <td>
                    <a [routerLink]="['/admin/users', user.id]" class="btn-view">View</a>
                  </td>
                </tr>
              } @empty {
                <tr>
                  <td colspan="7" class="users-table__empty">No users found.</td>
                </tr>
              }
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        @if (lastPage() > 1) {
          <div class="pagination">
            <button
              class="pagination__btn"
              [disabled]="currentPage() <= 1"
              (click)="goToPage(currentPage() - 1)">
              Previous
            </button>
            <span class="pagination__info">
              Page {{ currentPage() }} of {{ lastPage() }}
            </span>
            <button
              class="pagination__btn"
              [disabled]="currentPage() >= lastPage()"
              (click)="goToPage(currentPage() + 1)">
              Next
            </button>
          </div>
        }
      }
    </div>
  `,
  styles: [`
    .admin-users {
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

      &:hover { background: #764ba2; }
    }

    .users-table-wrapper {
      background: white;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
      overflow-x: auto;
    }

    .users-table {
      width: 100%;
      border-collapse: collapse;

      th, td {
        padding: 0.75rem 1rem;
        text-align: left;
        font-size: 0.875rem;
        white-space: nowrap;
      }

      th {
        background: #f7fafc;
        color: #718096;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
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

      &__name-cell {
        display: flex;
        align-items: center;
        gap: 0.5rem;
      }

      &__avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
      }

      &__avatar-placeholder {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #f0edff;
        color: #667eea;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 600;
        flex-shrink: 0;
      }

      &__empty {
        text-align: center !important;
        color: #a0aec0 !important;
        padding: 2rem 1rem !important;
      }
    }

    .role-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.15rem 0.5rem;
      border-radius: 9999px;
      font-size: 0.6875rem;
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

    .btn-view {
      padding: 0.3rem 0.75rem;
      background: #667eea;
      color: white;
      border-radius: 6px;
      font-size: 0.75rem;
      font-weight: 500;
      text-decoration: none;
      transition: background 0.2s;

      &:hover {
        background: #764ba2;
        text-decoration: none;
        color: white;
      }
    }

    .pagination {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 1rem;
      margin-top: 1.5rem;

      &__btn {
        padding: 0.5rem 1rem;
        background: white;
        color: #667eea;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.8125rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;

        &:hover:not(:disabled) {
          background: #667eea;
          color: white;
          border-color: #667eea;
        }

        &:disabled {
          opacity: 0.5;
          cursor: not-allowed;
        }
      }

      &__info {
        font-size: 0.8125rem;
        color: #718096;
      }
    }
  `]
})
export class AdminUsersComponent implements OnInit {
  private adminService = inject(AdminService);

  users = signal<User[]>([]);
  currentPage = signal(1);
  lastPage = signal(1);
  isLoading = signal(true);
  error = signal('');

  ngOnInit(): void {
    this.loadUsers();
  }

  loadUsers(): void {
    this.isLoading.set(true);
    this.error.set('');

    this.adminService.getUsers(this.currentPage()).subscribe({
      next: (response) => {
        this.users.set(response.users);
        this.currentPage.set(response.pagination.current_page);
        this.lastPage.set(response.pagination.last_page);
        this.isLoading.set(false);
      },
      error: () => {
        this.error.set('Failed to load users. Please try again.');
        this.isLoading.set(false);
      }
    });
  }

  goToPage(page: number): void {
    this.currentPage.set(page);
    this.loadUsers();
  }

  getRoleBadgeClass = badgeClassFn;
  getRoleLabel = roleLabelFn;
}
