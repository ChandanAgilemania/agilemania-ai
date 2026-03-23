# Agilemania AI Project

## Project Overview

Agilemania AI is a full-stack web application built with Angular (frontend), Laravel (backend), and MySQL (database). The application provides user authentication and serves as the foundation for AI-powered features.

## Technology Stack

### Frontend
- **Framework:** Angular 18 LTS
- **Node.js:** 18+ (LTS recommended)
- **Testing:** Jest
- **Styling:** SCSS
- **State Management:** Angular Signals

### Backend
- **Framework:** Laravel 10 LTS
- **PHP:** 8.2+
- **Authentication:** Laravel Sanctum
- **Testing:** PHPUnit

### Database
- **Database:** MySQL 8.0

## Project Structure

```
agilemania-ai/
├── .claude/              # Claude AI configuration
│   └── agents/           # Custom AI agent configurations
├── backend/              # Laravel 10 API
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   │   └── AuthController.php
│   │   │   ├── Requests/
│   │   │   │   ├── LoginRequest.php
│   │   │   │   └── RegisterRequest.php
│   │   │   └── Resources/
│   │   │       └── UserResource.php
│   │   └── Models/
│   │       └── User.php
│   ├── config/
│   │   ├── cors.php
│   │   └── sanctum.php
│   ├── database/migrations/
│   ├── routes/api.php
│   ├── tests/
│   │   ├── Feature/AuthenticationTest.php
│   │   └── Unit/UserTest.php
│   ├── .env.example
│   └── README.md
├── frontend/             # Angular 18 SPA
│   ├── src/
│   │   ├── app/
│   │   │   ├── core/
│   │   │   │   ├── guards/auth.guard.ts
│   │   │   │   ├── interceptors/auth.interceptor.ts
│   │   │   │   ├── models/user.model.ts
│   │   │   │   └── services/auth.service.ts
│   │   │   ├── features/
│   │   │   │   ├── auth/components/
│   │   │   │   │   ├── login/
│   │   │   │   │   └── register/
│   │   │   │   └── dashboard/components/
│   │   │   ├── app.config.ts
│   │   │   └── app.routes.ts
│   │   └── environments/
│   │       ├── environment.ts
│   │       └── environment.prod.ts
│   ├── jest.config.js
│   ├── setup-jest.ts
│   └── README.md
└── CLAUDE.MD             # This file
```

## Key Commands

### Backend (Laravel)

```bash
# Navigate to backend
cd backend

# Install dependencies
composer install

# Start development server
php artisan serve

# Run migrations
php artisan migrate

# Run tests
php artisan test

# Run tests with coverage
php artisan test --coverage

# Clear all caches
php artisan optimize:clear
```

### Frontend (Angular)

```bash
# Navigate to frontend
cd frontend

# Install dependencies
npm install

# Start development server
npm start

# Build for production
npm run build

# Run tests
npm test

# Run tests with coverage
npm run test:coverage
```

## API Endpoints

### Authentication (Base URL: http://localhost:8000/api/v1)

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| POST | `/register` | Register new user | No |
| POST | `/login` | Login user | No |
| GET | `/user` | Get current user | Yes |
| POST | `/logout` | Logout current session | Yes |
| POST | `/logout-all` | Logout all sessions | Yes |

## Development Setup

### Prerequisites
- PHP 8.2+
- Composer
- Node.js 18+
- npm 9+
- MySQL 8.0

### Quick Start

1. **Clone the repository**

2. **Backend Setup**
   ```bash
   cd backend
   composer install
   cp .env.example .env
   php artisan key:generate
   # Configure database in .env
   php artisan migrate
   php artisan serve
   ```

3. **Frontend Setup**
   ```bash
   cd frontend
   npm install
   npm start
   ```

4. **Access the application**
   - Frontend: http://localhost:4200
   - Backend API: http://localhost:8000

## Architecture Notes

### Authentication Flow
1. User submits credentials via Angular login form
2. Angular AuthService sends POST to `/api/v1/login`
3. Laravel validates credentials and returns Sanctum token
4. Angular stores token in localStorage
5. HTTP interceptor adds token to subsequent requests
6. Auth guards protect routes on frontend
7. Sanctum middleware protects routes on backend

### Frontend Architecture
- **Standalone Components:** Using Angular 18 standalone components
- **Lazy Loading:** Routes use lazy loading for better performance
- **Signals:** State management using Angular Signals
- **Reactive Forms:** Form handling with validation

### Backend Architecture
- **API Resources:** Response transformation via Laravel Resources
- **Form Requests:** Input validation via Form Request classes
- **Sanctum Tokens:** Token-based API authentication
- **PSR-12:** Code follows PSR-12 standards

## Environment Variables

### Backend (.env)
```env
DB_DATABASE=agilemania_ai
DB_USERNAME=root
DB_PASSWORD=
CORS_ALLOWED_ORIGINS=http://localhost:4200
SANCTUM_TOKEN_EXPIRATION=10080
```

### Frontend (environments/environment.ts)
```typescript
export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api/v1',
  appName: 'Agilemania AI'
};
```

## Testing

### Backend (PHPUnit)
- Feature tests for authentication endpoints
- Unit tests for User model
- SQLite in-memory database for testing

### Frontend (Jest)
- Service tests for AuthService
- Component tests for Login/Register
- Mock localStorage and HTTP

## Development Guidelines

### Code Style
- **PHP:** Follow PSR-12 standards
- **TypeScript:** Use strict mode, proper typing
- **Naming:** Use descriptive, consistent names
- **Comments:** Only for complex logic

### Best Practices
- Keep functions small and focused
- Use dependency injection
- Write tests for new features
- Handle errors at all layers
- Use environment variables for configuration

## Dependencies

### Backend (composer.json)
- laravel/framework: ^10.0
- laravel/sanctum: ^3.3

### Frontend (package.json)
- @angular/core: ^18.2.0
- rxjs: ~7.8.0
- jest: ^29.7.0
- jest-preset-angular: ^14.2.4

## Notes for AI Assistants

- This is a full-stack Angular-Laravel-MySQL application
- Authentication is implemented using Laravel Sanctum
- Frontend uses Angular 18 with standalone components and signals
- Testing is configured (Jest for Angular, PHPUnit for Laravel)
- CORS is configured for localhost:4200 to localhost:8000 communication
- Token expiration is set to 7 days by default
- All API routes are versioned under /api/v1

## Recent Changes

- 2026-01-22: Initial project setup with Angular 18 and Laravel 10
- 2026-01-22: Implemented Sanctum authentication system
- 2026-01-22: Created login, register, and dashboard components
- 2026-01-22: Configured Jest testing for Angular
- 2026-01-22: Created PHPUnit tests for authentication
