# Frontend Architecture and Workflow

## Goals of this refactor

The frontend was previously concentrated in one very large file, which made maintenance risky and slow.  
It is now organized by **feature modules**, follows **separation of concerns**, and keeps domain logic close to UI features.

## Project structure (frontend)

`src/` now follows a feature-first architecture:

- `App.jsx`: composition root only (high-level orchestration)
- `api.js`: low-level HTTP client wrapper
- `hooks/useAuthSession.js`: auth/session state lifecycle
- `layout/DashboardLayout.jsx`: shared app shell
- `lib/`: pure utility functions (`date`, `format`)
- `components/icons.jsx`: shared presentational icons
- `services/`: API service adapters by domain
  - `authApi.js`
  - `attendanceApi.js`
  - `tasksApi.js`
  - `adminApi.js`
- `features/`: feature modules
  - `auth/LoginPage.jsx`
  - `attendance/AttendancePanel.jsx`
  - `tasks/TaskPanel.jsx`
  - `tasks/TaskHistoryPanel.jsx`
  - `admin/AdminHub.jsx`
  - `admin/AdminTeamsPanel.jsx`
  - `admin/AdminEmployeesPanel.jsx`
  - `admin/AdminDailyReportPanel.jsx`
  - `admin/AdminEmployeeTasksPanel.jsx`

## Design principles applied

- **Single Responsibility Principle (SRP)**  
  Each component handles one concern (login, attendance, teams, employees, reports, task history).

- **Separation of UI and data access**  
  API calls are moved to `services/*Api.js`; feature components consume those services.

- **Composition over monoliths**  
  `App.jsx` composes modular building blocks (`DashboardLayout`, feature panels) instead of containing all behavior.

- **Feature-based module boundaries**  
  Related code stays together under `features/<domain>/...`.

- **Reusable pure utilities**  
  Date and format helpers are extracted to `lib` for consistency and easier testing.

- **Thin app shell + focused panels**  
  Global page structure and per-panel state are split cleanly.

## Runtime workflow (user flow)

1. App boots from `main.jsx` and renders `App`.
2. `useAuthSession` attempts to restore session from local storage token:
   - Calls `/api/me`
   - Refreshes user object when valid
   - Clears stale token/user if invalid
3. If unauthenticated:
   - `LoginPage` handles credentials and writes `token` + `user` to local storage.
4. If authenticated:
   - `DashboardLayout` renders shell
   - `AttendancePanel` loads today status and handles check-in/out
   - `TaskPanel` loads today's tasks and enforces add restrictions from backend (`can_add_tasks`)
   - `TaskHistoryPanel` loads month/day grouped history
   - `AdminHub` (admin users only) loads team/employee/reporting tools

## Data flow pattern

- Component triggers action (`onClick`, `onSubmit`)
- Action calls a dedicated service function (e.g. `createEmployee`)
- Service delegates to shared `apiRequest`
- Success updates local component state
- Errors are captured and rendered in feature-local UI

This keeps all network concerns in one layer and UI behavior in another.

## Why this structure scales better

- New features are added as new `features/<name>/` modules.
- API changes are isolated in service adapters.
- Shared behaviors can be promoted to hooks gradually.
- Onboarding is faster because file purpose is obvious from path and name.

## Suggested next frontend improvements

- Add `ErrorBoundary` and route-level fallback states.
- Add optimistic updates and mutation status hooks for admin actions.
- Introduce unit tests for `lib/*` and integration tests for feature panels.
- Add role-aware route segmentation if frontend routing is introduced later.
