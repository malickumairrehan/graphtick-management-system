# GraphTick — Implementation Roadmap

> Phased plan. Each phase must meet its acceptance criteria before the next begins; progress is tracked in `DEVELOPMENT_PROGRESS.md`.

| Phase | Scope | Exit criteria |
|---|---|---|
| **0 — Audit docs** | Materialize architecture/database/security audits + roadmap + progress tracker. | Docs committed; no code/schema change. |
| **1 — Foundation** | Tenant context, DB-driven RBAC, scoped settings/audit, migration runner, bug fixes. (Largely implemented.) | Remaining single-record org guards added; attendance/payroll regression green. |
| **2 — Design system & shell** | `public/assets/css/app.css` design tokens; `app/Views/components/*` partials; rework `layouts/header.php`/`footer.php`; migrate views incrementally. | New shell renders for every role; existing modules still work; responsive. |
| **3 — PM core** | Clients, Projects, Tasks: My Tasks (list + table + split-pane + modal), Project Detail, Task Detail. New tables + `clients.*`, `projects.*`, `tasks.*` capabilities. | Full task lifecycle (create/edit/assign/status/priority/due/comments/attachments) with backend permission checks. |
| **4 — Collaboration & timeline** | Comments + @mentions, notifications, activity feed, timeline/Gantt, milestones, dependencies, attachments. | Working activity feed + timeline. |
| **5 — Client portal & delivery hub** | Deliverables + approvals; restricted client login; Delivery Hub. | Client sees/acts only on own work; internal hub live. |
| **6 — Portfolio, capacity, AI producer** | Project portfolio, capacity planning, AI producer behind feature flag. | Views reflect live data; AI gated + documented. |
| **7 — Subscription, hardening, deployment** | Plans/subscriptions, tenant limits, rate limiting, security checklist, deployment guide. | Limits enforced; checklist passes. |

## Detailed Phase 3 domain

- `clients` — org, name/company, contacts, status.
- `projects` — org, client_id (nullable internal), name, status, color, dates, owner, health/budget.
- `project_members` — project_id, user_id, role.
- `tasks` — org, project_id, parent_id (subtasks), section, assignee_id, name, status, priority, due_at, completed_at, `order`.
- `task_comments` / `task_attachments` / `task_activity` — collaboration + audit feed.
- `tags` + `taggables` — polymorphic labels.

Each module ships with backend permission checks, `activity()` audit logging, `notify_user()` events, form/API validation, and loading/empty/success/error states.
