# Role Modules, Per-Role Routing & Git Cleanup — Task for Later

**Date:** 2026-12-12  
**Branch:** `v0.5.0/admin-modules`

---

## Recap: Completed in `v0.5.0/admin-modules`

- **Admin (`scholar_head` & `assistant`) module set** aligned with SuperAdmin in `App\Services\NavigationService::adminMenuItems()`:
  - **Overview:** `Dashboard` (`scholarship.dashboard` / `dashboard.admin`)
  - **Scholarship Operations (12):** `Scholars`, `Teams`, `Departments`, `Gratis Duty`, `Fellowship`, `Attendance Terminals`, `Attendance Logs`, `Devotion`, `Community Service`, `Updating`, `Renewal` (final approve: `scholar_head` only), `Vouchers` (manage: `scholar_head` only)
  - **System Management:** `Academic Year & Semester`, `User Management`
  - **Excluded from Admin:** `Roles & Permissions`
- **System Settings (Rules-only for Admin):**
  - Added `scholarship.rules.manage` permission in `RolesAndPermissionsSeeder` and updated `system-settings` route middleware.
  - Scoped `SystemSettings` (`SystemSettings.php` + `system-settings.blade.php`) so `admin` only sees and updates **Scholarship Requirement Rules** (`ScholarshipRuleSet`), without access to global app config, integrations, updating periods, or activity logs.
  - Kept `System Settings` inside the **Settings** module (`resources/views/pages/settings/layout.blade.php`) and removed it from the main sidebar.
- **User Management (`UserManagement.php` & `UserAccess.php`):**
  - Opened directory access to `admin` (`users.employees.manage`) while keeping `superadmin` accounts hidden/uneditable and `promoteToSuperAdmin` / `demoteSuperAdmin` strictly `superadmin`-only.
- **Bug Fix (`User::scholarshipPosition()`):**
  - Normalized `'scholar_assistant'` to `'assistant'` in `app/Models/User.php` so `admin` accounts with `scholarship_position = 'scholar_assistant'` receive their scholarship permissions and dashboard.

---

## Task for Later: Role Module Sets & Per-Role Dashboard Routing

### 1. Pastor (`pastor`)
- **Approved modules (4 only):**
  1. `Fellowship` (`admin.queues.fellowship-attendance`)
  2. `Fellowship Schedules` (`admin.fellowship-schedules`)
  3. `Scanner Assignments` (`scholarship.scanners`)
  4. `Scholarship Attendance Terminal` (`scholarship.attendance.terminal`)
- **Explicitly excluded:** `Devotion` and `Renewal` are **NOT** part of Pastor.
- **To fix:**
  - Update `DashboardRedirectController` (and `LoginResponse`) so `pastor` lands on `Fellowship` (`admin.queues.fellowship-attendance`) instead of `admin.queues.renewal-approvals`.
  - Remove `renewal.requests.review` and `devotion.notebooks.review` from `pastor` in `RolesAndPermissionsSeeder`.

### 2. Department Head (`department_head`)
- **Approved modules (5):**
  1. `Dashboard` (`dashboard.admin`)
  2. `Attendance Logs` (`attendance-logs`, department-scoped)
  3. `Attendance Terminal` (`attendance-terminal` / `attendance-terminals`)
  4. `Department Terminal Access` (`departments`)
  5. `Gratis Duty` (`duty-schedules`)
- **To fix:**
  - Add a `department_head` branch in `NavigationService::flatRoleMenu()` (currently missing, leaving sidebar empty).

### 3. Cell Group Leader (`cell_group_leader`)
- **Approved modules (3):**
  1. `Caregroup` (`admin.queues.caregroup-attendance`)
  2. `Devotion` (`admin.queues.devotion-notebooks`)
  3. `Scholarship Attendance Terminal` (`scholarship.attendance.terminal`)

### 4. Student (`student`)
- **Approved modules (10 + Dashboard):**
  - `Dashboard` (`student.dashboard`)
  - `Attendance`, `My QR Code`, `Fellowships`, `Gratis Hours`, `Caregroup`, `Devotion`, `Grades`, `My Vouchers`, `Updating`, `Renewal` (already wired).

### 5. Per-Role Dashboard Routing
- Audit and fix `DashboardRedirectController`, `LoginResponse`, and dashboard route guards for all roles:
  - `superadmin`, `admin`, `department_head`, `pastor`, `cell_group_leader`, `employee`, `student`.

---

## Task for Later: Git Branch Cleanup

- Fix `main` / `master` branch structure.
- Clean up / retire the 2 branches that do not follow version-control naming (`v*.*.*/*`):
  - `ui/scholars-aligned-modules`
  - `feature/student-modules-caregroup-devotion-grade-slip`
