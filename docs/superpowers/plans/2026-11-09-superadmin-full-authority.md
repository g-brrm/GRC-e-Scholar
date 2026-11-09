# Super Admin Full Authority Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Restore full system-wide Super Admin authority while keeping ordinary Admin accounts scholarship-only and making exceptional Renewal decisions explicit, reasoned, and auditable.

**Architecture:** Reuse the existing Spatie primary-role permissions, `NavigationService`, route middleware, `ScholarshipReviewService`, `ScholarshipVoucherService`, and `SecurityAuditService`. Super Admin receives all existing permission rows through an additive migration and seeder correction; no second role is assigned. Exceptional Renewal approval is a separate documented decision linked to the request, scholar, term, immutable snapshot, and actor.

**Tech Stack:** Laravel 13, Livewire 4, Flux UI, Spatie Permission, Pest 4, MySQL.

**Spec:** `/home/trinity/.codex/attachments/00e16b96-d105-47d0-b7c9-6d85e566de94/Pasted text.txt`

## Global Constraints

- Preserve exactly one primary role per account.
- Super Admin may access both technical and scholarship operations without also holding `admin`.
- Admin retains scholarship operations but not technical settings, role, permission, or privileged account administration.
- Renewal final approval remains server-side, transactional, idempotent, snapshot-safe, and voucher-unique.
- Exceptional decisions require a non-empty reason and permanent audit/documentation records.
- Do not rewrite historical compliance snapshots or fabricate attendance evidence.
- Preserve existing QR contexts, document privacy, bulk approval, rule versions, and voucher lifecycle.
- Do not touch production data or deploy.

## Review Focus

- Stale production Super Admin role permissions must be upgraded additively without duplicate roles or data loss.
- Removing the route deny boundary must not give ordinary Admin technical routes.
- Super Admin approval must preserve current evidence validation and voucher uniqueness.
- Override approval must preserve the real incomplete evidence and create a separate decision/audit record.
- Search, sidebar, direct routes, Livewire actions, protected documents, and Head/Assistant boundaries must agree.

### Task 1: Regression contract

**Files:**
- Modify: `tests/Feature/SuperAdminModulesAccessTest.php`
- Modify: `tests/Feature/ScholarshipOperationsNavigationTest.php`
- Modify: `tests/Feature/ScholarshipComplianceSidebarParityTest.php`
- Modify: `tests/Feature/GlobalSearchTest.php`
- Modify: `tests/Feature/RoleArchitectureTest.php`
- Modify: `tests/Feature/DutySchedulesUiTest.php`
- Create or modify: `tests/Feature/SuperAdminOverrideTest.php`

- [ ] Write failing tests for full Super Admin operational/technical navigation, direct routes, Livewire access, document access, standard Renewal approval, and explicit override audit records.
- [ ] Run the focused tests and confirm they fail for the current technical-only behavior.

### Task 2: Restore centralized Super Admin authority

**Files:**
- Modify: `app/Models/User.php`
- Modify: `app/Services/NavigationService.php`
- Modify: `database/seeders/RolesAndPermissionsSeeder.php`
- Create: `database/migrations/2026_11_09_160000_grant_superadmin_full_permissions.php`
- Modify: `routes/web.php`

- [ ] Make Super Admin effective permissions use the existing full permission matrix.
- [ ] Make the Super Admin navigation use the grouped operational/technical tree already present in `allMenuItems()`.
- [ ] Grant every existing permission to the `superadmin` role in the seeder and additive migration.
- [ ] Remove only the obsolete Super Admin scholarship-deny middleware from scholarship routes and protected document routes.
- [ ] Re-run role/navigation/direct-route tests.

### Task 3: Audited exceptional Renewal approval

**Files:**
- Create: `app/Models/ScholarshipOverrideDecision.php`
- Create: `database/migrations/2026_11_09_160001_create_scholarship_override_decisions_table.php`
- Create: `app/Services/ScholarshipOverrideService.php`
- Modify: `app/Services/ScholarshipReviewService.php`
- Modify: `app/Services/ScholarshipVoucherService.php`
- Modify: `app/Livewire/ReviewQueues/RenewalApprovalQueue.php`
- Modify: `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`
- Modify: `app/Livewire/RenewalRequests.php`

- [ ] Add a failing service test proving a Super Admin can approve a complete Renewal normally and can approve an incomplete Renewal only through a reasoned override.
- [ ] Add the override-decision model/table with scholar, term, request, requirement context, previous/new state, reason, actor, and timestamps.
- [ ] Implement a transaction-locked override action that keeps snapshots/evidence unchanged, issues at most one voucher, and records both decision and audit rows.
- [ ] Expose a deliberate Super Admin-only override form in the existing Renewal review workspace with required reason and confirmation.
- [ ] Keep Assistant and ordinary Admin out of the override and final Renewal approval paths.
- [ ] Run focused service and Livewire tests.

### Task 4: Browser and final verification

**Files:**
- Update: `GOAL.md`
- Update: `SDD.md`
- Update: `HANDOFFS.md`

- [ ] Run Pint, focused Pest, full Pest, Composer validation/audit, and Vite build.
- [ ] Use isolated synthetic UAT data to verify Super Admin, Head, and Assistant browser navigation, direct routes, standard approval, override reason validation, audit/result feedback, and responsive layout.
- [ ] Record exact results and remaining live staging gates in all three handoff documents.
