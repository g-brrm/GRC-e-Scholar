# Scholar UI Blueprint Implementation Plan

> **For agentic workers:** Follow this plan task by task. Each step uses checkbox syntax for tracking.

**Goal:** Restore Super Admin access to the complete supported scholarship system while preserving Admin Head-only final Renewal and voucher actions.

**Architecture:** Keep existing Livewire components, services, routes, permission gates, and snapshots. Consolidate only canonical navigation and pages; retain compatibility URLs as redirects. Community Service remains deferred because the database has no supporting records or permission model.

**Tech Stack:** Laravel, Livewire, Flux UI, Spatie Permission, Pest.

**Spec:** The latest Scholar UI blueprint supplied in the current task.

## Global Constraints

- Do not delete production data or mutate real application or voucher records during verification.
- Do not change the Gratis QR flow or `AttendanceTerminalService.php`.
- Preserve private Google Drive links, no-store document access, immutable snapshots, audit logs, versioned rules, and historical approvals.
- Enforce one primary role; represent Admin Head and Assistant through `scholarship_position`.
- Head-only final Renewal approval and voucher lifecycle actions must remain blocked for Super Admin and Admin Assistant.
- Defer blueprint features unsupported by the current schema and report them.

## Review Focus

- Stale role or direct grants must not let Super Admin or Assistant perform Head-only actions; test both policy and service boundaries.
- Legacy role aliases and multi-role users must not gain effective access; test role assignment and permission resolution.
- Composite module links must resolve to an authorized canonical page; test route redirects and menus.
- Missing Community Service tables must not produce fabricated counts or records; test the explicit deferred state.
- Dashboard counts and active term labels must use matching, truthful scopes; test expired and absent-term behavior.

---

### Task 1: Restore full authorized Super Admin access

**Files:** `app/Models/User.php`, `app/Services/BulkPermissionService.php`, `database/seeders/RolesAndPermissionsSeeder.php`, forward permission migration, authorization feature tests.

- [ ] Add tests that Super Admin receives every supported module permission except Head-only actions.
- [ ] Add tests that Admin Head retains final Renewal and voucher permissions and Assistant remains blocked.
- [ ] Remove technical-only filtering while preserving one-primary-role validation and Head-only checks.
- [ ] Seed Super Admin module grants and safely repair stale role grants without changing user, scholarship, or voucher records.
- [ ] Run focused authorization tests.

### Task 2: Establish the 17-module navigation and canonical pages

**Files:** `app/Services/NavigationService.php`, `routes/web.php`, relevant Livewire wrapper components and views, sidebar, navigation tests.

- [ ] Assert the exact module labels, one-level grouped navigation, and no child entries for Super Admin.
- [ ] Consolidate User Management, Roles & Permissions, and Attendance Terminals into one page each using existing components.
- [ ] Keep Department terminal access embedded in Departments; keep Fellowship & Caregroup, Devotion, Updating, and Renewal as single sidebar modules.
- [ ] Redirect legacy duplicate routes to the canonical page without removing route names.
- [ ] Keep Community Service explicitly deferred because no model, table, route, or permission exists.
- [ ] Run navigation and route coverage tests.

### Task 3: Scholarship and technical dashboard

**Files:** `app/Livewire/Dashboard.php`, `resources/views/livewire/dashboard.blade.php`, dashboard tests.

- [ ] Show supported scholarship queues and system health together for Super Admin.
- [ ] Make pending cards link to canonical modules with their relevant filters.
- [ ] Use one consistent term scope for counts and show expired terms as completed.
- [ ] Run dashboard, term, and count-scope tests.

### Task 4: Preserve Head-only approval and voucher safety

**Files:** existing review and voucher services/components only where tests show gaps; approval and voucher feature tests.

- [ ] Verify Admin Head-only Renewal approval, voucher issuance, redemption, voiding, and reissue paths.
- [ ] Verify Super Admin and Assistant may open authorized review modules but cannot perform final actions.
- [ ] Preserve readiness, current evidence, snapshot, term, idempotency, private-document, and audit checks.
- [ ] Run focused workflow, document, audit, and Gratis QR regression tests.

### Task 5: Full verification and scope report

- [ ] Run focused tests for module visibility, direct routes, Livewire actions, role rules, terms, and preserved QR behavior.
- [ ] Run the full Pest suite and frontend build.
- [ ] Compare changes to the existing worktree; leave unrelated edits untouched.
- [ ] Report changed files, consolidations, permission changes, preserved rules, tests, deferred features, and remaining issues.
