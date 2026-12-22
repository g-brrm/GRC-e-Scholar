# GRC e-Scholar — Superadmin Module Audit

Re-audit date: 2026-12-12

## Scope and confidence

This audit covers the current Superadmin sidebar, every route behind it, direct technical/admin routes, Livewire action bindings, cross-module handoffs, authorization, empty/loading/error states, and legacy redirects.

Verified from:

- `routes/web.php`
- `app/Services/NavigationService.php`
- active Livewire classes and Blade views
- focused Pest feature tests
- route-list output and static `wire:*` binding inspection

The audit is source- and test-verified. A live browser click-through was not available in this environment because Chrome had no connected tab. UI findings marked “visual” still need browser verification.

## Executive result

- The current Superadmin sidebar now has **18 canonical links**, organized into six task-based groups: Overview, People & Access, Attendance & Duty, Fellowship & Compliance, Scholarship Workflow, and System Setup & Audit.
- Active canonical views have matching Livewire handlers for the direct `wire:click` and `wire:submit` actions inspected. Alpine-only controls such as sidebar branches, modal toggles, and clipboard copy are intentional client-side actions.
- The highest-risk issue is an authorization contradiction: individual Renewal approval is blocked for Superadmin, while the Renewal bulk path and the service layer allow it. Voucher issuance/voiding has the same policy inconsistency.
- Several old routes redirect with `?panel=...` or a URL hash that the target component does not render or consume. Those links land on a page, but not on the requested module/state.
- Community Service is a real route and sidebar item but remains a placeholder with no data/actions.
- The full Fellowship/Caregroup review table is not reachable from the canonical page because it is mounted with `schedulesOnly=true` everywhere it is currently used.

Status terms:

- **Connected** — route, component, persistence, and visible actions have a current handoff.
- **Partial** — core actions work, but an important state, route alias, or downstream handoff is missing.
- **Static / placeholder** — visible surface exists without functional data/actions.
- **Policy mismatch** — the action is wired, but authorization behavior differs between UI, Livewire, and service layers.

## Latest audit handoff

- **P0:** Renewal approval authorization is inconsistent between individual approval, bulk approval, and the service layer.
- **P1:** Legacy `panel`/hash redirects, full Fellowship/Caregroup review access, Community Service, Attendance-to-Gratis handoff, and caregroup membership validation still need correction.
- **Verified:** Focused Superadmin suite passed with **34 tests and 253 assertions**.
- **Verified:** The grouped-navigation verification passed with **60 tests and 477 assertions**; Blade cache, PHP syntax, and the diff check also passed.
- **Verified:** No unresolved direct Livewire handler was found in the active Superadmin views.
- **Scope note:** The navigation taxonomy was updated after this audit: canonical links are now grouped by task, and Superadmin-only System Settings and Activity Logs are visible in the final sidebar group. Module connection/status findings below are unchanged.
- **Verification limit:** Browser click-through remains unverified because no connected Chrome tab was available.

## Canonical Superadmin navigation

| Group | Sidebar link | Canonical route |
| --- | --- | --- |
| Overview | Dashboard | `dashboard.admin` |
| People & Access | Scholars | `scholarship.scholars` |
| People & Access | Teams | `teams` |
| People & Access | User Management | `user-management` |
| People & Access | Roles & Permissions | `roles-permissions` |
| Attendance & Duty | Attendance Terminals | `attendance-terminals` |
| Attendance & Duty | Attendance Logs | `attendance-logs` |
| Attendance & Duty | Gratis Duty | `duty-schedules` |
| Fellowship & Compliance | Fellowship | `admin.fellowship-caregroup` |
| Fellowship & Compliance | Devotion | `admin.queues.devotion-notebooks` |
| Fellowship & Compliance | Community Service | `community-service` |
| Scholarship Workflow | Updating | `admin.queues.updating-approvals` |
| Scholarship Workflow | Renewal | `admin.queues.renewal-approvals` |
| Scholarship Workflow | Vouchers | `scholarship.vouchers` |
| System Setup & Audit | Departments | `departments` |
| System Setup & Audit | Academic Year & Semester | `academic-year-semester` |
| System Setup & Audit | System Settings | `system-settings` |
| System Setup & Audit | Activity Logs | `admin.activity-logs` |

`System Settings` and `Activity Logs` are Superadmin-only sidebar links. Scholarship-position admins retain their existing rules-only direct access to `system-settings`, but do not receive the technical links in their menu.

## Per-module audit

| Module | Current connection | Status |
| --- | --- | --- |
| Dashboard | Loads users, attendance counts, trend series, recent activity, and academic-term filters from the database. Links route to logs, scholars, attendance station, Fellowship, scholarship dashboard, and academic terms. | Connected; “Live” labels are not real-time status indicators. |
| Scholars | Search/filter, bulk status, CSV export, view/edit, attendance correction, and password reset are backed by `ScholarshipScholars`. | Connected |
| Teams | CRUD, import/template download, member assignment, role changes, removal, filters, pagination, and protected system-team behavior are wired. | Connected |
| Departments | CRUD, head assignment, bulk delete, filters, and terminal-access modal are wired. Current route/component access accepts `departments.manage` or `attendance.terminal.assign.department` (`routes/web.php:113-115`, `app/Livewire/Departments.php:73-78`). | Connected; previous permission mismatch is resolved. |
| Gratis Duty | `DutySchedules` handles schedules, assignments, advance-duty approval/rejection, gratis verification, and student tracking. Legacy aliases do not reliably select the intended panel, and terminal clocking is not converted into `GratisHour` records. | Partial |
| Fellowship / Caregroup | Structure management, pastor assignment, caregroup CRUD, and leader/scholar assignment persist correctly. The embedded attendance table is forced to schedule-only mode (`resources/views/livewire/fellowship-caregroup.blade.php:32-35`), so Fellowship/Caregroup attendance review and context filters are not available from the canonical page. | Partial |
| Attendance Terminals | Launcher links reach the Gratis and Scholarship terminals. Staff access, scanner assignment/revocation, and terminal permissions are backed by Livewire actions. | Connected; separate from Gratis-hour accounting. |
| Attendance Logs | Filters, term/date ranges, polling, CSV export, selected export, print route, and empty/notice states are wired. | Connected |
| Devotion | `DevotionNotebookQueue` supports review, bulk approve/reject, monthly requirements, and download actions. | Connected |
| Community Service | Route and menu item exist, but the component only checks access and renders an unavailable message. There are no public mutation/query actions (`app/Livewire/CommunityService.php:11-23`, `resources/views/livewire/community-service.blade.php:1-10`). | Static / placeholder |
| Updating | Queue search/filter/review/reject/approve/bulk flows are wired. The canonical Manage Periods link goes to `AcademicYearSemester` with a supported `tab`; the old `panel=periods` redirect is broken. | Connected core; alias gap |
| Renewal | Pending/history views, review modal, document verification, rejection, readiness checks, and bulk actions exist. Individual Superadmin approval is blocked, but the bulk path and service layer allow it. Several legacy panel redirects also target unrendered state. | Partial + policy mismatch |
| Vouchers | Listing, filters, export, renewal-queue link, and bulk void flow are wired. Superadmin void/issuance authority differs from the head-only permission model. | Connected core + policy mismatch |
| Academic Year & Semester | Academic terms, Updating Periods & Rules, and Renewal Windows are combined in one component. `tab=updating-periods` and `tab=renewal-windows` are consumed and rendered (`app/Livewire/AcademicYearSemester.php:68-83`, `resources/views/livewire/academic-year-semester.blade.php:303-541`). | Connected |
| User Management | Consolidates `UserAccess`; Add User and Import Users dispatch events received by the embedded component (`resources/views/livewire/user-management.blade.php:11-44`, `app/Livewire/UserAccess.php:418-426`, `:752-762`). Per-user Edit Access is removed. Account edit fields are role-aware: Scholar department shows Scholarship Position; Pastor/Cell Group Leader shows Partner Church and hides Department. | Connected |
| Roles & Permissions | Combined page mounts Roles and Permission Catalog children. Role CRUD, permission assignment, group selection, and protected legacy-role behavior are backed by Livewire. | Connected |

## Highest-priority findings

### P0 — Renewal approval authorization is inconsistent

The code declares `renewal.requests.approve` and `vouchers.manage` as Admin Head-only (`app/Models/User.php:36-39`). The Superadmin role intentionally excludes them (`database/seeders/RolesAndPermissionsSeeder.php:99-103`), and the individual Renewal `approve()` handler requires the missing permission (`app/Livewire/ReviewQueues/RenewalApprovalQueue.php:142-150`). The focused access test confirms that direct approval returns 403.

But:

- the Renewal review Blade shows an Approve button for Superadmin (`resources/views/livewire/review-queues/renewal-approval-queue.blade.php:315-318`, with the confirmation action at `:574-589`);
- `ReviewQueue::canBulkApprove()` explicitly grants Superadmin renewal bulk approval (`app/Livewire/ReviewQueues/ReviewQueue.php:818-831`);
- `ScholarshipReviewService::ensureRenewalApprovalAccess()` allows Superadmin (`app/Services/ScholarshipReviewService.php:273-280`);
- `ScholarshipVoucherService::ensureIssuanceAccess()` allows Superadmin to issue and void vouchers (`app/Services/ScholarshipVoucherService.php:173-180`); and
- `tests/Feature/SuperAdminBulkActionsTest.php:60-129` currently asserts that Superadmin bulk renewal approval succeeds.

Result: the individual button is a blocked action, while bulk approval and service-level finalization work. This is both a UX defect and an authorization-policy defect. Decide whether Superadmin is allowed to perform final approval; then make the UI, Livewire gates, bulk path, voucher service, and tests use the same rule.

### P1 — Legacy panel redirects do not open their requested module/state

The redirect targets are defined in `routes/web.php:171-229`, but the target state is not consistently rendered:

| Source route | Current target | Problem |
| --- | --- | --- |
| `admin/renewal-windows` | Renewal queue `?panel=periods` | `RenewalApprovalQueue` sets `showSupportingModuleModal`, but its Blade view never reads it. |
| `admin/renewal-requests` | Renewal queue `?panel=history` | `viewMode` remains `pending`; the query only sets an invisible supporting state. |
| `admin/grade-slips` / `admin/queues/grade-slips` | Renewal queue `?panel=grade-slips` | No visible Grade Slip module is mounted in the target view. |
| `admin/scholarship-periods` | Updating queue `?panel=periods` | `showPeriodsModal` is set in the class but never rendered in the Blade view. |
| `admin/queues/advance-duty` | Duty schedules `#advance-duty-requests` | URL fragments are not sent to Livewire/PHP, and the target view has no matching anchor. |
| `duty-assignments` | Duty schedules `?panel=duty-assignments` | `DutySchedules::mount()` only handles `panel=advance-duty`; this query is ignored. |
| `admin/gratis-hours` | Duty schedules `?panel=attendance-records` | No matching query handling or anchor exists in the target component. |

The canonical `AcademicYearSemester` tabs and the primary queue pages work; the broken paths are the retained legacy/technical aliases. They should either redirect directly to the canonical route with supported parameters or be retired.

### P1 — Full Fellowship/Caregroup review is unreachable

`AttendanceReviewTable` supports `all`, `fellowship`, `caregroup`, and `schedule` contexts, but `FellowshipCaregroup` mounts it with `schedulesOnly=true`. In that mode, the child forces `context='schedule'` and returns before enabling the other contexts (`app/Livewire/AttendanceReviewTable.php:141-164`). A repository search found no other active mount of this table.

The result is that the canonical Fellowship page can manage schedules and structure, but it cannot show or verify Fellowship/Caregroup attendance records, even though the page header describes “attendance verification, sessions, and scanners.”

### P1 — Community Service is a visible placeholder

The sidebar and route expose Community Service, but the component has no query, persistence model, action, form, or queue. The view explicitly says tracking is unavailable. Either hide the link until the schema/workflow exists or implement the full connection to scholarship rules, compliance, and review.

### P1 — Attendance terminal data does not feed Gratis Duty

`AttendanceTerminalService::recordByEntry()` creates/updates `AttendanceLog` only (`app/Services/AttendanceTerminalService.php:56-129`). `DutySchedules` verifies separate `GratisHour` records. There is no service handoff from terminal time-in/time-out to duty assignment or hour calculation, so the two modules can show different realities for the same student.

### P1 — Caregroup scans do not enforce caregroup membership

Both session and direct caregroup scans validate active student status, term enrollment, duplicate weekly attendance, and scanner authorization. They do not check whether the student belongs to the scanner’s caregroup (`app/Services/ScholarshipAttendanceService.php:210-251` and `:282-300`). If attendance is intended to be group-scoped, this permits a valid leader to record another caregroup’s scholar.

## Smaller functional and UX findings

- **Dashboard freshness label:** `Dashboard::refreshDashboardData()` is called on mount and term changes, but the admin dashboard has no `wire:poll` or visible refresh action. “Live dashboard” / “Live” labels in `resources/views/livewire/dashboard.blade.php:92` are presentation labels, not a live connection indicator.
- **Loading guards are uneven:** queue approvals, imports, exports, and attendance-session forms use `wire:loading` guards; examples of mutation actions without an explicit loading/disabled guard include department delete controls (`resources/views/livewire/departments.blade.php:286-300`), Fellowship assignment saves (`resources/views/livewire/fellowship-caregroup.blade.php:153-224`), and System Settings Save/Reset (`resources/views/livewire/system-settings.blade.php:13-17`). Under latency, these can be double-submitted.
- **Gratis-hour precision is lost in the student display:** the compliance service returns floats, but the student page casts totals and entries to integers (`app/Livewire/StudentGratisHours.php:43-52`, `resources/views/livewire/student-gratis-hours.blade.php:70`, `:104`). This is downstream of the Superadmin duty workflow but can make recorded decimal hours appear inaccurate.
- **Technical pages are Superadmin-sidebar-visible:** Activity Logs and System Settings remain functional direct routes and are now grouped under System Setup & Audit. They remain hidden from scholarship-position admin menus by role filtering.
- **No unresolved direct handler was found in the active Superadmin views:** inherited `ReviewQueue` methods and Livewire built-ins (`$refresh`, pagination methods, `$set`, `$wire.set`) were accounted for. This is a static check, not browser verification.

## Legacy/orphaned Superadmin implementations

These files still exist, but the current route graph uses consolidated pages or redirects instead of mounting them:

- `AdminCaregroupAttendance`
- `AdminDevotionNotebooks`
- `AdminGratisHours`
- `AdminGradeSlips`
- `Administrators` / `Employees` / `Students` / `CellGroupLeaders` / `Pastors` as separate directory surfaces (the current sidebar uses consolidated User Management)
- `FellowshipSchedules`
- `RenewalRequests`
- `RenewalWindows`
- `ReviewQueues/AdvanceDutyQueue`
- `ReviewQueues/CaregroupAttendanceQueue`
- `ReviewQueues/FellowshipAttendanceQueue`
- `ReviewQueues/GradeSlipQueue`
- `ScholarshipAttendanceSessions`
- `ScholarshipScannerAssignments`
- `StudentDutyAssignments`
- `DepartmentTerminalAccess`

These are maintenance risks: a future developer can edit an old component while the active consolidated page remains unchanged. Keep one canonical owner per workflow or explicitly mark the old files for retirement.

## Current connection map

```text
Users / Departments / Roles & Permissions
  -> User Management and terminal/scanner access
  -> Attendance Terminals
  -> Attendance Terminal / Scholarship Attendance Terminal
  -> Attendance Logs / Fellowship attendance records

Academic Year & Semester
  -> Updating Periods / Renewal Windows
  -> Student Updating / Student Renewal
  -> Updating Approval Queue / Renewal Approval Queue
  -> Scholarship Vouchers
  -> Student portal compliance and vouchers

Fellowship + Caregroup structure
  -> AttendanceReviewTable (currently schedule-only)
  -> Scholarship Attendance Terminal
  -> Student Fellowship / Caregroup compliance

Gratis Duty schedules and assignments
  -> GratisHour verification
  -> Student compliance
  [missing: Attendance Terminal time-in/out -> GratisHour]
```

## Recommended fix order

1. Choose and enforce one Superadmin policy for final Renewal approval and voucher issuance/voiding.
2. Replace or repair all `panel`/hash legacy redirects; route directly to canonical pages and supported `tab`/view state.
3. Mount the full Fellowship/Caregroup review context in the canonical page.
4. Decide whether Community Service is implemented now or removed from navigation.
5. Connect terminal clocking to duty/hour records, and enforce caregroup membership if group-scoped attendance is required.
6. Add loading/disabled guards to the remaining destructive and save actions.
7. Retire or document orphan components so there is one active owner per workflow.

## Verification run

Passed:

```text
php artisan test --compact tests/Feature/SuperAdminModulesAccessTest.php tests/Feature/ScholarshipOperationsNavigationTest.php tests/Feature/ScholarshipComplianceSidebarParityTest.php tests/Feature/RestrictedAdminAccessTest.php tests/Feature/SuperAdminModuleRenderTest.php tests/Feature/SuperAdminInlineModuleActionsTest.php
34 tests, 253 assertions

git diff --check
clean
```

The full repository test suite was not used as the audit gate. Browser click-through remains unverified because no connected Chrome tab was available.

## Resolved from the previous audit/change set

- The old Department terminal-access route now redirects to the canonical Departments surface, and the canonical route accepts the terminal-assignment permission.
- Per-user **Edit Access** is removed from User Management; role and permission presets remain in Roles & Permissions.
- User account edit fields now follow the requested role/department rules.
- Dashboard chart sizing and Teams table framing were updated and covered by the focused presentation/module tests.
