# Implementation Plan: Batch 1 High-ROI Bulk Actions

**Feature**: [spec.md](file:///home/trinity/Projects/GRC-e-Scholar/specs/007-batch1-bulk-actions/spec.md)
**Created**: 2026-12-16

## Architecture & Reuse Strategy

1. **Staff & User Access (`Administrators`, `ManagedRoleUsers`, `UserAccess`)**:
   - Mirror `UserAccess` bulk patterns (`bulkSetStatus`, `openBulkDeactivateModal`/`confirmBulkDeactivate`, `openBulkDepartmentModal`/`confirmBulkDepartment`, `exportSelected`) inside `Administrators` and `ManagedRoleUsers`, respecting each component's existing permission checks (`users.admins.manage`, `$this->managePermission`) and protecting `auth()->id()` and superadmin accounts.
   - Extend `UserAccess` with `openBulkRemoveRoleModal`/`confirmBulkRemoveRole` (using `BulkPermissionService::removeBulkUserRoles` with self-superadmin guard) and `openBulkRemoveTeamModal`/`confirmBulkRemoveTeam` (detaching from `team_user` / clearing `current_team_id` when applicable).
2. **Attendance Logs (`AttendanceLogs`)**:
   - Reuse the exact single-row void logic from `proceedVoidLog()` (authorization via `attendance_logs.manage`, reason validation, audit log) in `confirmBulkVoid()`, `cancelBulkVoid()`, `proceedBulkVoid()`, skipping already-voided logs and reporting voided + skipped counts.
3. **Roles & Permissions (`Permissions`, `Roles`)**:
   - `Permissions`: Add `openBulkRevokeRoleModal()`, `cancelBulkRevokeRole()`, `confirmBulkRevokeRole()` reusing `BulkPermissionService::removeBulkRolePermissions()`.
   - `Roles`: Add `exportSelectedRbacMatrix()` (scoping existing `exportRbacMatrix()` to `$selectedRoleIds`) and `openBulkPermissionModal(string $mode)` / `confirmBulkPermission()` (`grant` / `revoke`) reusing `BulkPermissionService::assignBulkRolePermissions()` and `removeBulkRolePermissions()`, protecting legacy retired roles and admin-head-only restrictions.
4. **Remaining 4 Review Queues (`AdvanceDutyQueue`, `CaregroupAttendanceQueue`, `FellowshipAttendanceQueue`, `GradeSlipQueue`)**:
   - Add reusable simple-queue bulk approve/reject methods in `ReviewQueue` (or trait/protected methods) gated by `supportsSimpleBulkActions()` so all 4 subclasses opt in with minimal code: `openSimpleBulkApproveModal()`, `confirmSimpleBulkApprove()`, `openSimpleBulkRejectModal()`, `proceedSimpleBulkReject()`, reusing each subclass's `accessPermissions()`, `queryPendingItems()`, `approveUpdateData()`, and `rejectUpdateData()`, wrapped in `DB::transaction()` with `SecurityAuditService` logging.
   - Add checkboxes + `<x-bulk-action-menu>` + approve/reject confirmation modals to the 4 Blade views, matching `devotion-notebook-queue.blade.php`.

## Verification Plan

- Focused Pest feature tests covering happy paths, mixed-eligibility skips, validation failures, and unauthorized denials for all 10 views.
- Re-run existing related tests (`SuperAdminBulkActionsTest`, `PhaseOneSuperadminBulkActionsTest`, `ManagedRoleUsersActionsTest`, `RolesPermissionsModuleTest`, `AttendanceModuleControlsTest`, `ReviewQueueQuickApproveTest`).
- Run `php artisan view:cache` / Pint formatting check on modified PHP files.
