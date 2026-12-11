# GraphTick — Architecture Audit

> Audit-only. Documents the current stack and the recommended target architecture. No code or schema changes.

## 1. Repository / Stack

| Area | Current state |
|---|---|
| Language | PHP 8.2+ (custom MVC, no framework) |
| Backend | Front controller (`public/index.php`) → controllers → services → raw PDO (`app/Core/Database.php`) |
| Autoload | Composer PSR-4 `App\` → `app/` |
| Frontend | Server-rendered PHP views; **AdminLTE 3.2.0 / Bootstrap 4** vendored in `public/assets/vendor/` |
| JS | jQuery, Chart.js, SweetAlert2, html5-qrcode, vanilla `fetch` |
| Database | MySQL/MariaDB via a PDO singleton (XAMPP MySQL, port 3307) |
| Routing | Hard-coded `"METHOD route" => [Controller, action]` map (~130 entries, `?route=` query param) |
| Views | Plain PHP in `app/Views/`, fixed `layouts/header.php` + `layouts/footer.php` shell |
| Auth | Session (`uqams_session`), `password_hash`, roles in DB, `Auth` + `Permissions` |
| API | 4 JSON endpoints (`api/attendance/scan`, `api/attendance/records`, `api/kiosk/scan`, `api/network/detect`) |
| File storage | `public/uploads/{photos,logos,qr}`, `public/backups`, `storage/logs` |
| Config | `.env` → `app/bootstrap.php` → `config/app.php` |
| Dependencies | Composer: `endroid/qr-code`, `dompdf`, `phpoffice/phpspreadsheet` |
| PWA | `manifest.webmanifest`, `sw.js`, `offline.html` |
| Installer | `public/setup.php`, `public/install.php` |
| Deployment | Apache/XAMPP or `php -S`; docroot `public/` |

**Custom assets:** `public/assets/css/` and `public/assets/js/` are empty. Styling is inline `<style>` in `layouts/header.php` plus page `$pageScript` blocks.

## 2. Request Lifecycle

1. `public/index.php` requires `app/bootstrap.php`.
2. `bootstrap.php` starts the session, loads `.env` + `config/app.php`, registers autoload + helpers, calls `Auth::boot()` and `Tenant::resolve()`.
3. `index.php` reads `$_GET['route']`, builds `"METHOD route"`, dispatches to `[Controller, action]`.
4. Controllers read `$_GET`/`$_POST`, use `Database::*` static helpers, render via `view()` or `json()`.

## 3. Existing Attendance System (preserve)

- **People/employees** — `people` table + `PeopleController`; categories, hierarchical departments, schedules, photo, QR.
- **Check-in/out** — `AttendanceService::scan()`: QR token → person → schedule window → time_in/time_out/break, Late status, holiday block. **No GPS/geofencing** (only free-text `scanner_location`/`device_info`).
- **Leave** — `payroll_leave_types`, `payroll_leave_requests`, `employee_leave_balances`; approval + payroll integration.
- **Reports** — attendance CSV/XLSX/PDF/print.
- **QR** — `QrService` (endroid), `qr_codes` versioning + regeneration.
- **Kiosk** — public `kiosk.php` + `KioskController` (access key + rate limit).
- **Payroll** — full `PayrollService` engine + payslips, payments, loans/advances, periods.

**Hard constraints:** preserve all routes, auth, attendance/payroll/leave behavior and data; never drop/rename tables; never rebuild auth; never remove attendance.

## 4. Recommended Target Architecture

1. **Keep the custom PHP MVC + raw PDO.** No competing framework/ORM.
2. **Server-rendered UI** with a reusable PHP component library (`app/Views/components/`) + a modern CSS design system over the existing Bootstrap base. No SPA/build step.
3. **Shared database, row-level multi-tenancy.** `organizations` = workspaces; `organization_id` on every tenant-owned table; central `Tenant` context enforces scoping. Super Admin/Developer are cross-tenant.
4. **DB-driven RBAC** (`permissions` + `role_permissions`) with `Permissions::can()` and `requireCapability()` guards enforced on the backend.
5. **Additive migrations** via `schema_migrations` + `scripts/migrate.php`.

> The Phase 1 foundation (tenant context, DB RBAC, scoped settings/audit, migration runner, org scoping on core queries, three bug fixes) is already implemented in the working tree.

### Module mapping
- **Workspaces** → `organizations`
- **Departments** → existing `departments`
- **Projects / Clients / Tasks / Subtasks / Comments / Attachments** → new tables (see Database Audit)
- **Notifications** → existing `notifications` + `notify_user()`
- **Capacity** → new time-entry/assignment views over tasks + people
- **AI Teammates** → integration-point service behind a feature flag
- **Client Portal** → restricted login scoped to a client's projects/deliverables
- **Attendance integration** → link tasks/projects to `people` for time tracking; keep attendance/payroll as-is

## 5. Reusable Components (frontend)

Recommended `app/Views/components/` partials: `button.php`, `card.php`, `table.php`, `modal.php`, `form-field.php`, `badge.php`, `avatar.php`, `tabs.php`, `empty-state.php`, `loading.php`. Introduced in Phase 2, adopted incrementally.
