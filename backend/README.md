# Agilemania AI - Backend API

Laravel 10 LTS backend API with Sanctum authentication for the Agilemania AI application.

## Technology Stack

- **Framework:** Laravel 10 LTS
- **PHP Version:** 8.2+
- **Database:** MySQL 8.0
- **Authentication:** Laravel Sanctum (Token-based)
- **Testing:** PHPUnit

## Requirements

- PHP 8.2 or higher
- Composer
- MySQL 8.0
- PHP Extensions: BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML

## Installation

### 1. Install Dependencies

```bash
cd backend
composer install
```

### 2. Environment Configuration

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 3. Configure Database

Update `.env` file with your MySQL credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=agilemania_ai
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 4. Create Database

```sql
CREATE DATABASE agilemania_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Run Migrations

```bash
php artisan migrate
```

### 6. Start Development Server

```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## API Endpoints

### Authentication

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| POST | `/api/v1/register` | Register new user | No |
| POST | `/api/v1/login` | Login user | No |
| GET | `/api/v1/user` | Get current user | Yes |
| POST | `/api/v1/logout` | Logout current session | Yes |
| POST | `/api/v1/logout-all` | Logout all sessions | Yes |

### Request/Response Examples

#### Register

```bash
curl -X POST http://localhost:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "Password123!",
    "password_confirmation": "Password123!"
  }'
```

Response:
```json
{
  "message": "User registered successfully",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "created_at": "2024-01-01T00:00:00.000000Z",
    "updated_at": "2024-01-01T00:00:00.000000Z"
  },
  "token": "1|abc123...",
  "token_type": "Bearer"
}
```

#### Login

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "Password123!"
  }'
```

#### Protected Route (Get User)

```bash
curl -X GET http://localhost:8000/api/v1/user \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

## Project Structure

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       └── AuthController.php
│   │   ├── Requests/
│   │   │   ├── LoginRequest.php
│   │   │   └── RegisterRequest.php
│   │   └── Resources/
│   │       └── UserResource.php
│   └── Models/
│       └── User.php
├── config/
│   ├── cors.php
│   └── sanctum.php
├── database/
│   └── migrations/
├── routes/
│   └── api.php
├── tests/
│   ├── Feature/
│   │   └── AuthenticationTest.php
│   └── Unit/
│       └── UserTest.php
└── .env.example
```

## Testing

### Run All Tests

```bash
php artisan test
```

### Run with Coverage

```bash
php artisan test --coverage
```

### Run Specific Test Suite

```bash
# Feature tests only
php artisan test --testsuite=Feature

# Unit tests only
php artisan test --testsuite=Unit
```

### Run Specific Test File

```bash
php artisan test tests/Feature/AuthenticationTest.php
```

## CORS Configuration

The API is configured to accept requests from the Angular frontend at `http://localhost:4200`. To modify allowed origins, update the `.env` file:

```env
CORS_ALLOWED_ORIGINS=http://localhost:4200,https://your-production-domain.com
```

## Token Configuration

Sanctum tokens are configured with a 7-day expiration by default. Modify in `.env`:

```env
SANCTUM_TOKEN_EXPIRATION=10080  # Minutes (7 days)
```

## Validation Rules

### Registration

- **name:** Required, 2-255 characters
- **email:** Required, valid email format, unique
- **password:** Required, min 8 characters, must contain uppercase, lowercase, number, and symbol

### Login

- **email:** Required, valid email format
- **password:** Required

## Development Commands

```bash
# Clear all caches
php artisan optimize:clear

# Run database migrations
php artisan migrate

# Rollback migrations
php artisan migrate:rollback

# Fresh migration (drops all tables)
php artisan migrate:fresh

# Run seeders
php artisan db:seed

# Generate IDE helper files (if using Laravel IDE Helper)
php artisan ide-helper:generate
```

## Troubleshooting

### CORS Issues

If you encounter CORS errors:

1. Ensure `supports_credentials` is `true` in `config/cors.php`
2. Verify the Angular frontend URL is in `CORS_ALLOWED_ORIGINS`
3. Clear config cache: `php artisan config:clear`

### Token Issues

If authentication tokens are not working:

1. Ensure you're sending the token in the Authorization header: `Bearer YOUR_TOKEN`
2. Check token expiration settings
3. Verify the user exists and token is valid

## License

This project is proprietary software belonging to Agilemania.
