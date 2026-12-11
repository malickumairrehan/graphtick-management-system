# GraphTick — Security Assessment

> Audit-only. Documents current security posture and remediation recommendations.

## Strengths

- **SQL injection** — prepared statements with `PDO::ATTR_EMULATE_PREPARES=false`.
- **Passwords** — `password_hash` / `password_verify`; session regeneration on login.
- **CSRF** — token + enforcement on all POSTs; JSON endpoints verify the token manually.
- **Authorization** — backend role/capability guards (`requireLogin`, `requireRoles`, `requireStaff`, `admin`, `superAdmin`, `can`, `requireCapability`); DB-driven RBAC (Phase 1).
- **Audit** — `activity_logs` for general operations; `payroll_audit_events` for payroll overrides/reversals.
- **Kiosk** — access key + per-token/burst rate limiting.
- **Uploads** — MIME whitelist + size limit via `upload_file()`.
- **Secrets** — `.env` is git-ignored and chmod `0600`.

## Gaps / Recommendations

| # | Finding | Recommendation |
|---|---|---|
| 1 | No login rate-limiting or lockout. | Add per-user/IP throttling + lockout on repeated failures. |
| 2 | No 2FA / remember-me. | Add optional TOTP 2FA; keep session simple. |
| 3 | GET download/export endpoints have no CSRF but are read-only (`reports/export`, `qr/download`, `settings/backup/download`). | Keep read-only; ensure auth guards stay tight. |
| 4 | `.env` holds plaintext DB credentials; `APP_KEY` is a weak dev placeholder. | Rotate `APP_KEY` for production; keep `.env` out of web root. |
| 5 | Settings write path is global-only (`INSERT ... ON DUPLICATE KEY` on `settings`). | Add scoped upsert for `organization_settings`. |
| 6 | No mail abstraction (only `@mail()` for password reset). | Introduce a small mail service for notifications/resets. |
| 7 | `GD` extension not enabled in the active CLI runtime. | Enable `gd` to restore QR image generation. |
| 8 | Some single-record edit/delete org guards still pending. | Add `tenant_where()` guards to remaining mutation actions (Phase 1 close-out). |
| 9 | No automated test suite. | Introduce lightweight smoke tests for auth/scoping/payroll. |

## Production Checklist (pre-deploy)

- [ ] Enable `gd`, `mbstring`, `zip`, `pdo_mysql`.
- [ ] Set strong `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] HTTPS only; move `.env`/backups/logs out of public paths.
- [ ] Run `scripts/migrate.php` (idempotent) after every deploy.
- [ ] Confirm the latest `docs/deployment/*` security checklist is followed.
