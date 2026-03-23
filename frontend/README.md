# Agilemania AI - Frontend

Angular 18 LTS frontend application for Agilemania AI with authentication and modern UI components.

## Technology Stack

- **Framework:** Angular 18 LTS
- **Node.js:** 18+ (LTS recommended)
- **Package Manager:** npm
- **Testing:** Jest
- **Styling:** SCSS
- **State Management:** Angular Signals

## Requirements

- Node.js 18 or higher (LTS version recommended)
- npm 9+
- Angular CLI 18

## Installation

### 1. Install Dependencies

```bash
cd frontend
npm install
```

### 2. Environment Configuration

Environment files are located in `src/environments/`:

- `environment.ts` - Development configuration
- `environment.prod.ts` - Production configuration

Update the API URL if needed:

```typescript
// src/environments/environment.ts
export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api/v1',
  appName: 'Agilemania AI'
};
```

### 3. Start Development Server

```bash
npm start
# or
ng serve
```

The application will be available at `http://localhost:4200`

## Project Structure

```
frontend/
├── src/
│   ├── app/
│   │   ├── core/
│   │   │   ├── guards/
│   │   │   │   └── auth.guard.ts
│   │   │   ├── interceptors/
│   │   │   │   └── auth.interceptor.ts
│   │   │   ├── models/
│   │   │   │   └── user.model.ts
│   │   │   └── services/
│   │   │       └── auth.service.ts
│   │   ├── features/
│   │   │   ├── auth/
│   │   │   │   └── components/
│   │   │   │       ├── login/
│   │   │   │       └── register/
│   │   │   └── dashboard/
│   │   │       └── components/
│   │   ├── shared/
│   │   │   └── components/
│   │   ├── app.component.ts
│   │   ├── app.config.ts
│   │   └── app.routes.ts
│   ├── environments/
│   │   ├── environment.ts
│   │   └── environment.prod.ts
│   ├── styles.scss
│   └── main.ts
├── jest.config.js
├── setup-jest.ts
├── tsconfig.json
├── tsconfig.spec.json
└── package.json
```

## Features

### Authentication

- **Login:** Email/password authentication with token storage
- **Register:** User registration with password strength validation
- **Logout:** Single device and all devices logout
- **Protected Routes:** Auth guards for protected pages
- **Auto Logout:** Automatic redirect on 401 responses

### Routes

| Path | Component | Protected |
|------|-----------|-----------|
| `/login` | LoginComponent | No (Guest only) |
| `/register` | RegisterComponent | No (Guest only) |
| `/dashboard` | DashboardComponent | Yes |

### Guards

- **authGuard:** Protects routes requiring authentication
- **guestGuard:** Redirects authenticated users away from login/register

### HTTP Interceptor

The auth interceptor automatically:
- Adds Bearer token to API requests
- Sets Accept: application/json header
- Handles 401 responses with redirect to login

## Development

### Available Scripts

```bash
# Start development server
npm start

# Build for production
npm run build

# Run tests
npm test

# Run tests in watch mode
npm run test:watch

# Run tests with coverage
npm run test:coverage
```

### Code Generation

```bash
# Generate component
ng generate component features/my-feature/components/my-component

# Generate service
ng generate service core/services/my-service

# Generate guard
ng generate guard core/guards/my-guard
```

## Testing

### Run Tests

```bash
npm test
```

### Watch Mode

```bash
npm run test:watch
```

### Coverage Report

```bash
npm run test:coverage
```

Coverage reports are generated in the `coverage/` directory.

### Test Structure

Tests are co-located with their source files using `.spec.ts` extension:

```
src/app/core/services/
├── auth.service.ts
└── auth.service.spec.ts
```

### Example Test

```typescript
describe('AuthService', () => {
  it('should be created', () => {
    expect(service).toBeTruthy();
  });

  it('should store token on login', fakeAsync(() => {
    service.login({ email: 'test@example.com', password: 'password' })
      .subscribe();
    // ...
  }));
});
```

## Building for Production

```bash
npm run build
```

The production build will be in `dist/frontend/`. Configure your web server to serve the application and redirect all routes to `index.html` for client-side routing.

### Example nginx configuration

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/frontend/dist/frontend;
    index index.html;

    location / {
        try_files $uri $uri/ /index.html;
    }

    location /api {
        proxy_pass http://localhost:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
    }
}
```

## Styling

The project uses SCSS for styling with a component-based approach:

- Global styles: `src/styles.scss`
- Component styles: `*.component.scss`

### CSS Variables

```scss
// Primary colors
$primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);

// Text colors
$text-primary: #1a202c;
$text-secondary: #718096;

// Background colors
$bg-light: #f7fafc;
```

## Error Handling

### API Errors

The auth service handles various error scenarios:

- **401 Unauthorized:** Automatic logout and redirect
- **422 Validation Error:** Display field-specific errors
- **Network Error:** Show connection error message

### Form Validation

Forms use Angular reactive forms with built-in validators:

- Required fields
- Email format
- Password strength (uppercase, lowercase, number, symbol)
- Password confirmation match

## Contributing

1. Create a feature branch
2. Make your changes
3. Run tests: `npm test`
4. Build to ensure no errors: `npm run build`
5. Submit a pull request

## Troubleshooting

### CORS Issues

Ensure the backend CORS configuration includes `http://localhost:4200`:

```env
# In backend .env
CORS_ALLOWED_ORIGINS=http://localhost:4200
```

### API Connection Issues

1. Verify backend is running on `http://localhost:8000`
2. Check `environment.ts` has correct `apiUrl`
3. Ensure no proxy conflicts

### Test Failures

1. Clear Jest cache: `npx jest --clearCache`
2. Delete `node_modules` and reinstall: `rm -rf node_modules && npm install`
3. Verify TypeScript configuration in `tsconfig.spec.json`

## License

This project is proprietary software belonging to Agilemania.
