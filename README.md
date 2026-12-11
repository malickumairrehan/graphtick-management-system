# GraphTick Management System

GraphTick Management System is a PHP and MariaDB business operations platform for QR attendance, HR, payroll, task delivery, projects, capacity planning, notifications, client portals, analytics, and AI Teammates.

## Highlights

- QR check-in/check-out, kiosk mode, schedules, holidays, attendance history, and leave workflows.
- Payroll-ready salary, allowance, deduction, overtime, loan, payment, and payslip workflows.
- Task Management with list, board, calendar, timeline, dashboard, subtasks, dependencies, comments, attachments, activity history, search, filtering, sorting, and permissions.
- Projects, clients, milestones, delivery updates, files, and a client-facing project portal.
- Capacity and workload planning with leave-aware availability and reassignment suggestions.
- In-app notification center with delivery tracking and scheduled reminder support.
- Analytics, operational reports, CSV/PDF export, and role/workspace-scoped queries.
- AI Teammates with server-side provider integration and human approval boundaries.
- Responsive GraphTick-branded interface for desktop and mobile screens.

## Requirements

- PHP 8.2 or newer
- MySQL 5.7+ or MariaDB 10.x+
- Apache/XAMPP or another PHP web server
- Composer
- PHP extensions: `pdo_mysql`, `json`, `mbstring`, `zip`, and `gd`
- Optional: Ollama Cloud access or a compatible AI provider for AI Teammates

## Installation

### 1. Clone and install dependencies

```bash
git clone https://github.com/malickumairrehan/graphtick-management-system.git
cd graphtick-management-system
composer install
```

### 2. Configure the environment

```bash
cp .env.example .env
```

On Windows, copy `.env.example` to `.env` manually if `cp` is unavailable. Configure at least:

```env
APP_NAME="GraphTick Management System"
APP_URL="http://localhost/graphtic_qr_attendance/public"
APP_ENV="local"
APP_DEBUG=true
APP_KEY="replace-with-a-long-random-secret"

DB_HOST="127.0.0.1"
DB_PORT="3306"
DB_NAME="graphtic_qr_attendance"
DB_USER="root"
DB_PASS=""
```

Never commit `.env`. It is ignored by Git.

### 3. Create the database

```bash
mysql -u root -p -e "CREATE DATABASE graphtic_qr_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p graphtic_qr_attendance < database/schema.sql
```

Apply the additive migrations:

```bash
php scripts/migrate.php
```

The migration runner is intended to be safe to run again after updates.

### 4. Create the first administrator

Use the installer if it is enabled in your deployment, or create an administrator through the existing account setup flow. Then sign in at:

```text
http://localhost/graphtic_qr_attendance/public/index.php
```

### 5. Run the application

For XAMPP, place the project under `htdocs`, start Apache and MySQL, and open the URL above. Alternatively:

```bash
php -S localhost:8000 -t public
```

Then open `http://localhost:8000`.

## AI Teammates with Ollama Cloud

AI requests are made only from server-side PHP code. Configure the provider in `.env` without exposing the key to the browser:

```env
AI_PROVIDER="ollama_cloud"
OLLAMA_API_KEY="your-server-side-key"
OLLAMA_MODEL="glm-5.3-flash"
AI_BASE_URL="https://ollama.com/v1"
```

If using a local Ollama installation instead, use the local base URL and model available on that machine. If no provider is configured, the application displays an unavailable/configuration state.

## Common commands

```bash
php scripts/migrate.php
php scripts/check_requirements.php
php scripts/diagnose_assets.php
php scripts/run_notification_jobs.php
```

## Project structure

```text
app/       Controllers, services, core classes, and views
config/    Application configuration
database/  Schema and additive migrations
docs/      Architecture, security, and implementation documentation
public/    Web root and public assets
scripts/   Migrations, diagnostics, jobs, and test helpers
storage/   Runtime files, logs, and temporary data
```

## Security

- Keep `.env`, database dumps, logs, and uploaded files out of version control.
- Use HTTPS and secure cookies in production.
- Apply least-privilege roles and review workspace/tenant permissions.
- Keep AI credentials on the server and require human approval for consequential AI-suggested actions.

## Branding and attribution

GraphTick Management System is developed by **Malick Umair Rehan** for **Seakumb Digital**.

## License

See [LICENSE.txt](LICENSE.txt) for the Educational Non-Commercial License terms.
