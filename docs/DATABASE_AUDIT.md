# GraphTick — Database Audit

> Audit-only. Documents the current schema, relationships, reusable tables, new-table plan, migration strategy, tenant isolation, and indexing.

## 1. ERD (core identity + people + attendance)

```mermaid
erDiagram
  organizations ||--o{ departments : has
  organizations ||--o{ people : has
  organizations ||--o{ users : has
  organizations ||--o{ holidays : has
  organizations ||--o{ organization_settings : has

  roles ||--o{ users : assigns
  roles ||--o{ role_permissions : grants
  permissions ||--o{ role_permissions : grants

  categories ||--o{ people : categorizes
  departments ||--o{ people : employs
  departments ||--o{ departments : parent

  attendance_schedules ||--o{ schedule_categories : links
  attendance_schedules ||--o{ schedule_departments : links
  attendance_schedules ||--o{ schedule_people : links

  people ||--o{ attendance : records
  people ||--o{ qr_codes : owns
  people ||--o{ payroll_salary_structures : has
  people ||--o{ payroll_leave_requests : submits

  users ||--o{ activity_logs : acts
  users ||--o{ notifications : receives
```

## 2. Existing Tables

**Identity / RBAC**
- `roles` (id, name, slug)
- `users` (role_id, full_name, username, email, phone, photo, password, status, last_login, `organization_id`)
- `password_resets`
- `permissions`, `role_permissions` (Phase 1)
- `schema_migrations` (Phase 1)

**People / organization**
- `organizations` (name, code, description, status)
- `categories` (name, description, status) — global
- `departments` (parent_id, name, code, description, status, `organization_id`)
- `people` (person_id, qr_token, category_id, department_id, schedule_id, name/photo/contact, status, `organization_id`, `user_id`)
- `attendance_schedules` (times, thresholds, days JSON, overtime fields) — global
- `schedule_categories`, `schedule_departments`, `schedule_people` (junction)

**Attendance / comms / config**
- `attendance` (person_id, schedule_id, date, time_in/out/break, status, remarks, scanner_location, device_info)
- `qr_codes` (person_id, token, image_path, version, is_active)
- `holidays` (date, name, category, recurring, `organization_id`, `department_id`, status)
- `announcements` (title, message, starts/ends, status) — global
- `notifications` (user_id, type, title, message, url, is_read)
- `activity_logs` (user_id, `organization_id`, action, entity_type/id, details, ip, user_agent)
- `settings` (key, value, group_name) — global
- `organization_settings` (organization_id, key, value) — Phase 1

**Payroll / leave / salary**
- `payroll_salary_structures`, `salary_revisions`
- `payroll_leave_types`, `payroll_leave_requests`, `employee_leave_balances`
- `payroll_batches`, `payroll_periods`, `payroll_items`
- `payroll_earnings`, `payroll_deductions`, `payroll_adjustments`
- `salary_payments`, `employee_salary_advances`, `employee_loans`, `employee_loan_installments`
- `payslip_records`, `payroll_audit_events`

## 3. Reusable Tables (no new tables needed for these concepts)

| Concept | Reuse |
|---|---|
| Workspaces | `organizations` |
| Org-chart / teams | `departments` (hierarchical) |
| Members / contacts | `people` |
| Auth & authorization | `users`, `roles`, `permissions`, `role_permissions` |
| In-app alerts | `notifications` |
| Audit trail | `activity_logs`, `payroll_audit_events` |
| Config | `settings` + `organization_settings` |

## 4. New Tables (additive, per phase)

- **Phase 3 — PM core:** `clients`, `projects`, `project_members`, `tasks` (parent_id, section, `order`, status, priority, due/completed), `task_comments`, `task_attachments`, `task_activity`, `tags` + `taggables`.
- **Phase 4 — collaboration/timeline:** `milestones`, `task_dependencies`.
- **Phase 5 — client portal:** `deliverables`, `deliverable_approvals`, `client_portal_users`.
- **Phase 6 — capacity:** `time_entries` (task ↔ person ↔ date).
- **Phase 7 — billing:** `plans`, `subscriptions`, `tenant_limits`.

All new tenant-owned tables carry `organization_id` + FK + index.

## 5. Migration Strategy

- Additive `.sql` / `.php` files in `database/migrations/`, applied in filename order.
- Recorded in `schema_migrations` by `scripts/migrate.php` (idempotent; already built and verified).
- Never drop or rename existing tables/columns; only `CREATE ... IF NOT EXISTS`, `INSERT IGNORE`, and conditional `ADD COLUMN`.

## 6. Tenant Isolation

- Shared database, row-level isolation.
- Every tenant-owned table has `organization_id`.
- Central `Tenant` context resolves the active org; `tenant_where()`/`Tenant::scope()` injects the `WHERE organization_id = ?` filter.
- Super Admin / Developer are cross-tenant (no filter) or scope via `?org_id=`; all other roles are scoped (or match nothing if org-less).

## 7. Indexing Strategy

On new tenant-owned tables, add composite indexes matching existing patterns:
- `(organization_id, status)`, `(organization_id, <date_column>)`
- `(project_id, section, order)`, `(parent_id, order)`
- `(assignee_id, status)`, `(assignee_id, due_date)`
- FK constraints with explicit `ON DELETE` rules.
