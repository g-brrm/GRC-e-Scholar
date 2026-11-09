# Beadle Retirement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Remove Beadle from all active assignment, approval, navigation, and permission flows while preserving existing Beadle rows as read-only historical data.

**Architecture:** Keep the current Livewire, Eloquent, and service boundaries. The supported assignment types become Regular Duty and Advance Duty; legacy Beadle values remain readable through narrow compatibility branches, but every mutation path rejects them.

**Tech Stack:** Laravel 13, Livewire, Flux views, Eloquent, Pest.

**Spec:** `docs/superpowers/specs/2026-11-09-remove-beadle-design.md`

## Global Constraints

- Do not delete or rewrite `student_duty_assignments` or `gratis_hours` rows.
- Do not add a data-cleanup migration.
- Keep Regular Duty, Advance Duty, and generic Gratis Hours behavior unchanged.
- Use existing Livewire/Flux patterns and no new dependency.

## Review Focus

- A forged `beadle` assignment request must fail server-side — cover in `BeadleRetirementTest`.
- A legacy Beadle assignment must not count toward current Gratis requirements — cover in `BeadleRetirementTest`.
- A legacy Beadle credit must not be editable, verified, unverified, or deleted — cover in `BeadleRetirementTest`.
- The retired queue URL and navigation item must disappear — cover in the role/navigation feature tests.
- Existing historical rows must remain queryable and render with a non-active label — cover in `BeadleRetirementTest`.

### Task 1: Retire assignment and compliance behavior

**Files:**
- Modify: `app/Models/StudentDutyAssignment.php`
- Modify: `app/Services/StudentDutyAssignmentService.php`
- Modify: `app/Services/StudentComplianceService.php`
- Modify: `app/Models/GratisHour.php`
- Modify: `app/Livewire/StudentDutyAssignments.php`
- Modify: `resources/views/livewire/student-duty-assignments.blade.php`
- Modify: `app/Livewire/StudentGratisHours.php`
- Modify: `resources/views/livewire/student-gratis-hours.blade.php`
- Modify: `resources/views/livewire/student-dashboard.blade.php`
- Test: `tests/Feature/BeadleRetirementTest.php`

**Interfaces:**
- `StudentDutyAssignment::TYPES` exposes only `regular_duty` and `advance_duty`.
- `StudentDutyAssignment::hourEntryType()` still maps legacy `beadle` rows to `beadle_credit` for reads.
- `StudentComplianceService::gratisHourBreakdown()` no longer returns `beadleCredits`; legacy assignments contribute zero active hours while their rows remain in `entries`.

- [ ] Write failing Pest coverage for rejected Beadle assignment requests, zero active totals for legacy rows, historical labels, and read-only legacy assignment controls.
- [ ] Run `php artisan test tests/Feature/BeadleRetirementTest.php --no-coverage` and confirm the new assertions fail against the current behavior.
- [ ] Remove Beadle from supported assignment types and forms; retain only the compatibility mapping and historical rendering needed for existing rows.
- [ ] Make legacy assignment rows read-only in `StudentDutyAssignments` and reject legacy assignment mutation in `StudentDutyAssignmentService`.
- [ ] Exclude legacy assignment rows from active compliance totals while retaining their loaded historical entries.
- [ ] Run the focused retirement test and the existing `tests/Feature/StudentPortalWorkflowTest.php`.

### Task 2: Retire Gratis Hours mutation and approval paths

**Files:**
- Modify: `app/Livewire/AdminGratisHours.php`
- Modify: `resources/views/livewire/admin-gratis-hours.blade.php`
- Modify: `app/Services/ReviewQueueService.php`
- Delete: `app/Livewire/ReviewQueues/BeadleCreditQueue.php`
- Delete: `resources/views/livewire/review-queues/beadle-credit-queue.blade.php`
- Test: `tests/Feature/BeadleRetirementTest.php`

**Interfaces:**
- `AdminGratisHours` continues listing historical rows but rejects every mutation operation for `beadle_credit`.
- `ReviewQueueService` exposes no Beadle queue query.

- [ ] Add failing assertions that legacy credit rows reject create-through-assignment, edit, verify, unverify, and delete actions.
- [ ] Run the focused test and confirm those mutation assertions fail before the guard is added.
- [ ] Add one shared legacy-record guard to `AdminGratisHours`, remove the Beadle filter/action controls, and delete the dedicated queue implementation.
- [ ] Run the focused retirement test and the admin presentation test.

### Task 3: Remove active route, navigation, permission, and factory wiring

**Files:**
- Modify: `routes/web.php`
- Modify: `app/Services/NavigationService.php`
- Modify: `database/seeders/RolesAndPermissionsSeeder.php`
- Modify: `database/factories/StudentDutyAssignmentFactory.php`
- Modify: `tests/Feature/RoleModuleHealthTest.php`
- Modify: `tests/Feature/RenewalRoleMatrixTest.php`
- Modify: `tests/Feature/ScholarshipRolesAccessTest.php`
- Modify: `tests/Feature/SuperAdminModulesAccessTest.php`
- Modify: `tests/Feature/AdminTablePresentationTest.php`

- [ ] Remove the queue import/route, navigation entries, fresh-install permission entries, and Beadle factory state.
- [ ] Update role, route, module-health, and presentation assertions to describe only supported surfaces.
- [ ] Run the focused role/navigation/presentation tests.

### Task 4: Full verification

- [ ] Run `php artisan test --no-coverage`.
- [ ] Run `rg -n -i "beadle" app routes resources database/factories tests` and confirm remaining matches are limited to explicit legacy compatibility and historical-data tests.
- [ ] Run `php artisan route:list --name=admin.queues --no-ansi` and confirm no `beadle-credits` route appears.
- [ ] Inspect the final diff for unintended changes to unrelated duty or Gratis Hours behavior.
