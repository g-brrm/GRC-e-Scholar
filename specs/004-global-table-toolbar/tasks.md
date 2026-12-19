---

description: "Implementation tasks for the global reference table toolbar"

---

# Tasks: Global Reference Table Toolbar

**Input**: Design documents from `/specs/004-global-table-toolbar/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, quickstart.md

**Tests**: Required for toolbar placement and regression protection.

## Phase 1: Setup and regression contract

- [X] T001 Add failing source assertions for selection-enabled views and the shared table-toolbar contract in `tests/Feature/AdminTablePresentationTest.php`.
- [X] T002 Confirm the affected view inventory and existing bulk component behavior in `specs/004-global-table-toolbar/research.md`.

## Phase 2: User Story 1 - Consistent selection toolbar (P1) 🎯 MVP

- [X] T003 [P] [US1] Move the Roles selection toolbar into the `admin-table-panel` and remove the duplicate header checkbox in `resources/views/livewire/roles.blade.php`.
- [X] T004 [P] [US1] Move the Permissions selection toolbar into the `admin-table-panel` and remove the duplicate header checkbox in `resources/views/livewire/permissions.blade.php`.
- [X] T005 [P] [US1] Move the Departments selection toolbar into the `admin-table-panel` while preserving the terminal-access conditional in `resources/views/livewire/departments.blade.php`.
- [X] T006 [P] [US1] Move the Administrators selection toolbar into the `admin-table-panel` while preserving the embedded/actions-only conditional in `resources/views/livewire/administrators.blade.php`.
- [X] T007 [P] [US1] Move the Attendance Logs selection toolbar into the `admin-table-panel` in `resources/views/livewire/attendance-logs.blade.php`.
- [X] T008 [P] [US1] Move the managed role-user selection toolbar into the included table panel in `resources/views/livewire/user-management/managed-role-users.blade.php` and `resources/views/livewire/user-management/managed-role-users-list.blade.php`.

## Phase 3: User Story 2 - Preserve module workflows (P1)

- [X] T009 [US2] Add final shared CSS for normalized selection toolbars, wrapping, focus, touch targets, and legacy table overrides in `resources/css/app.css`.
- [X] T010 [US2] Run affected Roles, Permissions, Departments, Administrators, Attendance Logs, User Access, and managed-user UI/access tests and confirm existing handlers remain present.

## Phase 4: User Story 3 - Responsive and accessible table region (P2)

- [X] T011 [US3] Add named/focusable scroll-region assertions and toolbar wrapping assertions in `tests/Feature/AdminTablePresentationTest.php`.
- [X] T012 [US3] Verify table overflow remains bounded and controls retain visible focus at narrow widths through CSS/source checks and browser inspection.

## Phase 5: Polish and verification

- [X] T013 Run `php artisan view:cache`, targeted Pint, `npm run build`, and `git diff --check`.
- [X] T014 Run Spec Kit convergence against `spec.md`, `plan.md`, and `tasks.md`.

## Dependencies and execution order

- T001-T002 precede view changes.
- T003-T008 can run in parallel because they touch disjoint view files, but all
  must finish before T009-T012.
- T009 depends on the final toolbar markup; T010-T012 depend on T003-T009.
- T013-T014 are final validation tasks.
