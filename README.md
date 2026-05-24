# EMS — Employee Management System API

A production-oriented REST API backend for employee attendance tracking, leave and advance requests, and monthly dashboard reporting. Built with Laravel and token-based authentication via Laravel Sanctum.

---

## Overview

EMS provides a secure JSON API for employees to authenticate, record daily attendance (check-in / check-out), submit work requests (leave or salary advance), and view personal statistics for the current month. The codebase follows modern Laravel conventions: strict typing, Form Request validation, API Resources for consistent responses, and database-level integrity constraints.

### Key capabilities

| Area | Description |
|------|-------------|
| **Authentication** | Email/password login with Sanctum personal access tokens; logout revokes the active token |
| **Attendance** | Daily check-in with automatic `present` / `late` status; check-out updates the same-day record |
| **Work requests** | Employees submit leave or advance requests; status workflow (`pending` → `approved` / `rejected`) |
| **Dashboard** | Monthly summary: days present, days absent, approved leave count |

---

## Tech stack

| Layer | Technology |
|-------|------------|
| Framework | [Laravel](https://laravel.com) 13.x |
| Language | PHP 8.3+ (`declare(strict_types=1)` throughout application code) |
| Authentication | [Laravel Sanctum](https://laravel.com/docs/sanctum) 4.x (API tokens) |
| Database | SQLite (default) or MySQL / PostgreSQL |
| Code style | PSR-12, formatted with [Laravel Pint](https://laravel.com/docs/pint) |

---

## Architecture

```
Client (mobile / SPA)
        │
        ▼
   routes/api.php          ← Public login; Sanctum-protected routes
        │
        ▼
   Form Requests           ← Input validation
        │
        ▼
   API Controllers         ← Business rules (attendance cutoff, duplicates, etc.)
        │
        ▼
   Eloquent Models         ← User, Attendance, WorkRequest
        │
        ▼
   Database (migrations)   ← FK constraints, composite unique indexes
```

**Design choices**

- **Form Requests** isolate validation (`LoginRequest`, `CheckInRequest`, `StoreWorkRequest`).
- **API Resources** normalize JSON shape for users, attendance records, work requests, and dashboard stats.
- **Composite unique index** on `(user_id, date)` for `attendances` prevents duplicate daily rows at the database level.
- **`WorkRequest` model name** avoids PHP’s reserved `Request` identifier while keeping domain clarity.

---

## Project structure

```
app/
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php
│   │   ├── AttendanceController.php
│   │   ├── EmployeeDashboardController.php
│   │   └── WorkRequestController.php
│   ├── Requests/
│   │   ├── Auth/LoginRequest.php
│   │   ├── Attendance/CheckInRequest.php
│   │   └── WorkRequest/StoreWorkRequest.php
│   └── Resources/
│       ├── UserResource.php
│       ├── AttendanceResource.php
│       ├── WorkRequestResource.php
│       └── DashboardStatsResource.php
└── Models/
    ├── User.php
    ├── Attendance.php
    └── WorkRequest.php

config/
└── attendance.php          ← Check-in cutoff time (late vs present)

database/migrations/        ← users, attendances, work_requests, personal_access_tokens

routes/api.php              ← All API endpoints
```

---

## Requirements

- PHP **8.3** or higher
- [Composer](https://getcomposer.org/)
- SQLite extension (default) or a supported SQL database
- Optional: Node.js (only if you use the default Laravel frontend tooling)

---

## Installation

### 1. Clone and install dependencies

```bash
git clone <repository-url> ems
cd ems
composer install
```

### 2. Environment

```bash
cp .env.example .env
php artisan key:generate
```

Configure your database in `.env`. SQLite is enabled by default:

```env
DB_CONNECTION=sqlite
```

For MySQL or PostgreSQL, set `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` accordingly.

Optional attendance setting:

```env
ATTENDANCE_CHECK_IN_CUTOFF=09:00
```

Check-ins **after** this time (24-hour `H:i`) are stored with status `late`; otherwise `present`.

### 3. Database

```bash
php artisan migrate
```

### 4. Create a test user (optional)

```bash
php artisan tinker
```

```php
\App\Models\User::factory()->create([
    'name' => 'Jane Employee',
    'email' => 'employee@example.com',
    'password' => 'password',   // hashed automatically via model cast
    'role' => 'employee',
]);
```

### 5. Run the server

```bash
php artisan serve
```

The API is available at `http://127.0.0.1:8000/api`.

---

## API reference

All endpoints are prefixed with `/api`. Protected routes require:

```http
Authorization: Bearer {your-token}
Accept: application/json
Content-Type: application/json
```

### Authentication

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `POST` | `/login` | No | Issue a Sanctum token |
| `POST` | `/logout` | Yes | Revoke the current token |

**Login — `POST /api/login`**

Request:

```json
{
  "email": "employee@example.com",
  "password": "password"
}
```

Success (`200`):

```json
{
  "token": "1|plainTextToken...",
  "user": {
    "id": 1,
    "name": "Jane Employee",
    "email": "employee@example.com",
    "phone": null,
    "role": "employee",
    "created_at": "2026-05-24T17:00:00+00:00",
    "updated_at": "2026-05-24T17:00:00+00:00"
  }
}
```

Invalid credentials (`422`):

```json
{
  "message": "The provided credentials are incorrect.",
  "errors": {
    "email": ["The provided credentials are incorrect."]
  }
}
```

**Logout — `POST /api/logout`**

Success (`200`):

```json
{
  "message": "Logged out successfully."
}
```

---

### Attendance

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `POST` | `/attendance/check-in` | Yes | Record check-in for today |
| `POST` | `/attendance/check-out` | Yes | Record check-out for today |

**Check-in — `POST /api/attendance/check-in`**

- Uses the server’s current date (`now()->toDateString()`).
- Sets `check_in_time` to the current time.
- Sets `status` to `present` or `late` based on `ATTENDANCE_CHECK_IN_CUTOFF`.
- Returns `422` if the user has already checked in today.

Success (`201`):

```json
{
  "message": "Checked in successfully.",
  "attendance": {
    "id": 1,
    "user_id": 1,
    "date": "2026-05-24",
    "check_in_time": "08:45:00",
    "check_out_time": null,
    "status": "present",
    "created_at": "...",
    "updated_at": "..."
  }
}
```

**Check-out — `POST /api/attendance/check-out`**

- Updates `check_out_time` on today’s attendance row.
- Returns `422` if there is no check-in for today, or if already checked out.

---

### Employee dashboard

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `GET` | `/employee/dashboard-stats` | Yes | Current-month summary |

Success (`200`):

```json
{
  "data": {
    "total_days_present": 18,
    "total_days_absent": 2,
    "total_approved_leaves": 1
  }
}
```

**Calculation rules (current calendar month / year)**

| Field | Logic |
|-------|--------|
| `total_days_present` | Attendance rows with `status` in `present`, `late` |
| `total_days_absent` | Attendance rows with `status` `absent` |
| `total_approved_leaves` | Work requests with `type` `leave` and `status` `approved` (by `created_at` month) |

---

### Work requests

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `POST` | `/requests` | Yes | Submit a new request |
| `GET` | `/my-requests` | Yes | List the authenticated user’s requests (newest first) |

**Create — `POST /api/requests`**

Request:

```json
{
  "type": "leave",
  "description": "Family event",
  "amount_or_duration": "3 days"
}
```

`type` must be `leave` or `advance`. `amount_or_duration` is a string to support both duration (e.g. `"3 days"`) and monetary amounts (e.g. `"500.00"`).

Success (`201`):

```json
{
  "message": "Request submitted successfully.",
  "request": {
    "id": 1,
    "user_id": 1,
    "type": "leave",
    "description": "Family event",
    "amount_or_duration": "3 days",
    "status": "pending",
    "created_at": "...",
    "updated_at": "..."
  }
}
```

**List — `GET /api/my-requests`**

Returns a JSON collection of `WorkRequestResource` items, ordered by `latest()`.

---

## Database schema

### `users`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint | Primary key |
| `name` | string | |
| `email` | string | Unique |
| `password` | string | Hashed |
| `phone` | string | Nullable |
| `role` | string | Default: `employee` |
| `timestamps` | | |

### `attendances`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint | Primary key |
| `user_id` | FK → `users` | Cascade on delete |
| `date` | date | |
| `check_in_time` | time | Nullable |
| `check_out_time` | time | Nullable |
| `status` | enum | `present`, `absent`, `late` — default `present` |
| `timestamps` | | |

**Constraint:** `UNIQUE (user_id, date)`

### `work_requests`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint | Primary key |
| `user_id` | FK → `users` | Cascade on delete |
| `type` | enum | `leave`, `advance` |
| `description` | text | |
| `amount_or_duration` | string | Days or amount |
| `status` | enum | `pending`, `approved`, `rejected` — default `pending` |
| `timestamps` | | |

### `personal_access_tokens`

Managed by Laravel Sanctum for API token storage.

---

## Business rules

1. **One attendance row per user per day** — enforced by a unique index; duplicate check-ins return HTTP `422`.
2. **Late detection** — check-in time compared to `config('attendance.check_in_cutoff')` (env: `ATTENDANCE_CHECK_IN_CUTOFF`, default `09:00`).
3. **Check-out requires check-in** — no row or missing `check_in_time` → HTTP `422`.
4. **Dashboard scope** — statistics filter by the authenticated user and the **current** month and year only.
5. **Work requests** — new submissions always start as `pending`; approval flows are reserved for future admin endpoints.

---

## Development

### Run tests

```bash
composer test
# or
php artisan test
```

### Format code

```bash
vendor/bin/pint
```

### List routes

```bash
php artisan route:list --path=api
```

### Full local stack (optional)

The project includes a Composer `dev` script that runs the HTTP server, queue worker, log tail, and Vite concurrently:

```bash
composer dev
```

---

## Error handling

| HTTP status | Typical cause |
|-------------|----------------|
| `401` | Missing or invalid Bearer token |
| `422` | Validation failure, duplicate check-in, check-out without check-in |
| `404` | Route not found (not used for attendance business rules; those use `422`) |

Validation errors follow Laravel’s standard JSON structure with `message` and `errors` keys.

---

## Security notes

- Store `APP_KEY` securely; never commit `.env`.
- Use HTTPS in production.
- Tokens are plain-text only once at login; only a hash is stored server-side (Sanctum).
- Passwords are hashed via the `User` model’s `hashed` cast.
- Rate limiting can be applied via Laravel’s `throttle` middleware on login if needed.

---

## Roadmap (suggested extensions)

- Admin role endpoints to approve or reject work requests
- Scheduled job to mark absent employees who never checked in
- API versioning (`/api/v1/...`)
- Feature and integration tests for attendance edge cases
- OpenAPI / Swagger documentation

---

## License

This project is open-source software licensed under the [MIT License](https://opensource.org/licenses/MIT).
