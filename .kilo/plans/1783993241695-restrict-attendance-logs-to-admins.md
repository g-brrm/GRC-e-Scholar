# Plan: Restrict Attendance Logs Page to Admins Only

## Problem

Employees and students can access the admin-style Attendance Logs page (`/attendance-logs`) because they have the `attendance.logs.view.own` permission. This page shows admin filters (All Roles, All Departments, All Statuses, Export CSV, etc.) that are irrelevant for regular users. Employees and students should only see their own attendance via the portal's "My Attendance" module (`/employee/attendance` and `/student/attendance`).

**Current permission assignments for `attendance.logs.view.own`:**
- `superadmin` (ID 1) — already has broader permissions, redundant
- `employee` (ID 6) — **should not have this**
- `student` (ID 7) — **should not have this**

**Current visibility chain:**
1. `NavigationService.php` — "Attendance Logs" nav item has `can: [..., 'attendance.logs.view.own']` with `roles: null` → employees/students see the link
2. `routes/web.php` — route middleware allows `attendance.logs.view.own` → employees/students can access `/attendance-logs`
3. `AttendanceLogs.php` — `authorizeAttendanceLogsAccess()` allows `attendance.logs.view.own` → component doesn't abort
4. `AttendanceLogs.php` — `applyAccessScope()` scopes to own logs for `attendance.logs.view.own` → query is correctly limited but the page UI is still admin-style

## Changes

### 1. Remove `attendance.logs.view.own` from employee and student roles (database)

Run a one-time seeder or direct DB update to remove the permission from the two roles:

```php
DB::table('role_has_permissions')
    ->whereIn('role_id', [6, 7]) // employee, student
    ->where('permission_id', fn ($q) => $q->where('name', 'attendance.logs.view.own'))
    ->delete();
```

Better: create a proper migration.

### 2. Remove `attendance.logs.view.own` from NavigationService nav item

**File:** `app/Services/NavigationService.php` (line ~250-258)

Remove `'attendance.logs.view.own'` from the "Attendance Logs" nav item's `can` array. This prevents the link from appearing in the employee/student portal sidebar.

### 3. Remove `attendance.logs.view.own` from AttendanceLogs component auth

**File:** `app/Livewire/AttendanceLogs.php` (line ~548)

Remove `$user?->can('attendance.logs.view.own')` from `authorizeAttendanceLogsAccess()`.

### 4. Remove `attendance.logs.view.own` from route middleware

**File:** `routes/web.php` (lines ~89, ~92)

Remove `attendance.logs.view.own` from the route middleware permission list for both `attendance-logs` and `attendance-logs/print` routes.

### 5. Clean up `applyAccessScope()` in AttendanceLogs

**File:** `app/Livewire/AttendanceLogs.php` (lines ~578-613)

Remove the `hasOwnLogsAccess()` branch from `applyAccessScope()` since no user will have this permission for the admin page anymore.

Remove the `hasOwnLogsAccess()` method entirely (lines ~571-576).

## Files to modify

1. `database/migrations/xxxx_remove_attendance_own_from_employee_student.php` — new migration
2. `app/Services/NavigationService.php` — remove permission from nav item
3. `app/Livewire/AttendanceLogs.php` — remove from auth check + scope logic
4. `routes/web.php` — remove from route middleware

## Verification

1. Log in as employee → "Attendance Logs" link should NOT appear in sidebar
2. Log in as student → "Attendance Logs" link should NOT appear in sidebar
3. Log in as employee → navigate to `/attendance-logs` directly → should get 403
4. Log in as student → navigate to `/attendance-logs` directly → should get 403
5. Log in as superadmin → "Attendance Logs" link appears, page works normally
6. Log in as department_head → "Attendance Logs" link appears, scoped to department
7. Employee portal "My Attendance" (`/employee/attendance`) still works and shows only their logs
8. Student portal "My Attendance" (`/student/attendance`) still works and shows only their logs
9. Run `php artisan test --compact` to verify no test regressions
