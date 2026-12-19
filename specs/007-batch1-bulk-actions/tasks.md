# Tasks: Batch 1 High-ROI Bulk Actions

## Phase 1 — Staff & User Access
- [x] T001 Add bulk Activate, Deactivate, Assign Department, and Export Selected CSV to `app/Livewire/Administrators.php` and `resources/views/livewire/administrators.blade.php`
- [x] T002 Add bulk Activate, Deactivate, Assign Department, and Export Selected CSV to `app/Livewire/UserManagement/ManagedRoleUsers.php` and `resources/views/livewire/user-management/managed-role-users-list.blade.php`
- [x] T003 Add bulk Remove Role and Remove from Team to `app/Livewire/UserAccess.php` and `resources/views/livewire/user-access.blade.php`

## Phase 2 — Attendance Logs, Roles & Permissions
- [x] T004 Add bulk Void Selected (with required reason modal & audit log) to `app/Livewire/AttendanceLogs.php` and `resources/views/livewire/attendance-logs.blade.php`
- [x] T005 Add bulk Revoke from Role to `app/Livewire/Permissions.php` and `resources/views/livewire/permissions.blade.php`
- [x] T006 Add bulk Export Selected RBAC Matrix, Grant Permission, and Revoke Permission to `app/Livewire/Roles.php` and `resources/views/livewire/roles.blade.php`

## Phase 3 — Remaining Four Review Queues
- [x] T007 Add reusable bulk approve/reject support for standard review queues in `app/Livewire/ReviewQueues/ReviewQueue.php` and enable on `AdvanceDutyQueue`, `CaregroupAttendanceQueue`, `FellowshipAttendanceQueue`, and `GradeSlipQueue`
- [x] T008 Add selection checkboxes, `<x-bulk-action-menu>`, and bulk approve/reject modals to `advance-duty-queue.blade.php`, `caregroup-attendance-queue.blade.php`, `fellowship-attendance-queue.blade.php`, and `grade-slip-queue.blade.php`

## Phase 4 — Verification
- [x] T009 Add Pest feature tests in `tests/Feature/BatchOneBulkActionsTest.php` covering all new bulk actions, mixed eligibility, validation, and authorization
- [x] T010 Run focused & regression Pest tests and `php artisan view:clear` / `view:cache`
