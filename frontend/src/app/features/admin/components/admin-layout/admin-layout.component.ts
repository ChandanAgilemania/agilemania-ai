import { Component } from '@angular/core';
import { RouterOutlet, RouterLink, RouterLinkActive } from '@angular/router';

@Component({
  selector: 'app-admin-layout',
  standalone: true,
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <div class="admin-layout">
      <aside class="admin-sidebar">
        <div class="admin-sidebar__header">
          <h2 class="admin-sidebar__title">Admin Panel</h2>
        </div>
        <nav class="admin-sidebar__nav">
          <a
            routerLink="/admin"
            routerLinkActive="admin-sidebar__link--active"
            [routerLinkActiveOptions]="{ exact: true }"
            class="admin-sidebar__link">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7"></rect>
              <rect x="14" y="3" width="7" height="7"></rect>
              <rect x="14" y="14" width="7" height="7"></rect>
              <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
            Dashboard
          </a>
          <a
            routerLink="/admin/users"
            routerLinkActive="admin-sidebar__link--active"
            class="admin-sidebar__link">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            Users
          </a>
          <a routerLink="/dashboard" class="admin-sidebar__link admin-sidebar__link--back">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="19" y1="12" x2="5" y2="12"></line>
              <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Back to Dashboard
          </a>
        </nav>
      </aside>
      <main class="admin-content">
        <router-outlet />
      </main>
    </div>
  `,
  styles: [`
    .admin-layout {
      display: flex;
      min-height: 100vh;
      background: #f7fafc;
    }

    .admin-sidebar {
      width: 240px;
      background: white;
      border-right: 1px solid #e2e8f0;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;

      &__header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid #e2e8f0;
      }

      &__title {
        font-size: 1.125rem;
        font-weight: 700;
        color: #1a202c;
        margin: 0;
      }

      &__nav {
        display: flex;
        flex-direction: column;
        padding: 0.75rem;
        gap: 0.25rem;
      }

      &__link {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        padding: 0.625rem 0.75rem;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 500;
        color: #718096;
        text-decoration: none;
        transition: all 0.15s ease;

        &:hover {
          background: #f7fafc;
          color: #1a202c;
          text-decoration: none;
        }

        &--active {
          background: #f0edff;
          color: #667eea;

          &:hover {
            background: #f0edff;
            color: #667eea;
          }
        }

        &--back {
          margin-top: 1rem;
          padding-top: 1rem;
          border-top: 1px solid #e2e8f0;
          border-radius: 0 0 8px 8px;
          color: #a0aec0;
          font-size: 0.8125rem;

          &:hover {
            color: #667eea;
          }
        }
      }
    }

    .admin-content {
      flex: 1;
      padding: 2rem;
      overflow-y: auto;
    }

    @media (max-width: 768px) {
      .admin-layout {
        flex-direction: column;
      }

      .admin-sidebar {
        width: 100%;
        border-right: none;
        border-bottom: 1px solid #e2e8f0;

        &__nav {
          flex-direction: row;
          overflow-x: auto;
          gap: 0.5rem;
        }

        &__link--back {
          margin-top: 0;
          padding-top: 0.625rem;
          border-top: none;
        }
      }

      .admin-content {
        padding: 1rem;
      }
    }
  `]
})
export class AdminLayoutComponent {}
