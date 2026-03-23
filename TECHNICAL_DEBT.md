# Technical Debt Analysis - Agilemania AI

## Context
A comprehensive audit of the full-stack Agilemania AI codebase (Angular 18 frontend, Laravel 10 backend, MySQL) to identify technical debt, security risks, architecture issues, and gaps in testing, configuration, and DevOps.

---

## CRITICAL (Fix Immediately)

### 1. Exposed API Credentials in `.env`
- **File**: [backend/.env](backend/.env) (lines 69-78)
- OpenAI API key, Google OAuth, and LinkedIn OAuth secrets are committed to the repo
- **Action**: Rotate ALL credentials immediately, ensure `.env` is in `.gitignore`, update `.env.example` with placeholders

### 2. `APP_DEBUG=true` in Production Config
- **File**: [backend/.env](backend/.env) (line 4)
- Exposes stack traces and sensitive data to end users
- **Action**: Set `APP_DEBUG=false` for any deployed environment

### 3. Missing Root `.gitignore`
- Project root contains 23+ `.docx`/`.xlsx` files and temp lock files (`~$*.xlsx`)
- No root `.gitignore` to prevent accidental commits of binaries/secrets
- **Action**: Create root `.gitignore` excluding `.env`, `*.docx`, `*.xlsx`, `~$*`, `node_modules/`, `vendor/`

### 4. Insecure Token Storage (localStorage)
- **File**: [frontend/src/app/core/services/auth.service.ts](frontend/src/app/core/services/auth.service.ts) (lines 76-84)
- Auth tokens stored in plain `localStorage` - vulnerable to XSS
- **Action**: Migrate to `httpOnly` cookies or at minimum add token expiry validation

### 5. Unvalidated OAuth Redirect URL
- **File**: [frontend/src/app/core/services/auth.service.ts](frontend/src/app/core/services/auth.service.ts) (line 135)
- `window.location.href = response.redirect_url` with no validation
- **Action**: Validate redirect URL is on an allowed domain before navigating

---

## HIGH PRIORITY (Next 1-2 Sprints)

### 6. Fat Controllers - Missing Service Layer
Business logic is scattered across controllers instead of dedicated services:

| Concern | Location | Proposed Service |
|---------|----------|-----------------|
| Credit transactions | [AuthController.php](backend/app/Http/Controllers/Api/AuthController.php) (L32-38), [SocialAuthController.php](backend/app/Http/Controllers/Api/SocialAuthController.php) (L76-82), [AdminController.php](backend/app/Http/Controllers/Api/AdminController.php) (L48-90), [CreditController.php](backend/app/Http/Controllers/Api/CreditController.php) (L41-64) | `CreditTransactionService` |
| OAuth flow | [SocialAuthController.php](backend/app/Http/Controllers/Api/SocialAuthController.php) (L27-100) | `SocialAuthService` |
| Profile parsing | [OnboardingController.php](backend/app/Http/Controllers/Api/OnboardingController.php) (L24-82) | Extract to `OnboardingService` |

### 7. Duplicate Validation Logic
LinkedIn URL regex is duplicated in 3+ places:
- [RegisterRequest.php](backend/app/Http/Requests/RegisterRequest.php) (line 40)
- [OnboardingSubmitRequest.php](backend/app/Http/Requests/OnboardingSubmitRequest.php) (line 24)
- [AuthController.php](backend/app/Http/Controllers/Api/AuthController.php) (line 124)
- **Action**: Extract to a custom validation rule class

### 8. Missing Database Indexes
- `credit_transactions.type` - no index (used for filtering)
- `credit_transactions.(user_id, created_at)` - no composite index (used for paginated queries)
- `user_profiles.status` - no index (used for filtering pending/parsed/confirmed)
- `users.role` - no index (used in admin filtering)
- **Action**: Add indexes via new migration

### 9. Missing Database Constraints
- `users.credits` allows negative values - no `CHECK >= 0` or `unsigned()` constraint
- **File**: [create_credit_transactions_table migration](backend/database/migrations/2026_02_12_000002_create_credit_transactions_table.php)
- **Action**: Add unsigned constraint or CHECK constraint

### 10. Memory Leaks - Unsubscribed Observables
No `OnDestroy`/`takeUntil` cleanup in any Angular component:
- [dashboard.component.ts](frontend/src/app/features/dashboard/components/dashboard.component.ts) (lines 51-70)
- [admin-users.component.ts](frontend/src/app/features/admin/components/admin-users/admin-users.component.ts) (lines 318-329)
- [login.component.ts](frontend/src/app/features/auth/components/login/login.component.ts) (lines 66-81)
- **Action**: Implement `DestroyRef` + `takeUntilDestroyed()` pattern across all components

### 11. Missing Rate Limiting
- No custom throttling on `/login`, `/register`, or `/credits/deduct`
- OAuth callback routes have no rate limits
- **Action**: Configure per-route throttling in Laravel routes

### 12. Hybrid State Management
- **File**: [auth.service.ts](frontend/src/app/core/services/auth.service.ts) (lines 27-44)
- Simultaneously uses Angular Signals AND BehaviorSubjects for the same state
- Risk of state desynchronization
- **Action**: Consolidate to Signals-only (Angular 18 best practice)

---

## MEDIUM PRIORITY (Next 2-4 Sprints)

### 13. Testing Coverage Gaps

**Backend - Untested controllers/services:**
- `OnboardingController` - no tests (submit/parse/confirm flows)
- `SocialAuthController` - no tests (OAuth redirect/callback)
- `OpenAiParserService` - no tests (PDF/DOCX parsing, API error handling)
- `CreditTransactionFactory` generates invalid data (`balance_after` is random, unrelated to `amount`)

**Frontend - ~22% test file coverage:**
- No tests for: `home/`, `shared/`, `admin-dashboard/`, `onboarding/`
- Existing tests use widespread `any`/`unknown` casts reducing type safety
- No component interaction tests (form submit, button clicks, error display)

### 14. No CI/CD Pipeline
- No `.github/workflows`, `.gitlab-ci.yml`, or equivalent
- Missing: automated test runs, code quality checks, build validation, deployment

### 15. No Docker Setup
- No `Dockerfile` or `docker-compose.yml`
- Inconsistent development environments, difficult onboarding

### 16. Missing Linting Configuration
- **Frontend**: No ESLint/Prettier configs despite `ng lint` script in package.json
- **Backend**: Laravel Pint is installed but no documented usage or CI integration
- No PHPStan/Larastan for static analysis

### 17. Synchronous OpenAI Calls
- **File**: [OpenAiParserService.php](backend/app/Services/OpenAiParserService.php)
- API calls block the HTTP request - can timeout on slow responses
- **Action**: Move to Laravel Jobs/Queues for async processing

### 18. Inconsistent API Response Format
- Some endpoints return `{ message, user, token }`, others return `{ message }` only
- Error responses mix Laravel validation format with custom formats
- No standardized error codes for client-side handling
- **Action**: Implement a consistent API response wrapper

### 19. Massive Inline Styles in Components
- [admin-users.component.ts](frontend/src/app/features/admin/components/admin-users/admin-users.component.ts) (lines 94-299) - 200+ lines of inline CSS
- [oauth-callback.component.ts](frontend/src/app/features/auth/components/oauth-callback/oauth-callback.component.ts) (lines 71-215)
- [admin-user-detail.component.ts](frontend/src/app/features/admin/components/admin-user-detail/admin-user-detail.component.ts) (lines 179-492)
- **Action**: Extract to SCSS files, use CSS variables from [styles.scss](frontend/src/styles.scss)

### 20. Missing `ChangeDetectionStrategy.OnPush`
- All components use default change detection
- Particularly impactful on data-heavy admin table views
- **Action**: Add `OnPush` strategy to all components

### 21. No API Documentation
- 8+ undocumented endpoints (onboarding, admin, credits, profile)
- **Action**: Implement Swagger/OpenAPI via `l5-swagger` package

### 22. Missing Centralized Error/Logging Service
- Frontend: `console.error()` scattered across services and components
- Backend: Generic `\Exception` catches with no structured logging
- No custom exception classes (`InsufficientCreditsException`, `OAuthCallbackException`, etc.)

---

## LOW PRIORITY (Backlog)

### 23. Incomplete `.env.example`
- Missing entries for: `FRONTEND_URL`, Google OAuth, LinkedIn OAuth, OpenAI credentials
- **File**: [backend/.env.example](backend/.env.example)

### 24. Angular Schematics Skip Tests
- **File**: [frontend/angular.json](frontend/angular.json) (lines 11-33) - `"skipTests": true` for all schematics
- New components/services won't auto-generate test files

### 25. Production Environment Config Incomplete
- **File**: [environment.prod.ts](frontend/src/environments/environment.prod.ts) - `frontendUrl: ''` is empty
- No API timeout, feature flags, or error reporting (Sentry) configuration

### 26. Missing Accessibility (a11y)
- Social login buttons in [login.component.html](frontend/src/app/features/auth/components/login/login.component.html) missing `aria-label`
- Admin tables lack overflow handling on mobile

### 27. No Health Check Endpoint
- No `/api/v1/health` for load balancer checks

### 28. No Caching Layer
- Admin stats endpoint queries all users on every request
- **File**: [AdminController.php](backend/app/Http/Controllers/Api/AdminController.php) (lines 92-105)
- **Action**: Add `Cache::remember()` for expensive queries

### 29. Inconsistent Pagination
- `AdminController.index()` uses `paginate(20)` (correct)
- `CreditController.index()` uses `take(20)` (no pagination metadata)
- **Action**: Standardize on cursor/offset pagination everywhere

### 30. Orphaned Root Dependencies
- Root `package-lock.json` references Vite/axios - appears unused
- Backend `package.json` references Vite build tools not used in Laravel

---

## Summary by Severity

| Severity | Count | Key Areas |
|----------|-------|-----------|
| **Critical** | 5 | Exposed secrets, debug mode, XSS via localStorage, unsafe redirect |
| **High** | 7 | Fat controllers, missing service layer, no indexes, memory leaks, no rate limiting |
| **Medium** | 10 | Testing gaps (~22% coverage), no CI/CD, no Docker, inline styles, sync API calls |
| **Low** | 8 | Missing docs, a11y, caching, pagination inconsistency |

---

## Verification
After addressing items, verify by:
1. Run `php artisan test` - all backend tests pass
2. Run `npm test` in frontend - all frontend tests pass
3. Check `.env` is NOT tracked: `git status` should not show `.env`
4. Verify no `any` types: `grep -r "as any" frontend/src/` returns zero results
5. Verify indexes exist: `php artisan migrate:status` shows new migration applied
6. Verify subscriptions cleaned up: search for `takeUntilDestroyed` in all components
