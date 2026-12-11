# GraphTick — Development Progress

> Living tracker for the GraphTick Agency / Software House / Company Management SaaS evolution.

## Phase 05 — Core Task Management Engine

**Status:** ✅ Complete (core delivered; column reorder/resize, saved views, calendar deferred)

**Completed:**
- Canonical statuses (To Do / In Progress / In Review / Approved / Complete), priorities (Low/Medium/High), visibility (Private/Public/Project Members).
- Task fields: title, description, assignee, collaborators, department, project, due date/time, reminder, status, priority, tags, estimated hours, visibility.
- My Tasks screen: list (sections + table), board, toolbar (add/search/filter/sort), task detail slide-over, create modal.
- Sections (computed): Recently Assigned, Today, Upcoming, Overdue, Completed, Other + custom sections.
- Behaviors: checkbox complete, overdue red dates, completion timestamps, inline editing (`tasks/inline`), assignment notifications, project progress recalculation.
- Validation: title required, assignee valid, due-date format, private visibility, duplicate-submission guard.
- Demo seed (`scripts/seed_demo_tasks.php`, dev-only).
- Sidebar: My Tasks nav enabled.

**Files:**
- `database/migrations/009_task_engine.php` (new)
- `app/Controllers/TaskController.php` (rewritten)
- `app/Views/my-tasks/{index,board}.php` (new)
- `app/Views/projects/show.php`, `public/index.php`, `app/Views/layouts/header.php`
- `scripts/seed_demo_tasks.php` (new)

**Tests:**
- `php scripts/migrate.php` — PASS (1 new)
- `php -l` on all changed files — PASS
- Task engine functional test (columns, collaborators, sections, tenant isolation, duplicate detection) — PASS
- Authenticated shell render — no errors
- HTTP unauthenticated: `my-tasks`, `my-tasks/board`, `tasks/inline` → 302

**Deferred:** column reorder/resize, saved custom views, calendar view, reminder scheduler.

**Next recommended action:** Collaboration (comments/notifications), Client Portal, or Reports.

---

## Phase 04 — Projects & Clients

**Status:** ✅ Complete (core delivered; drag-drop board, client requests, client portal deferred)

**Completed:**
- Clients: full CRUD + archive, account manager, logo, view projects + activity.
- Projects: create/edit/duplicate/archive, team assignment, milestones, tasks, files, activity, progress (auto from tasks), timeline.
- Project statuses, priority, and visibility (Public/Private/Client).
- Views: List, Portfolio (grouped by priority), and tabbed detail (Overview/Board/Timeline/Files/Activity).
- Ownership/visibility/tenant isolation enforced (Private projects restricted to owner/members/admins).
- Sidebar: Projects + Clients nav.

**Files:**
- `database/migrations/008_projects_clients.sql` (new)
- `app/Controllers/{ClientController,ProjectController,TaskController}.php` (new)
- `app/Views/clients/{index,form,show}.php`, `app/Views/projects/{index,form,show,portfolio}.php` (new)
- `public/index.php`, `app/Views/layouts/header.php`

**Tests:**
- `php scripts/migrate.php` — PASS (1 new)
- `php -l` on all changed files — PASS
- Relationship/visibility/tenant/task-progress functional test — PASS
- Authenticated shell render (Projects/Clients nav) — no errors
- HTTP unauthenticated: `clients`, `projects`, `projects/show`, `projects/portfolio` → 302

**Deferred:** drag-drop board reordering, client requests, client portal (Phase 5), My Tasks global list.

**Next recommended action:** Collaboration, Client Portal, or My Tasks.

---

## Phase 03 — Workspace & Department Management

**Status:** ✅ Complete (core delivered; department projects/task overview deferred to Projects module)

**Completed:**
- Workspace fields on `organizations`: logo, owner, timezone, default working days, default currency.
- Workspace CRUD: list/create/edit/archive + members (owner/admin/member via `workspace_members`).
- Multi-workspace membership + switching (Tenant allows switching only among accessible workspaces).
- Department: create/edit/archive, assign manager + members (role on `user_departments`), team view (managers, members, people).
- Manager scoping enforced (`department.manage` + `role="manager"` on `user_departments`).
- Sidebar: workspace switcher + collapsible departments tree.
- Tenant isolation: cross-org access blocked via `Tenant`/`Auth::workspaceIds()` + `requireWorkspaceManage`.

**Files:**
- `database/migrations/007_workspace_departments.sql` + `.php` (new)
- `app/Controllers/WorkspaceController.php` (new)
- `app/Controllers/{ManagementController,UserController}.php`, `app/Core/{Auth,Tenant}.php`
- `app/Views/{workspaces/index,workspaces/form,management/departments,management/department-show}.php`
- `app/Views/layouts/header.php`, `public/index.php`, `public/assets/{css/graphtick.css,js/graphtick.js}`

**Tests:**
- `php scripts/migrate.php` — PASS (2 new)
- `php -l` on all changed files — PASS
- Multi-workspace membership + manager scoping + tenant isolation — PASS
- Authenticated shell render (switcher + subnav) — no errors
- HTTP unauthenticated: `workspaces`, `departments/show`, `workspaces/edit` → 302

**Deferred:** department projects, task overview, and department reports require the Projects/Tasks tables (next phase).

**Next recommended action:** PM core (Projects, Clients, Tasks).

---

## Phase 02 — Authentication & User Management

**Status:** ✅ Complete (core delivered; project/task scoping deferred to PM core)

**Completed:**
- New roles: Manager, Team Member, Client (Super Admin/Admin map to existing super-administrator/administrator).
- Granular permissions: `workspace.*`, `department.*`, `team.*`, `client.portal` (plus existing projects/tasks/clients/reports/settings/attendance).
- User status Active / Inactive / Suspended; suspended users are auto-logged-out.
- Login throttling (5 failures per 15-min window).
- User invitation + account activation (`invite_token`, `activate` route, 7-day expiry).
- Session management: `user_sessions` tracking, "sign out other sessions", per-session revoke, revocation enforced on boot.
- Manager department scoping (`user_departments`) enforced on department view/edit/delete.
- Client role isolated from staff routes (`requireStaff` denies client; sidebar gated).
- Profile: added Active Sessions tab.

**Files:**
- `database/migrations/006_auth_user_management.sql`, `006_auth_user_management.php` (new)
- `app/Core/Auth.php`, `app/Controllers/{AuthController,UserController,ManagementController,BaseController}.php`
- `app/Views/layouts/header.php`, `app/Views/users/index.php`, `app/Views/auth/{activate,profile}.php`
- `app/helpers.php`, `public/index.php`

**Tests:**
- `php scripts/migrate.php` — PASS (2 new migrations)
- `php -l` on all changed files — PASS
- Roles/permissions/throttle/invite functional test — PASS
- End-to-end login/session/suspension test — PASS
- HTTP unauthorized access: protected routes/APIs → 302 to login

**Deferred:** project/task/workspace/client-portal fine-grained scoping needs the PM tables (Phase 3); permission namespaces are seeded and ready.

**Next recommended action:** PM core (Clients, Projects, Tasks).

---

## Phase 01 — Branding & Design System

**Status:** ✅ Complete

**Completed:**
- Design system (`public/assets/css/graphtick.css`) with light + dark themes and the spec tokens (#E8E8E8 borders, #2E6BE6 primary, #4573D2 secondary, #111111 controls, #202124/#73777F text, ~12px radii, subtle shadows).
- Interaction layer (`public/assets/js/graphtick.js`): mobile nav drawer, modals, slide-overs, tabs, toasts, theme toggle.
- Rebuilt shell (`layouts/header.php` + `layouts/footer.php`): left sidebar (logo, workspace switcher, grouped nav), top bar (search, share, theme, notifications, avatar), main workspace, contextual `$pageActions` slot, responsive mobile drawer.
- Reusable component library in `app/Views/components/` (19 partials): button, icon-button, icon, badge, status-badge, priority-badge, avatar, card, table, tabs, dropdown, modal, slide-over, search-input, date-picker, confirm, empty-state, skeleton, toast.
- `component()` helper in `app/helpers.php`.
- Bootstrap-compat overrides so existing views adopt the new look without logic changes.

**Files:**
- `public/assets/css/graphtick.css`, `public/assets/js/graphtick.js` (new)
- `app/Views/components/*.php` (19 new)
- `app/Views/layouts/header.php`, `app/Views/layouts/footer.php` (rebuilt)
- `app/helpers.php` (`component()` helper)

**Tests:**
- `php -l` on layouts, helpers, and all components — PASS
- Authenticated shell render (header+footer around content) — no PHP errors; sidebar/topbar/assets present
- HTTP smoke — login 200, `graphtick.css` 200, `graphtick.js` 200

**Notes:**
- "My Tasks" and "Projects" nav items are disabled "Soon" placeholders (modules land in a later phase); "Inbox"→notifications, "Team"→people, "Departments"→departments, "Reports"→reports.
- Dark theme toggles client-side via `data-theme` + localStorage.
- Existing Attendance/Payroll/Leave routes, data, and behavior preserved; no business logic changed.

**Next recommended action:** PM core (Clients, Projects, Tasks).

---

## Phase 0 — Codebase Audit & Docs

**Status:** ✅ Complete (audit delivered; awaiting architectural go-ahead for build phases)

**Completed:**
- Full repository/stack/attendance/database/security audit.
- Recommended architecture + phase-wise roadmap approved.

**Deliverables:**
- `docs/ARCHITECTURE_AUDIT.md`
- `docs/DATABASE_AUDIT.md`
- `docs/IMPLEMENTATION_ROADMAP.md`
- `docs/SECURITY_ASSESSMENT.md`
- `DEVELOPMENT_PROGRESS.md` (this file)

**Next recommended action:** Close out remaining Phase 1 single-record org guards, then begin Phase 2 (design system & app shell).

---

## Phase 1 — Multi-tenant Foundation & Security

**Status:** In progress (foundation implemented; remaining items below)

**Completed features:**
- Tracked, idempotent migration runner (`schema_migrations` + `php scripts/migrate.php`).
- DB-driven RBAC (`permissions`, `role_permissions`) with seeded payroll + people/attendance/schedules/reports/management/users/settings/clients/projects/tasks capabilities.
- Central `Tenant` context (`app/Core/Tenant.php`) with cross-tenant super-admin/developer and org-scoped roles.
- Scoped settings (`organization_settings` table) and scoped `activity()` audit logging.
- Org scoping applied to list/count/aggregate queries across People, Dashboard, Attendance, Reports, Management (departments/holidays/activity), Users, Payroll (index/periods/payments/salaries/review), AttendanceService (`markAbsences`, holiday scan), PayrollService (`structures`).
- New users auto-assigned an organization.
- Bug fixes: `.env` rewrite (missing `=`), null-user error pages, QR download restricted for employees.

**Files modified:**
- `scripts/migrate.php`, `database/migrations/003_payroll_full_columns.php`, `004_tenant_rbac.sql`, `005_tenant_rbac_columns.php`
- `app/Core/Tenant.php` (new), `app/Core/Auth.php`, `app/Core/Permissions.php`, `app/Controllers/BaseController.php`, `app/bootstrap.php`, `app/helpers.php`
- `app/Controllers/{People,Dashboard,Attendance,Report,Management,User,Payroll,Qr,Settings}Controller.php`
- `app/Services/{AttendanceService,PayrollService}.php`, `app/Views/layouts/header.php`

**Database migrations:**
- `schema_migrations` tracking table
- `permissions`, `role_permissions`, `organization_settings` (new)
- `users.organization_id`, `activity_logs.organization_id` (new columns)

**Tests executed:**
- `php scripts/migrate.php` — PASS (idempotent)
- `php scripts/test_payroll_calculator.php` — PASS
- `php -l` on all modified files — PASS
- Permission lookup matrix — PASS
- HTTP smoke: login 200, dashboard→login 302, unknown route 404 renders cleanly

**Known issues / remaining:**
- `GD` extension missing in the active CLI PHP runtime (QR image generation only).
- Single-record org guards still pending on a few mutation actions (people edit/update/archive, attendance edit/update/delete, payroll itemDetail/payslip).
- `categories`, `announcements`, and `attendance_schedules` remain global (no org column).
- No org-switcher UI yet (super-admin can pass `?org_id=` to scope).

**Next recommended action:** Finish remaining single-record org guards, then Phase 2.
