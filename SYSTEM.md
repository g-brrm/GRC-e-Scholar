# SYSTEM.md — GRC e-Scholar: compressed system map

**Purpose:** read this instead of the repo. One file ≈ 1.5k tokens replaces ~1,167 files.
**For:** any AI assistant (Claude, etc.) or new dev picking up this codebase.
**Last measured:** 2026-12-10, branch `feature/student-modules-caregroup-devotion-grade-slip`.

> This file is a **map**, not a spec. Business rules live in `GOAL.md` (intent),
> `SDD.md` (design contracts), `HANDOFFS.md` (current state). This file describes
> **where code lives and how it fits together**, so nobody has to scan the tree.

---

## 1. What this is

A Laravel + Livewire 4 + Flux UI web app for a church-run **scholarship office**.
Scholars track compliance requirements (gratis duty hours, fellowship, caregroup,
devotion, grade slips), submit **Updating** (midterm/finals) and **Renewal**
applications, and receive enrollment **vouchers**. Attendance is driven by
**QR scanning** from mobile phones acting as terminals. Staff review and approve
through **review queues**. Access is fully permission-driven.

Domains in one line each:

| Domain | What it does |
| --- | --- |
| Attendance | QR scan in/out via terminals; logs, department scoping, print report |
| Gratis duty | Scholar duty shift scheduling + hour accrual toward a required total |
| Fellowship / Caregroup | Scheduled attendance verified by pastor / cell group leader |
| Devotion | Monthly devotion notebook submissions + verification |
| Grade slips | Scholar-submitted grade slip documents, GWA rule check |
| Updating (Midterm/Finals) | Time-boxed application with a requirements checklist |
| Renewal | Semester renewal application, old COR + grade slip uploads, approval |
| Vouchers | Unique, traceable voucher issued after renewal approval |
| Scholarship ops | Rule sets, cycles, attendance sessions, scanner assignments |
| People & access | Users by role, teams, departments, roles, permissions, audit log |
| Imports | Chunked Excel/CSV import (users, rosters, legacy data) |
| Settings | System settings (cached key/value), academic year & semester |

---

## 2. Stack

| Piece | Version |
| --- | --- |
| PHP | `>=8.3 <8.5` |
| Laravel framework | `^13.7` |
| Livewire | `^4.1` (class-based components, `Route::livewire()`) |
| Flux UI | `^2.13` (`<flux:*>` components, Pro too — see `resources/views/flux/`) |
| Fortify | `^1.34` (auth, 2FA, passkeys) |
| spatie/laravel-permission | `^7.4` |
| maatwebsite/excel | `^3.1` |
| mvaliolahi/blaze | `^1.0.2` (page cache; `dont-discover`, wired via `SmartBlazeMiddleware`) |
| Tailwind CSS | `^4` via `@tailwindcss/vite` 4 |
| Vite | `^8` |
| Pest | `^4.7` + `pest-plugin-laravel` |
| DB | MySQL (`DB_CONNECTION=mysql`); queue `database`; filesystem `local` |

No `routes/api.php`. No SPA. Everything is server-rendered Blade + Livewire.

---

## 3. Directory contract (what you will actually open)

```
app/
  Livewire/              72 classes (~54 screens) — one per screen. THIS IS THE UI.
    Concerns/            shared traits (superadmin gate, file upload, filters, modals)
    ReviewQueues/        the six approval queues (shared ReviewQueue base)
    UserManagement/      admin sub-panels
  Services/              business logic (8.3k lines). Components call these, not models.
  Models/                Eloquent (2.9k lines total)
  Support/               static helpers: PermissionMatrix, SystemSettings, ...
  Http/Middleware/       onboarding gate, superadmin scholarship denial, Blaze cache
  Http/Controllers/      only 6 non-Livewire entry points (QR, print, redirects, docs)
  Imports/ Exports/ Jobs/  chunked Excel import pipeline (validated in stages)
  Actions/Fortify/       user creation & password reset
  Enums/ Rules/ Mail/ Notifications/ Contracts/
resources/views/
  livewire/              54 view files, named to match their app/Livewire class
  livewire/review-queues/ queue views
  pages/ components/ partials/ layouts/ portal/ flux/ vendor/
routes/web.php           ALL app routes, 301 lines, permission middleware per route
config/                  app, auth, cache, database, filesystems, fortify, legacy_import,
                         livewire, mail, permission, queue, security, services, session
database/migrations/     79 migrations
database/seeders/        role/permission/per-fixture seeders (see §8)
tests/Feature/           ~70 Pest feature tests — the de-facto regression suite
```

**Conventions**
- One screen = one Livewire class + one Blade view with the same kebab name.
- Livewire class does: authorization, state, validation, calls a Service, dispatches.
- Service does: queries, transactions, rules. Models stay thin (relations/casts/scopes).
- Route-level `permission:` middleware is the primary gate; components re-check for
  row-level access (`hasEffectivePermission`, `AuthorizesStudentAccess`).
- Actions/route names are `kebab` for URLs, `dot.lower` for route names.

---

## 4. Auth, roles, permissions (read this before touching any screen)

**Roles** (`database/seeders/RolesAndPermissionsSeeder.php`):
`superadmin`, `admin`, `department_head`, `cell_group_leader`, `pastor`, `employee`, `student`.

**Permission names** are `group.action` (`attendance.logs.view.all`,
`scholarship.applications.review`, `caregroup.attendance.verify`, ...). ~60 total in
the seeder. They are grouped for UI by `App\Support\PermissionMatrix::groupKey()`
(prefix before the dot).

Key `App\Models\User` members:
- `primaryRoleName(): ?string` — the one role that decides the landing dashboard.
- `hasEffectivePermission(string $p): bool` — permission **plus** admin-position overlay.
- `isSuperAdmin()`, `isScholarshipOperator()`.
- `ADMIN_HEAD_ONLY_PERMISSIONS` — strict list that even superadmin is not granted;
  scholarships operations are deliberately walled off from superadmin.
- Admin positions (`scholarship_position`: head / assistant / null) gate which
  admin permissions apply — see `ADMIN_POSITION_REQUIRED_PERMISSION_PREFIXES`.

**Post-login routing** — `app/Http/Controllers/Portal/DashboardRedirectController.php`:
student → `student.dashboard`; employee → `employee.dashboard`; admin with
scholarship dashboard access → `scholarship.dashboard`; anyone with
`admin.panel.access` → `dashboard.admin`; cell group leader → caregroup queue;
pastor → renewal queue; otherwise `403`.

**Middleware** (`bootstrap/app.php`):
- `onboarding` / `EnsureOnboardingComplete` — appended to the whole `web` group in
  **every** environment; short-circuits for guests, `/onboarding`, `/logout`.
- `deny.superadmin.scholarship` — blocks superadmin from scholarship writes.
- `role`, `permission`, `role_or_permission` — spatie aliases.
- `DisableBrowserCache` + trusted proxies — `local` only.
- `SmartBlazeMiddleware` — full-page cache, gated by env `BLAZE_ENABLED`; always
  bypassed in `local`.

**Navigation** — `App\Services\NavigationService::menuFor(User)`. 1,182 lines, the
biggest file in the repo: it has four menu shapes (superadmin, scholarship operator,
student, employee, cell leader, pastor, unpositioned admin) plus a legacy menu tree.
Menu items declare `route` + `routes[]` + `can` (permission OR-array) + `roles`.
**Only open it if you are changing navigation.** Do not read it to "understand" a screen.

---

## 5. Data model map

Grouped by domain. Migrations are in `database/migrations/`; every model is
`app/Models/*`.

**Identity & access**
`User` (users; code, role, scholarship_position, onboarding flags, 2FA),
`Team` + `TeamMembership` (superadmin team roster), `Department` +
`DepartmentEmployeeAssignment`, `AuditLog`, `SystemSetting`, `EmailOtp`, `QrToken`.

**Academic & scholarship core**
`AcademicTerm` (year + semester), `ScholarshipCycle`, `ScholarshipRuleSet`
(requirement thresholds: `gratis_required_hours`, `fellowship_required_count`,
`caregroup_required_count`, `devotion_required_months`, `maximum_gwa`),
`ScholarshipOverrideDecision`.

**Attendance**
`AttendanceLog` (scan in/out, department scoped), `ScholarshipAttendanceSession`,
`ScholarshipSessionAttendance`, `ScholarshipSessionScanner`,
`ScholarshipScannerAssignment`.

**Compliance records**
`GratisHour`, `FellowshipSchedule` / `FellowshipAttendance`,
`Caregroup` / `CaregroupAttendance`, `DevotionNotebook` / `DevotionVerification`,
`GradeSlipSubmission`.

**Applications & lifecycle**
`UpdatingApplication`, `RenewalRequest`, `RenewalDocument`, `RenewalWindow`,
`ScholarshipVoucher`.

**Duty**
`StudentDutyAssignment`, `StudentDutyBatch`, `EmployeeDutySchedule`.

**Import pipeline**
`ImportSession` → `ImportChunk` → `ImportError` (chunked, resumable,
`ProcessImportChunk` job, `RecoverStaleImportChunks` command).

Rule of thumb: any threshold that a client might argue about lives in
`ScholarshipRuleSet` or `SystemSetting` — never hardcoded in a component.

---

## 6. Service layer — who owns what

| Need to change... | Open |
| --- | --- |
| Requirement progress / compliance math | `StudentComplianceService` (1,038 lines — biggest logic file) |
| Application readiness & submission | `ScholarshipApplicationService`, `ScholarshipApplicationReadinessService` |
| Review decisions, queue behavior | `ScholarshipReviewService`, `ReviewQueueService` |
| QR scanning, terminal validation | `AttendanceTerminalService`, `ScholarshipAttendanceService` |
| Manual attendance override | `AttendanceOverrideService`, `SecurityAuditService` |
| Duty shift scheduling | `DutyScheduleService`, `StudentDutyAssignmentService` |
| Vouchers | `ScholarshipVoucherService` |
| Devotion verification | `DevotionVerificationService` |
| Departments / teams / roles bulk edit | `DepartmentDirectory`, `BulkPermissionService`, `PrimaryRoleService` |
| Excel/CSV import | `ChunkedImportService`, `ImportValidationService`, `RoleUserImportService`, `TeamRosterImportService`, `ImportTemplateService` |
| Legacy data migration | `Legacy/LegacyDataImporter` + `config/legacy_import.php` + `legacy:import` command |
| Private document storage (local or Drive) | `PrivateDocumentStorage` contract; `FilesystemPrivateDocumentStorage`, `GoogleDrivePrivateDocumentStorage` |
| Menu | `NavigationService` (see warning above) |

**Document storage:** renewal grade slip / old COR files are private, served through
`ScholarshipDocumentController` (`scholarship.documents.file`,
`type` ∈ grade-slip | devotion-notebook | renewal-document). Driver chosen by
`GOOGLE_DRIVE_ENABLED` (env keys in `.env.example`) — keep Hostinger free of durable
uploads; Drive holds the copies.

---

## 7. Review queues

All six extend `app/Livewire/ReviewQueues/ReviewQueue.php`, which owns list state,
filters, bulk selection and the approve/reject action shape.

| Component | Route | Permission |
| --- | --- | --- |
| `FellowshipAttendanceQueue` | `admin.queues.fellowship-attendance` | `requirements.verify.group` / `...pastoral` |
| `CaregroupAttendanceQueue` | `admin.queues.caregroup-attendance` | `caregroup.attendance.verify` |
| `DevotionNotebookQueue` | `admin.queues.devotion-notebooks` | `devotion.notebooks.review` |
| `GradeSlipQueue` | `admin.queues.grade-slips` | `grade.slips.verify` |
| `RenewalApprovalQueue` | `admin.queues.renewal-approvals` | `renewal.requests.review/approve` |
| `UpdatingApprovalQueue` | `admin.queues.updating-approvals` | `scholarship.applications.review/approve` |

Several `?panel=` query params are **in-page tabs** (`?panel=periods`,
`?panel=history`, `?panel=duty-assignments`), not separate routes. Old routes are
kept as `Route::redirect` shims — do not duplicate components for them.

---

## 8. Commands

```bash
composer setup        # install, .env, key, migrate, npm install, vite build
composer dev          # serve + queue:listen + vite, concurrently
composer test         # config:clear, pint --test, artisan test
composer lint         # pint --parallel
php artisan test --filter=Scholarship   # focused Pest runs
php artisan optimize:clear && php artisan view:clear   # after Blade/Livewire changes
php artisan db:seed --class=RoleAccountsSeeder         # local/test only
```

Local role fixtures (see `README.md`): `role.superadmin@grc-attendance.local`,
`role.admin@…`, `role.department-head@…`, `role.cell-group-leader@…`,
`role.pastor@…`, `role.employee@…`, `role.student@…` — generated passwords, printed
once by `RoleAccountsSeeder`, never committed. Other seeders: `RolesAndPermissions`,
`DefaultSuperAdmin`, `Department`, `InitializeSuperAdminTeam`, `DummyData`,
`PresentationDemo`, `BrowserUatScholarship`.

Login hardening lives in `config/security.php` (5 attempts / 15 min lockout) and
`LoginSecurityService`; OTP policy (10 min, 3 attempts) in the same config.

---

## 9. Tests

`tests/Feature/` is the safety net — ~70 Pest files, one per module or hardening pass.
They are *behavioral*, not unit: they boot Livewire components and assert rendered
state + DB.

Start here when touching...

| Area | Test files |
| --- | --- |
| Roles / permissions / access walls | `RoleArchitectureTest`, `AdminPermissionMatrixTest`, `RolesPermissionsModuleTest`, `RestrictedAdminAccessTest`, `RenewalRoleMatrixTest`, `ScholarshipRolesAccessTest`, `SuperAdminModulesAccessTest` |
| Scholarship workflow | `ScholarshipApplicationWorkflowTest`, `ScholarshipReviewWorkflowTest`, `ScholarshipVoucherLifecycleTest`, `ScholarshipRulesTest`, `ScholarshipOperationsFinalizationTest` |
| Attendance & terminals | `AttendanceModuleControlsTest`, `PhaseFourAttendanceParityTest`, `ScholarshipSessionAttendanceTest`, `EmployeeDutySchedulingTest` |
| Student portal | `StudentPortalWorkflowTest`, `StudentComplianceRegressionTest`, `StudentUpdatingTest`, `DevotionVerificationTest` |
| UI presentation contracts | `ScholarUiBlueprintTest`, `ModalPresentationTest`, `InstantModalPayloadSaveTest`, `AdminTablePresentationTest` |
| Security | `AuthSecurityHardeningTest`, `ScholarshipSecurityTest`, `PrivateRenewalDocumentsTest` |
| Performance | `ScholarshipPerformanceBenchmarkTest` |

Known limitation recorded in `HANDOFFS.md`: the **full** suite can die on
`zipstream-php` memory exhaustion at PHP's 128 MB limit (Excel export path). Run
focused suites, or raise the limit deliberately — don't paper over it.

---

## 10. Gotchas that cost real time

1. `bootstrap/app.php` defines a **global `iconv()` polyfill** (bacon/qr needs it;
   Hostinger lacks ext-iconv). Do not remove it.
2. Onboarding gate is global — a new authenticated route will redirect to the wizard
   unless the user is onboarded. Tests must set the onboarding flag on factories.
3. Superadmin is *excluded* from scholarship operations by design
   (`DenySuperAdminScholarshipOperations`, `User::ADMIN_HEAD_ONLY_PERMISSIONS`).
   "Superadmin can do everything" is false here — verify before assuming.
4. `admin` role's menu depends on `scholarship_position`; `null` yields the flat
   management menu. Changing menus means editing `NavigationService` **and**
   checking `ScholarshipOperationsNavigationTest` / `...ComplianceSidebarParityTest`.
5. Flux Pro components live in `resources/views/flux/` — editing them changes the UI
   globally.
6. Livewire 4 + `Route::livewire()`: components are class-based; use `wire:` +
   `#[Locked]`/`#[Validate]` attributes as the existing components do.
7. Blade filenames use emojis in `resources/views/pages/settings/` (⚡ prefixed).
   Quote paths in shell.
8. `App\Support\SystemSettings` caches reads (`system_setting:*`). After changing a
   setting out-of-band, clear cache or use the setter.
9. Blaze page cache can serve stale HTML in staging — bypass/clear before debugging a
   "not updating" UI bug.
10. There is no API. Integrations are server-side only (Google Drive, mail).

---

## 11. How to spend the fewest tokens on a task

1. Read **this file**.
2. Read the one route line in `routes/web.php` → gives you the Livewire class.
3. Read that Livewire class (state + action names) → tells you which Service.
4. Read only that Service + the models it touches.
5. Grep a test by module name (`tests/Feature/*Module*`) before editing.

Skip: `NavigationService`, `resources/views/flux/`, `vendor/`, `node_modules/`,
`storage/`, seeder bodies, and the full migration history — unless the task is
literally about them.

Prompt template worth reusing:

> Repo map is in `SYSTEM.md`. Only read files it points at for this task.
> Task: <one sentence>. Verify with: `php artisan test --filter=<Module>`.

---

## 12. Detailed appendix — routes, roles, flows, ops

Everything below is measured from the tree on 2026-12-11: 72 Livewire classes,
125 Blade views, 79 migrations, 175 PHP files under `app/`, 8,825 service lines,
2,925 model lines, 81 Pest test files, `routes/web.php` = 301 lines.

### 12.1 Route map by audience

**Public / auth**

- `/` → redirect to `/login`.
- Fortify routes handle login, 2FA, passkeys, password reset, email verification.
- `onboarding` (auth) — password, email, OTP steps.
- `dashboard` — `DashboardRedirectController`, the single post-login fork.

**Admin / staff shell** (all in the `auth` + `verified` group, each route gated
by `permission:` middleware)

| Purpose | Route name | Component / action | Permission gate |
| --- | --- | --- | --- |
| Admin dashboard | `dashboard.admin` | `Dashboard` | `admin.panel.access` |
| Activity logs | `admin.activity-logs` | `ActivityLogs` | `audit.logs.view` |
| System settings | `system-settings` | `SystemSettings` | `system_settings.manage` |
| Academic term | `academic-year-semester` | `AcademicYearSemester` | `academic_terms.manage` |
| Departments | `departments` | `Departments` | `departments.manage` or `attendance.terminal.assign.department` |
| Teams | `teams` | `Teams` | `teams.manage` |
| Administrators | `administrators` | `Administrators` | `users.admins.manage` |
| User access | `user-access` | `UserAccess` | `user_access.manage` |
| Roles/permissions | `roles-permissions` | `RolesPermissions` | `roles.manage` or `permissions.manage` |
| Students / employees / leaders / pastors | `students`, `employees`, `cell-group-leaders`, `pastors` | matching Livewire class | matching `users.*.manage` |
| Attendance terminals | `attendance-terminals`, `attendance-terminal`, `scholarship.attendance.station` | `AttendanceTerminals` / `AttendanceTerminal` | `attendance_terminal.manage` or `attendance.terminal.use` |
| Attendance logs + print | `attendance-logs`, `attendance-logs.print` | `AttendanceLogs`, print controller | `attendance_logs.manage` or view permissions |
| Duty schedules | `duty-schedules` | `DutySchedules` | `renewal.window.manage`, `portal.employee.access`, or `duty.schedules.manage.department` |
| Community service | `community-service` | `CommunityService` | `scholarship.scholars.view` |
| User management hub | `user-management` | `UserManagement` | admin/employee/user-access permissions |

**Scholarship operations**

| Purpose | Route name | Component | Permission gate |
| --- | --- | --- | --- |
| Scholarship dashboard | `scholarship.dashboard` | `ScholarshipDashboard` | `scholarship.dashboard.access` |
| Scholars roster | `scholarship.scholars` | `ScholarshipScholars` | `scholarship.scholars.view` |
| Attendance station | `scholarship.attendance.terminal` | `ScholarshipAttendanceTerminal` | `scholarship.attendance.scan` |
| Vouchers | `scholarship.vouchers` | `ScholarshipVouchers` | `renewal.requests.review` or `.approve` |
| Fellowship + caregroup unified | `admin.fellowship-caregroup` | `FellowshipCaregroup` | any of structure/schedule/attendance/verify/scanner permissions |
| Devotion notebook queue | `admin.queues.devotion-notebooks` | `DevotionNotebookQueue` | `devotion.notebooks.review` |
| Renewal approval queue | `admin.queues.renewal-approvals` | `RenewalApprovalQueue` | `renewal.requests.review` or `.approve` |
| Updating approval queue | `admin.queues.updating-approvals` | `UpdatingApprovalQueue` | `scholarship.applications.review` or `.approve` |

Legacy URLs are `Route::redirect` shims into the unified screens — do **not**
recreate components for them. Examples:

- `admin/renewal-windows` → `admin/queues/renewal-approvals?panel=periods`
- `admin/renewal-requests` → `.../renewal-approvals?panel=history`
- `admin/grade-slips` and `admin/queues/grade-slips` → `.../renewal-approvals?panel=grade-slips`
- `admin/scholarship-periods` → `.../updating-approvals?panel=periods`
- `admin/fellowship-schedules`, `admin/caregroup-attendance`, `admin/queues/fellowship-attendance`, `admin/queues/caregroup-attendance` → `admin/fellowship-caregroup#attendance-records`
- `admin/gratis-hours` → `duty-schedules?panel=attendance-records`
- `duty-assignments` → `duty-schedules?panel=duty-assignments`
- `admin/queues/advance-duty` → `duty-schedules#advance-duty-requests`
- `roles`, `permissions`, `department-terminal-access` → their consolidated screens.

**Student and employee portals** (role + portal permission on every route)

- Student: `student.dashboard`, `student.qr-code`, `student.attendance`,
  `student/fellowships`, `student/gratis-hours`, `student/renewal`,
  `student/vouchers`, `student/updating`, `student/caregroup`,
  `student/devotion-notebook`, `student/grade-slip`.
- Employee: `employee.dashboard`, `employee.attendance`.
- `portal/student/*` and `portal/employee/*` are compatibility aliases pointing
  at the same components; keep both names working.

**Document and QR controllers**

- `scholarship.documents.file` — private document streaming; `type` is
  `grade-slip | devotion-notebook | renewal-document`.
- `profile.qr-code`, `users.qr.show`, `users.qr.download` — signed QR images.
- `attendance-logs.print` — printable attendance report.

### 12.2 Role → permission matrix (source of truth)

From `database/seeders/RolesAndPermissionsSeeder.php`:

| Role | Grant |
| --- | --- |
| `superadmin` | every permission **except** `User::ADMIN_HEAD_ONLY_PERMISSIONS` |
| `admin` | full scholarship operations set (applications, renewal, vouchers, compliance, verification, scanners, attendance sessions, dashboard/scholars, documents, users, teams, terms, departments, logs) |
| `department_head` | `admin.panel.access`, profile, own QR, department QR, department attendance logs, terminal use/assignment, `duty.schedules.manage.department` |
| `cell_group_leader` | profile, own QR, `requirements.verify.group`, `scholar.compliance.view.department`, `devotion.notebooks.review`, `caregroup.attendance.verify`, `scholarship.attendance.scan` |
| `pastor` | profile, QR, department logs/reports, `requirements.verify.pastoral`, `scholar.compliance.view.department`, `renewal.requests.review`, `devotion.notebooks.review`, fellowship schedule/scanner management, attendance scan |
| `employee` | profile, own QR, `portal.employee.access`, `scholarship.attendance.scan` |
| `student` | profile, own QR, `portal.student.access` |

`User::ADMIN_HEAD_ONLY_PERMISSIONS` is a hard wall: even superadmin does not get
those permissions. `User::hasEffectivePermission()` adds the admin-position
overlay on top of spatie permissions. Always use it in components instead of
`can()` when behavior differs by `scholarship_position`.

### 12.3 Review queue anatomy

All queues extend `app/Livewire/ReviewQueues/ReviewQueue.php`. The base class
owns: search, status/readiness/term filters, pagination (15/page), single-item
review modal, bulk selection (manual or filtered), bulk approval in chunks of
25, rejection reason validation, and the approve/reject result shape.

Subclasses only declare:

- `accessPermissions()` — any-of permission gate.
- `approveUpdateData($item)` / `rejectUpdateData($item)` — the field writes.
- `rejectReasonRequirement()` and toast messages.
- `approvePermissions()` / `rejectPermissions()` where approve and reject differ.

Business decisions live in `ScholarshipReviewService`:
`approveUpdating`, `approveRenewal`, `bulkApproveUpdating`,
`bulkApproveRenewal`, `reject`, `assertRenewalReadyForFinalization`.
`ReviewQueueService` owns the pending queries and group scope (cell leader /
pastor see only their group). `BULK_APPROVAL_CHUNK_SIZE = 25` is intentional;
do not raise it casually on shared hosting.

In-page tabs are query params, not routes: `?panel=periods`, `?panel=history`,
`?panel=grade-slips`, `?panel=attendance-records`, `?panel=duty-assignments`.
Anchors (`#attendance-records`, `#advance-duty-requests`) are part of the
public contract used by redirects.

### 12.4 Data flows worth knowing

**Student QR attendance**

1. `AttendanceTerminal` / `ScholarshipAttendanceTerminal` scans a user code.
2. `AttendanceTerminalService::lookupUser()` normalises the code, finds the user,
   and checks recorder scope (`assertRecorderCanRecord`).
3. `recordByEntry()` writes / toggles the daily `AttendanceLog` directly in a
   transaction (time-in, time-out, duplicate-scan guard, term scoping).
   Scholarship session scans are a separate path through
   `ScholarshipAttendanceService` / `ScholarshipAttendanceTerminal`.
4. Manual corrections go through `AttendanceOverrideService` +
   `SecurityAuditService` (audited, never silent).

**Grade slip**

1. Student uploads in `StudentGradeSlip`; file is stored on the **local private
   disk** (`grade-slips/{term}/{user}`) and a `GradeSlipSubmission` row is
   created with `status = pending`. Renewal documents are the ones that go
   through the `PrivateDocumentStorage` contract (filesystem or Google Drive).
2. `GradeSlipQueue` reviews it; approval writes `verified_*` fields and the
   compliance service picks it up; rejection stores `notes`.
3. Access to the file is only through `ScholarshipDocumentController`
   (`scholarship.documents.file`), which checks owner or review permission and
   audits every view.

**Renewal**

1. `RenewalWindow` opens; student submits `RenewalRequest` + `RenewalDocument`
   (old COR, grade slip).
2. `ScholarshipApplicationReadinessService` computes completeness.
3. `RenewalApprovalQueue` (panels: periods, history, grade-slips) reviews and
   approves/rejects; bulk approval is chunked.
4. Approval unlocks `ScholarshipVoucherService::issueFor()` — the code is
   returned once, stored as hash + ciphertext, status `issued`; redemption is
   `redeem()` with unique-constraint retries (5 attempts).

**Updating (midterm/finals)**

`StudentUpdating` → readiness/checklist → `UpdatingApprovalQueue` →
`ScholarshipReviewService::approveUpdating`. Time-boxed by `ScholarshipCycle`.

**Compliance math**

`StudentComplianceService` (largest logic file) reads thresholds from
`ScholarshipRuleSet` (`gratis_required_hours`, `fellowship_required_count`,
`caregroup_required_count`, `devotion_required_months`, `maximum_gwa`) and
returns per-requirement progress consumed by the student dashboard, readiness
service, and review queues. Never hardcode a threshold in a component.

**Import pipeline**

`ImportSession → ImportChunk → ImportError`; `ProcessImportChunk` job processes
each chunk; `import:recover-stale-chunks` recovers chunks stuck in `processing`;
`ChunkedImportService` + `ImportValidationService` validate in stages;
`RoleUserRowsImport` and the template exports provide the Excel/CSV shape.
`legacy:import {module} [--path=]` imports JSON exports into fresh installs
(modules: `roles_permissions`, `departments`, `academic_terms`, `users`,
`system_settings`, `attendance_logs`).

### 12.5 Config, env and storage

| Config | Owns |
| --- | --- |
| `config/security.php` | login attempts/lockout, OTP policy, password rules, session hardening, 2FA |
| `config/legacy_import.php` | legacy JSON directory + file names |
| `config/services.php` | Google Drive credentials / mail providers |
| `config/queue.php` | database queue connection, job retries |
| `config/livewire.php` | Livewire 4 defaults |
| `config/permission.php` | spatie tables/cache |
| `.env` / `.env.example` | DB, mail, `GOOGLE_DRIVE_ENABLED`, `BLAZE_ENABLED`, drive keys |

Private uploads are **never public**: the `PrivateDocumentStorage` contract picks
`FilesystemPrivateDocumentStorage` or `GoogleDrivePrivateDocumentStorage` by
`GOOGLE_DRIVE_ENABLED`. Keep Hostinger free of durable uploads; Drive holds the
copies and the app streams them through the controller.

### 12.6 Commands and scheduler

| Command | Purpose |
| --- | --- |
| `legacy:import` | import legacy JSON modules into a fresh database |
| `import:recover-stale-chunks` | reset chunks stuck in `processing` after a worker crash |
| `php artisan test --filter=...` | focused Pest runs (the normal verification loop) |

Scheduler (`routes/console.php`): `AcademicTerm::expirePastTerms()` daily.
Everything else is request-driven. There is no cron requirement beyond
`schedule:run` and a queue worker for `ProcessImportChunk`.

### 12.7 Adding a screen — the checklist

1. Add `app/Livewire/<Area>/<Screen>.php` + `resources/views/livewire/<area>/<screen>.blade.php` (same kebab name).
2. Add the route in `routes/web.php` with a `permission:` middleware and a
   `name()`; if the area is consolidated, add a query-param panel instead of a
   new top-level route.
3. Add the menu entry in `NavigationService` **only** if the screen must appear
   in navigation, and update the matching navigation test.
4. Put writes in a service (`app/Services/*`), keep the component thin.
5. Add a feature test in `tests/Feature/` that boots the component and asserts
   DB + rendered state.
6. If the screen needs a new permission: add it to the seeder catalog, the role
   matrix, and `PermissionMatrix` grouping; then re-seed.

### 12.8 Additional failure modes

- **Role drift**: permissions are seeded, but production may have edited roles.
  Check `roles-permissions` (or `php artisan tinker`) before blaming code.
- **Onboarding gate**: any new `auth` route redirects to onboarding until
  `onboarding_completed_at` is set. Tests must set the flag on factories.
- **Superadmin wall**: `deny.superadmin.scholarship` blocks superadmin writes to
  scholarship operations. A 403 here is by design.
- **Blaze page cache**: can serve stale HTML in staging; clear before debugging.
- **Voucher collision**: issuance retries on unique violation 5 times, then
  throws. A failure here means bad randomness/DB state, not a UI bug.
- **Bulk approval**: chunked at 25 and re-checks permission on each chunk; a
  partial result is normal and is reported in `bulkResult`.
- **Document storage**: if Drive is enabled but credentials are missing, private
  document writes fail. Check `GOOGLE_DRIVE_ENABLED` + `config/services.php`.
- **Attendance scope**: recruiters/pastors see only their group; an empty queue
  may be correct scoping, not a bug.

---

Built by Ian — https://ian-gabriel-tongol-bestplayerones-projects.vercel.app/
