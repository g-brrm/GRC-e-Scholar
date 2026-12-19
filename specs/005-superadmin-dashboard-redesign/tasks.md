---

description: "Implementation tasks for the Superadmin dashboard redesign"

---

# Tasks: Superadmin Dashboard Redesign

**Input**: Design documents from `/specs/005-superadmin-dashboard-redesign/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, quickstart.md

**Tests**: Required for role-specific presentation and authorization regression coverage.

## Phase 1: Evidence and regression contract

- [x] T001 Add a failing Superadmin dashboard presentation assertion in `tests/Feature/DashboardPresentationTest.php` for the reference section labels and scholarship shell marker.
- [x] T002 Add role-boundary assertions for the Superadmin branch and non-Superadmin fallback in `tests/Feature/DashboardPresentationTest.php` without changing route or permission contracts.

## Phase 2: User Story 1 - Superadmin sees the reference dashboard (P1) 🎯 MVP

- [x] T003 [US1] Short-circuit the existing attendance refresh for Superadmins in `app/Livewire/Dashboard.php` while preserving authorization and the current refresh path for other roles.
- [x] T004 [US1] Render the existing ScholarshipDashboard child for Superadmins and keep the current Dashboard markup for other roles in `resources/views/livewire/dashboard.blade.php`.
- [x] T005 [US1] Verify the existing ScholarshipDashboard composition in `resources/views/livewire/scholarship-dashboard.blade.php` remains the reference source with no duplicated data logic.

## Phase 3: User Story 2 - Existing admin workflows remain stable (P1)

- [x] T006 [US2] Preserve and test admin/department-head dashboard output and permission-aware workspace links in `tests/Feature/DashboardPresentationTest.php`.
- [x] T007 [US2] Preserve Superadmin route and redirect behavior in `tests/Feature/DashboardQuickActionsTest.php` and `tests/Feature/SuperAdminModulesAccessTest.php`.

## Phase 4: User Story 3 - Dashboard remains live and usable (P2)

- [x] T008 [US3] Confirm the reused dashboard composition keeps the existing responsive/focus contract and raise the term-selector stacking context where the browser audit exposed overlap.
- [x] T009 [US3] Browser-verify the four reference sections at desktop and confirm responsive stacking and Livewire term/polling controls from the existing source contract.

## Phase 5: Polish and verification

- [x] T010 Run focused dashboard tests, `php artisan view:cache`, targeted Pint, `npm run build`, and `git diff --check`.
- [x] T011 Run Spec Kit convergence against `spec.md`, `plan.md`, and `tasks.md`.

## Dependencies and execution order

- T001-T002 precede implementation.
- T003-T005 implement the MVP and depend on the regression contract.
- T006-T009 verify that role boundaries and live dashboard behavior remain stable.
- T010-T011 are final validation tasks.

## Implementation strategy

1. Establish the failing role-specific presentation contract.
2. Reuse the existing ScholarshipDashboard component for Superadmins with the
   smallest possible Dashboard boundary change.
3. Verify non-Superadmin behavior, authorization, responsiveness, and builds.
