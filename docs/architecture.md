# GraphTick — Architecture

## Current Stack

| Layer | Technology |
|---|---|
| Language | PHP 8.2+ (custom MVC, no framework) |
| Database | MySQL / MariaDB, raw PDO (`app/Core/Database.php`) |
| Routing | Hard-coded `"METHOD route" => [Controller, action]` table in `public/index.php` (`?route=` query param) |
| Views | Plain PHP templates in `app/Views/`, fixed `layouts/header.php` + `layouts/footer.php` shell |
| UI | AdminLTE 3.2 / Bootstrap 4 (vendored), vanilla JS, jQuery, Chart.js, SweetAlert2, html5-qrcode |
| Auth | Session-based (`uqams_session`); roles in DB; permissions hard-coded in `app/Core/Permissions.php` |
| Multi-tenancy | Partial — `organizations` table + scattered `organization_id` columns; no enforced scoping |
| Dependencies | Composer: `endroid/qr-code`, `dompdf/dompdf`, `phpoffice/phpspreadsheet` |

## Request Lifecycle

1. `public/index.php` requires `app/bootstrap.php`.
2. `bootstrap.php` starts the session, loads `.env` + `config/app.php`, registers autoload + helpers, then calls `Auth::boot()`.
3. `index.php` reads `$_GET['route']`, builds `"METHOD route"`, and dispatches to `[ControllerClass, action]`.
4. Controllers read `$_GET`/`$_POST` directly, use `Database::*` static helpers, and render via `view()` (or `json()` for API endpoints).

## Core Building Blocks

- `app/Core/Database.php` — PDO singleton; `fetch`, `fetchAll`, `execute`, `insert`.
- `app/Core/Auth.php` — session auth, `requireLogin`, `requireRoles`, `isAdmin`, `can`.
- `app/Core/Permissions.php` — capability definitions + role→capability map.
- `app/Core/View.php` — renders `app/Views/{template}.php` between header/footer.
- `app/Core/Csrf.php` — CSRF token + enforcement.
- `app/Controllers/BaseController.php` — shared guards (`auth`, `requireStaff`, `admin`, `superAdmin`, `csrf`, `can`, `json`).
- `app/helpers.php` — `url`, `redirect`, `view`, `flash`, `setting`, `activity`, `notify_user`, `paginate`, `upload_file`, formatters.
- `app/Services/*` — `AttendanceService`, `PayrollService`, `QrService`, `BackupService`, `NetworkService`.

## Domain (current)

Attendance (QR scanning), People (employees/categories/departments/schedules), Leave, Payroll/Salary, Reports, Users/Roles, Settings, and a public Kiosk.

## Target Architecture

- **Server-rendered PHP MVC** retained; no SPA/build step.
- **Shared database, row-level multi-tenancy**: a central `Tenant` context resolves the active `organization_id`; every tenant-owned table is scoped in one place. Super Admin/Developer are cross-tenant.
- **DB-driven RBAC**: `permissions` + `role_permissions` tables; `Permissions::can()` reads DB (falling back to the seeded map).
- **Scoped settings**: `settings.organization_id` (NULL = global default), merged per tenant.
- **Tracked migrations**: `schema_migrations` table + `scripts/migrate.php` applies `database/migrations/*.sql|php` in order.
- **Componentized UI** (Phase 2): reusable PHP partials under `app/Views/components/` + a modern CSS design system layered over Bootstrap.

See `DEVELOPMENT_PROGRESS.md` for phase-by-phase status.
