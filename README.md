# AttendMe - Attendance & Daily Task Tracking System

AttendMe is a complete employee attendance and daily task reporting system with a structured web application.

## Stack

- Backend: Native PHP 8.2 (REST API)
- Frontend: React + Vite
- Database: MySQL 8
- Deployment: Docker Compose

## Core Features

- Teams (admin-managed); every **active employee** belongs to one team (admins have no team)
- Employee authentication (admin + employees)
- Check-in / check-out tracking per day
- Full-time check-in rule: allowed only from 09:00 to 18:00 (server timezone)
- Tasks: **must check in before adding** tasks; **only today’s** tasks can be toggled or deleted (past days are read-only)
- Task history **by month and day** (employee view + admin view for any user)
- Admin: teams CRUD, employees create / edit / disable / delete, daily report with team column

## Project Structure

- `backend`: PHP API and business logic
- `frontend`: React dashboard
- `database/init.sql`: schema + seed users and teams
- `database/migrations/`: SQL snippets for upgrading an existing database
- `docker-compose.yml`: MySQL + PHP backend + **Vite dev server** (live code, no image rebuild for app code)

## Documentation

- Frontend architecture/workflow: `docs/FRONTEND_ARCHITECTURE_WORKFLOW.md`
- VPS deployment with Nginx reverse proxy: `docs/VPS_DOCKER_NGINX_DEPLOYMENT.md`

## Seeded Accounts

All seeded users use the same password: `Password@123`

- Admin: `admin@attendme.local`
- Full-time employee: `fulltime@attendme.local`
- Part-time employee: `parttime@attendme.local`

## Quick Start (Docker)

1. Make sure Docker and Docker Compose are installed.
2. From project root (first run builds the **backend** image once for PHP extensions; after that you normally **do not need `--build`** when you change PHP or React source):

```bash
cp .env.example .env
docker compose up --build -d
```

3. **Live updates:** `backend/` and `frontend/` are **bind-mounted** into the containers. Edit files on disk; PHP is picked up on the next request, and the frontend hot-reloads via Vite.

4. Access apps (defaults):
   - Frontend (Vite): `http://localhost:3000`
   - Backend API: `http://localhost:8080`
   - MySQL: internal Docker network only (not exposed by default)

5. **Existing database volume:** if MySQL was created before teams existed, run the migration SQL manually (see `database/migrations/001_teams_and_employee_updates.sql`) or reset with `docker compose down -v` (destructive).

6. Stop stack:

```bash
docker compose down
```

To remove DB data too:

```bash
docker compose down -v
```

## Local Development (Without Docker)

### Backend

Requirements: PHP 8.2+, MySQL 8+

1. Create database and import schema:

```bash
mysql -u root -p < database/init.sql
```

2. Export environment variables (or configure in your server):

```bash
export APP_TIMEZONE=Africa/Cairo
export CORS_ORIGIN=http://localhost:3000
export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_NAME=attendance_db
export DB_USER=attendance_user
export DB_PASSWORD=attendance_pass
```

3. Start PHP built-in server:

```bash
php -S 0.0.0.0:8080 -t backend/public
```

### Frontend

Requirements: Node.js 20+

```bash
cd frontend
npm install
npm run dev
```

Frontend dev URL: `http://localhost:3000`

## Business Rules Implemented

- Each user can check in only once per day.
- Employee must check in before check out.
- Employee can check out only once per day.
- Full-time employees are blocked from checking in outside 09:00-18:00.
- Part-time employees are not time-restricted on check-in.
- **Adding** a task requires **check-in** for that calendar day (server date).
- Tasks are stored per calendar day; **toggle/delete** only for **today** and **own** tasks.
- Active **employees** must have a **team**; **admins** have `team_id` null.

## API Documentation

Base URL: `http://localhost:8080`

### Auth

- `POST /api/auth/login`
  - Body: `{ "email": "admin@attendme.local", "password": "Password@123" }`
  - Returns token + user profile

- `GET /api/me`
  - Header: `Authorization: Bearer <token>`

- `POST /api/auth/logout`
  - Header: `Authorization: Bearer <token>`
  - Revokes current token in DB

### Attendance (Authenticated)

- `GET /api/attendance/today`
- `POST /api/attendance/check-in`
- `POST /api/attendance/check-out`

### Tasks (Authenticated)

- `GET /api/tasks/today` — also returns `can_add_tasks` (true only after check-in today)
- `GET /api/tasks/by-month?year=YYYY&month=M` — tasks grouped by day for the signed-in user
- `POST /api/tasks` — requires check-in today; body: `{ "task_title": "..." }`
- `PATCH /api/tasks/{id}/toggle` — **today only**
- `DELETE /api/tasks/{id}` — **today only**

### Admin Endpoints (Admin only)

- `GET /api/admin/teams`
- `POST /api/admin/teams` — body: `{ "name": "Social Media" }`
- `PATCH /api/admin/teams/{id}` — body: `{ "name": "..." }`
- `DELETE /api/admin/teams/{id}` — unassigns users from that team (`team_id` set null)
- `GET /api/admin/employees` — includes `team_id`, `team_name`, `is_active`
- `POST /api/admin/employees`
  - Body:
    ```json
    {
      "full_name": "New Employee",
      "email": "new.employee@company.com",
      "password": "StrongPassword",
      "employment_type": "full_time",
      "role": "employee",
      "team_id": 2
    }
    ```
  - `team_id` **required** when `role` is `employee`; omit or null for `admin`
- `PATCH /api/admin/employees/{id}` — optional: `full_name`, `email`, `employment_type`, `role`, `team_id`, `is_active`, `password`
- `DELETE /api/admin/employees/{id}` — permanent delete (cannot delete yourself)
- `GET /api/admin/employees/{id}/tasks/by-month?year=YYYY&month=M`
- `GET /api/admin/reports/daily?date=YYYY-MM-DD`

## Deployment Notes (Current Server)

- Edit `docker-compose.yml` values to match your production domain and credentials:
  - `CORS_ORIGIN`
  - MySQL passwords
  - exposed ports
- Default Compose uses a **Vite dev** frontend on port 3000 (not the static `frontend/Dockerfile` image). For production, build static assets (`npm run build`) and serve them behind Nginx, or adapt Compose to use the production Dockerfile.
- If you deploy behind Nginx/Traefik reverse proxy:
  - route frontend to your static build or dev proxy
  - route API host/path to `backend:80`
- Set server timezone to your HR policy timezone (currently `Africa/Cairo`).

## Security/Production Hardening Checklist

- Replace default seeded users/passwords immediately.
- Rotate `MYSQL_ROOT_PASSWORD` and app DB credentials.
- Restrict MySQL port exposure in production if external access is not needed.
- Add HTTPS termination via reverse proxy.
- Token revocation endpoint is available (`POST /api/auth/logout`); add refresh/session policy if required by compliance.
- Set strict `CORS_ORIGIN` in `.env` (wildcard fallback is disabled).

## Future Improvements (Comming Soon)

- Monthly payroll export (late arrivals, total hours)
- Shift schedules and holiday exceptions
- Geo/IP restrictions for check-in
- File attachments for task proof
- Notifications for missing check-in/check-out
