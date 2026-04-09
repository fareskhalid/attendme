# System Documentation

## 1) Overview

This system digitizes daily attendance and task reporting for employees.

Main flow per employee:

1. Login with email/password.
2. Check in (full-time only between 09:00 and 18:00).
3. Add and complete daily tasks.
4. Check out.

Admin users can monitor daily attendance and productivity through a report endpoint/UI.

## 2) Architecture

### Frontend (React)

- Handles authentication and token storage.
- Calls backend REST APIs using `fetch`.
- Dashboard sections:
  - Attendance panel
  - Daily tasks panel
  - Admin report panel (for admin role)

### Backend (PHP API)

- Custom router with middleware-like auth + admin guards.
- Service layer encapsulates business rules:
  - `AttendanceService`: check-in/check-out logic and time window validation
  - `TaskService`: CRUD actions for today's tasks
  - `AdminService`: employee management and reporting
  - `AuthService`: login and API tokens

### Database (MySQL)

- `users`: employee identities and roles
- `attendance_logs`: check-in/out per user per date
- `daily_tasks`: daily tasks and completion status
- `api_tokens`: bearer tokens with expiry

## 3) Role Model

- `admin`
  - Full API access including admin endpoints.
- `employee`
  - Own attendance and own daily tasks only.

## 4) Business Logic Details

### Attendance Rules

- One check-in per user per date.
- Check-out requires existing check-in.
- One check-out per user per date.
- Full-time user:
  - check-in allowed only from 09:00 to 18:00 (inclusive).
- Part-time user:
  - no check-in time restriction.

### Task Rules

- Tasks are scoped to current user and current date.
- Task toggle/delete can only target the owner’s task for today.

## 5) Security Notes

- Passwords are hashed using PHP `password_hash`.
- Endpoints use Bearer token auth.
- Token expiry set to 7 days.
- Token revocation on logout is supported (`POST /api/auth/logout`).
- Admin endpoints enforce `role === admin`.
- CORS only allows the configured `CORS_ORIGIN`; wildcard fallback is disabled.

## 6) Deployment Topology (Docker)

- `mysql` service stores data and applies initial schema.
- `backend` service exposes API on port `8080`.
- `frontend` service serves built React app on port `3000`.

## 7) Operational Notes

- Timezone is configurable via `APP_TIMEZONE`.
- CORS is configurable via `CORS_ORIGIN`.
- To reset all data use `docker compose down -v`.

## 8) Suggested Enhancements

- Token revocation endpoint and refresh tokens.
- Late/early attendance analytics.
- Manager hierarchy and team-level dashboards.
- HR exports (CSV/PDF) and monthly summaries.
