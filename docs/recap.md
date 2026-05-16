# GRC Attendance V2 Recap

Last updated: 2026-05-16

## Goal
Migrate functional module flow from `E:\attendance-grc` (Laravel 12 + Filament) into `E:\attendance-grcV2` (Laravel 13 Starter Kit + Livewire + Flux), while keeping V2 design system and focusing on Super Admin scope first.

## Completed Phases

### Phase 0: Foundation and Legacy Import
- Added core domain models and migrations for GRC modules:
  - `departments`, `academic_terms`, `attendance_logs`, `qr_tokens`, `audit_logs`, `system_settings`, and user term pivot.
- Added roles/permissions baseline via Spatie.
- Added legacy import scaffolding and command flow.
- Documentation file: `docs/phase-0-legacy-import.md`.

### Phase 1: Dashboard Backend Parity
- Dashboard connected to real database metrics and scoped attendance trend/recent activity logic.
- Academic term scope behavior implemented in dashboard filters.
- UI retained in V2 style.

### Phase 2: Academic Year & Semester
- Superadmin gating enforced.
- Active-term safety checks and lifecycle logic hardened.
- Module moved from placeholder into Livewire implementation.

### Phase 3: Administration Modules
- Live modules delivered:
  - Departments
  - Administrators
  - User Access
  - Roles
  - Permissions
- Applied V2 table/modal patterns with working CRUD and role/permission constraints.

### Phase 4: User Management Modules
- Live modules delivered:
  - Students
  - Employees
- Reusable base module pattern created for role-based user management and academic term membership.

### Phase 5: Attendance Terminal Scope
- Live modules delivered:
  - Department Terminal Access
  - Attendance Terminal
- Ported terminal business logic to V2 service:
  - time-in/time-out toggle,
  - duplicate scan guard,
  - recorder authorization and department scope,
  - recent terminal actions with pagination.

### Phase 6: Attendance Logs
- Attendance Logs placeholder replaced with full Livewire module.
- Added filtering:
  - search,
  - department,
  - role,
  - status,
  - term scope,
  - date range.
- Added log listing columns for operational review.

### Phase 7: Attendance Logs Export
- Added CSV export directly from filtered result set.
- Added print-friendly export page for browser Print-to-PDF workflow.
- Added route for print export.

## Latest Fix: Ngrok CSS/JS Skeleton Issue
- Root cause: Vite dev-server asset resolution on public tunnel.
- Fixes applied:
  - Added tunnel-aware asset fallback in `resources/views/partials/head.blade.php`.
  - If host is ngrok/localtunnel, force non-hot asset resolution so built assets load.
  - Added Vite config support for ngrok-compatible HMR host/protocol in `vite.config.js`.
- Result: tunnel access no longer depends on local `:5173` in default shared mode.

## Latest UI/UX Fixes (2026-05-14)

### 1) Dark Mode Content Background Cleanup
- Fixed remaining hard black content wrappers in superadmin pages and Livewire views.
- Normalized content area dark surface away from pure black to consistent app dark surface.
- Targeted fixes in:
  - `resources/views/livewire/academic-year-semester.blade.php`
  - `resources/views/pages/super-admin/academic-year-semester.blade.php`
  - `resources/views/pages/super-admin/placeholder.blade.php`

### 2) Action Menu Standardization Across Modules
- Implemented unified action menu system (size, spacing, typography, behavior) via shared styles and shared JS logic.
- Added global component styles:
  - `table-action-dropdown`
  - `table-action-trigger`
  - `table-action-menu`
  - `table-action-item` variants (`info`, `success`, `danger`)
- Added global behavior:
  - single-open menu logic,
  - close on outside click,
  - close on `Esc`.
- Core files:
  - `resources/css/app.css`
  - `resources/js/app.js`

### 3) Modules Updated to Unified Action Dropdown
- `Academic Year & Semester`
- `Departments`
- `Administrators`
- `User Access`
- `Roles`
- `Permissions`
- `Students/Employees` shared module (`ManagedRoleUsers`)
- `Department Terminal Access`

### 4) Exact Visual Tuning of Action Controls
- Updated action column header label to `ACTION` style in active modules.
- Matched compact action trigger size and centered alignment per row.
- Matched dropdown panel tone to provided reference:
  - background: `#181a20`
  - border: `#353a4b`
  - adjusted shadow depth for dark UI.

### 5) Mobile Sidebar vs Dashboard Term Dropdown Layering Fix
- Resolved issue where `Current Active Term` dropdown floated over mobile sidebar.
- Sidebar now has stronger stacking priority on mobile.
- Dashboard term selector dropdown z-index lowered to stay under sidebar layer.
- Files:
  - `resources/views/layouts/app/sidebar.blade.php`
  - `resources/views/livewire/dashboard.blade.php`

### 6) Academic Terms Mobile Responsiveness Fix
- Reduced mobile table crowding and horizontal overflow issues:
  - stacked title/button section on small screens,
  - full-width search input on mobile,
  - hid `Starts on` and `Ends on` on small screens (`md+` only),
  - compact mobile cell spacing,
  - responsive pagination row layout.
- File:
  - `resources/views/livewire/academic-year-semester.blade.php`

### 7) Action Dropdown Clipping / Scrollbar Fix
- Fixed dropdown getting clipped and causing internal scrollbar in Academic Terms table:
  - container is now scrollable only where needed,
  - visible overflow restored on larger breakpoints so menu can render above table bounds.
- Files:
  - `resources/views/livewire/academic-year-semester.blade.php`
  - `resources/views/pages/super-admin/academic-year-semester.blade.php`

## Working Agreement Saved
- Collaboration rule captured in thread context:
  - challenge bad flow decisions instead of blind agreement,
  - suggest better approach first,
  - ensure visible file-level changes are applied directly.

## Current Live Modules (Super Admin)
- Dashboard
- Academic Year & Semester
- Departments
- Administrators
- User Access
- Roles
- Permissions
- Students
- Employees
- Department Terminal Access
- Attendance Terminal
- Attendance Logs

## Key Files Added/Updated

### Livewire Classes
- `app/Livewire/AcademicYearSemester.php`
- `app/Livewire/Administrators.php`
- `app/Livewire/AttendanceLogs.php`
- `app/Livewire/AttendanceTerminal.php`
- `app/Livewire/Dashboard.php`
- `app/Livewire/Departments.php`
- `app/Livewire/DepartmentTerminalAccess.php`
- `app/Livewire/Employees.php`
- `app/Livewire/Permissions.php`
- `app/Livewire/Roles.php`
- `app/Livewire/Students.php`
- `app/Livewire/UserAccess.php`

### Services and Controllers
- `app/Services/AttendanceTerminalService.php`
- `app/Http/Controllers/AttendanceLogPrintController.php`

### Views
- `resources/views/livewire/academic-year-semester.blade.php`
- `resources/views/livewire/administrators.blade.php`
- `resources/views/livewire/attendance-logs.blade.php`
- `resources/views/livewire/attendance-terminal.blade.php`
- `resources/views/livewire/dashboard.blade.php`
- `resources/views/livewire/department-terminal-access.blade.php`
- `resources/views/livewire/departments.blade.php`
- `resources/views/livewire/permissions.blade.php`
- `resources/views/livewire/roles.blade.php`
- `resources/views/livewire/user-access.blade.php`
- `resources/views/exports/attendance-logs-print.blade.php`
- `resources/views/layouts/terminal.blade.php`

### Routing and Config
- `routes/web.php`
- `config/app.php`
- `vite.config.js`
- `resources/views/partials/head.blade.php`

## Outstanding/Next
- Optional: true server-generated XLSX and PDF export package integration (current export is CSV + Print-to-PDF).
- Optional: final pixel-level tuning of terminal UI and scanner panel versus legacy screenshot.

## Latest Updates (2026-05-15)

### 1) Students/Employees Actions and QR Parity
- Restored legacy-style action handling in shared user module while keeping V2 visuals.
- Added/kept top toolbar actions in Students/Employees:
  - Add
  - Import
  - Latest Import Status
  - Download Template
  - Download Guide
- Added working QR action flow:
  - routes: `users.qr.show`, `users.qr.download`, `profile.qr-code`
  - controller: `app/Http/Controllers/UserQrCodeController.php`
  - service: `app/Services/UserQrCodeService.php`
  - view: `resources/views/users/qr-code.blade.php`

### 2) Action Menu Correction
- Reverted inline row actions back to `Actions` dropdown menu after UX feedback.
- Kept `QR Code`, `Edit`, and `Delete` inside the dropdown for Students/Employees.

### 3) Confirmation UX Upgrade (Critical Alerts -> Modal)
- Replaced native `wire:confirm` usage with custom confirmation modals across modules.
- Applied to:
  - Academic Terms delete
  - Administrators delete
  - Departments delete
  - Permissions delete
  - Roles delete
  - Students/Employees delete
  - Department Terminal Access grant/revoke
- Result: no browser-native confirm popups; consistent in-app destructive confirmation flow.

### 4) Modal Dropdown Styling Alignment
- Replaced native modal `<select>` fields in key modules with `x-filter-dropdown` for design consistency with filter dropdowns.

### 5) Pagination and Button Consistency Fixes
- Matched Previous/Next sizing and spacing closer to target reference design.
- Ensured pagination controls in module tables are visually consistent.

### 6) Icon Polish (In Progress)
- Started icon normalization in shared Students/Employees module:
  - toolbar icons (Add/Import/Latest/Template/Guide)
  - QR action icon
- Replaced less accurate SVGs with cleaner, more consistent outlines.
- Next pass can propagate the same icon refinement to other modules.

### 7) Verification Performed
- `vendor/bin/pint --dirty --format agent`
- `php artisan test --compact tests/Feature/ManagedRoleUsersActionsTest.php` (passed)
- `php artisan optimize:clear --no-ansi`
- `npm run build`

## Latest Updates (2026-05-16)

### 1) QR Code Profile Page Redesign + System Theme Alignment
- Reworked `resources/views/users/qr-code.blade.php` to match the new profile-style QR card design.
- Applied system font stack and dark-mode palette alignment with existing app defaults.
- Added scanner frame corners, refined button styling, and readable code/info hierarchy.

### 2) QR Page Viewport Fit (No Scroll on Desktop/Mobile)
- Implemented viewport-constrained layout behavior so the QR card fits screen height.
- Added responsive compact sizing rules (spacing, panel, QR box, helper text, buttons).
- Mobile now uses tighter height-based rules to reduce overflow on short screens.
- Fixed top badge width to shrink-to-content (no full-row stretch).

### 3) Attendance Terminal Full UI Redesign
- Rebuilt `resources/views/livewire/attendance-terminal.blade.php` layout using adaptive light/dark tokenized styles:
  - header card,
  - scanner card,
  - right summary cards,
  - compact recent activity table section.
- Preserved backend behavior and Livewire scan flow while replacing only UI structure/styles.

### 4) Scanner UX and Behavior Improvements
- Scanner preview changed to square frame (`aspect-square`) for consistent QR alignment.
- Increased QR detection responsiveness (`fps: 15`, square `aspectRatio`, dynamic `qrbox` sizing).
- Clarified manual entry CTA:
  - button text changed from `Scan` to `Submit ID`.
- Helper text updated to explicitly state camera auto-scan behavior.

### 5) Dropdown Design Standardization in Terminal
- Replaced native camera `<select>` with custom filter-style dropdown pattern used across modules.
- Replaced native `Show entries` dropdown with `x-filter-dropdown` for visual consistency.
- Result: no native browser dropdown look in these terminal controls.

### 6) Action Badge Visual Parity
- Updated Terminal action badges (table + latest scan chip) to match dashboard badge style:
  - rectangular status chip,
  - icon + tone treatment,
  - consistent green/red semantic mapping.

### 7) Verification Performed (Today)
- `php artisan optimize:clear --no-ansi`
- `php artisan view:cache --no-ansi`
- `npm run build` (earlier during terminal redesign pass)
- Manual hardware-side QR confirmation still depends on actual browser camera permissions/device context.
