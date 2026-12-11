# GraphTick Management System — Initial Release

## Release summary

This release packages the GraphTick Management System as an integrated operations platform while retaining the existing attendance and payroll workflows.

## Included

- GraphTick-branded dashboard and module access cards.
- Attendance, QR scanner, kiosk, leave, schedules, employee profiles, and payroll workflows.
- Task Management list, board, calendar, timeline, dashboard, detail panel, subtasks, dependencies, collaboration, and activity history.
- Projects, clients, milestones, delivery updates, client requests, and client portal permissions.
- Capacity management, workload calculations, leave-aware availability, and reassignment suggestions.
- Notification center, reminders, delivery status tracking, and activity logs.
- Company analytics, project reports, productivity/capacity/attendance reports, CSV export, and completed-project PDF output.
- AI Teammates provider abstraction with Ollama Cloud configuration support.
- Responsive layouts, shared task records, authorization checks, tenant scoping, and migration scripts.

## Upgrade notes

1. Back up the database and `.env` before upgrading.
2. Pull the release and run `composer install`.
3. Run `php scripts/migrate.php`.
4. Confirm database credentials, `APP_URL`, permissions, and writable runtime directories.
5. If AI Teammates are enabled, configure the provider only in the server `.env` file.

## Known operational requirements

- PHP must have `pdo_mysql`, `json`, `mbstring`, `zip`, and `gd` enabled.
- Ollama Cloud requests require a valid server-side API key and available account usage credits.
- Background reminder and notification jobs should be run by a scheduler in production.
