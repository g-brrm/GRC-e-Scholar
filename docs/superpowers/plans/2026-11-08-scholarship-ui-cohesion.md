# Scholarship UI Cohesion Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Refine the existing Scholarship Management System into a cohesive, role-focused Flux/Livewire interface without changing backend scholarship behavior.

**Architecture:** Replace the current flattened menu assembly with permission-filtered hierarchical navigation. Render the hierarchy through the existing Flux sidebar and app shell, then improve existing dashboard and Livewire Blade views using current data and routes. Keep all business logic, permissions, routes, and storage boundaries unchanged.

**Tech Stack:** Laravel 13, Livewire 4, Flux UI free components, Tailwind CSS 4, Alpine already bundled, Pest 4, Browser Control.

**Spec:** `docs/superpowers/specs/2026-11-08-scholarship-ui-cohesion-design.md`

## Global Constraints

- Preserve all uncommitted work and the dirty `packages/blaze` submodule.
- Do not add a frontend framework, dependency, database migration, permission, or duplicate module.
- Preserve existing named routes and server-side authorization.
- Preserve existing StudentComplianceService values and attendance/QR/document/approval behavior.
- Use existing Flux/Livewire/Tailwind conventions and run `composer run visible` after UI edits.
- Run Pint after PHP changes and focused Pest tests after each slice.

## Review Focus

- Permission leakage through nested menu children: test every requested role's visible routes and forbidden boundaries (Task 1).
- Mobile sidebar state and current-route highlighting after Livewire navigation: browser-check desktop/mobile shell (Task 1).
- Dashboard actions pointing to unauthorized or nonexistent routes: render role-specific action links and test route names (Tasks 2–4).
- Configured requirement targets being replaced by copy: assert dashboard copy uses component-provided values (Task 3).
- Table overflow and scanner accessibility on narrow viewports: browser-check employee/cell/pastor surfaces (Task 4–5).

### Task 1: Permission-filtered hierarchical navigation

**Files:**
- Modify: `app/Services/NavigationService.php`
- Modify: `resources/views/layouts/app/sidebar.blade.php`
- Modify: `resources/views/layouts/app/header.blade.php` only if shared mobile shell requires it
- Test: `tests/Feature/ScholarshipRolesAccessTest.php`
- Test: `tests/Feature/ScholarshipComplianceSidebarParityTest.php`

**Interfaces:**
- `NavigationService::menuFor(?User $user): array` returns groups with filtered `items`; branch items may contain filtered `children` with the same route/permission item contract.
- Sidebar renders branch labels as collapsible controls and leaves leaf item URLs unchanged.

- [ ] Add failing assertions for functional group headings, nested children, role visibility, and absence of duplicate legacy top-level groups.
- [ ] Implement one canonical menu definition, recursive visibility filtering, active-route propagation, and role-focused group labels without changing permission strings.
- [ ] Render desktop/mobile collapsible groups with keyboard-focusable buttons, `aria-expanded`, current descendant expansion, and preserved `wire:navigate` leaf links.
- [ ] Run the focused role/navigation tests and `vendor/bin/pint --dirty --format agent`.
- [ ] Run `composer run visible` and inspect the rendered sidebar in desktop and simulated mobile browser viewports.

### Task 2: Scholarship operations dashboard as an action center

**Files:**
- Modify: `resources/views/livewire/scholarship-dashboard.blade.php`
- Test: `tests/Feature/DashboardPresentationTest.php`
- Test: relevant existing scholarship role/workspace tests

**Interfaces:**
- Uses existing `pendingRenewals`, `pendingUpdatingApplications`, `pendingDocuments`, `unverifiedGratis`, `incompleteCompliance`, and term properties.

- [ ] Add presentation assertions for actionable review cards, term context, and empty/loading states.
- [ ] Replace non-actionable queue emphasis with compact linked work cards for Updating, Renewal, documents, Gratis exceptions, and incomplete compliance; retain existing chart/activity only as secondary context.
- [ ] Keep links permission-gated and use existing named routes.
- [ ] Run focused dashboard/role tests and browser-check the Head/Assistant dashboard.

### Task 3: Student progress and next-action hierarchy

**Files:**
- Modify: `resources/views/livewire/student-dashboard.blade.php`
- Modify only if required for presentation data: `app/Livewire/StudentDashboard.php`
- Test: `tests/Feature/DashboardPresentationTest.php`
- Test: `tests/Feature/StudentUpdatingTest.php` or a focused student dashboard test

**Interfaces:**
- Uses the existing component properties populated by `StudentComplianceService`; no frontend constants replace configured values.

- [ ] Add assertions for configured target copy, remaining progress, next actions, and planned-duty disclaimer.
- [ ] Reorder the existing dashboard into status header, progress requirements, action-required list, periods/documents, and schedules while keeping all current links.
- [ ] Add accessible status text and non-color-only completion cues.
- [ ] Run focused student tests and browser-check desktop/mobile views with no horizontal overflow.

### Task 4: Employee, Cell Leader, and Pastor task surfaces

**Files:**
- Modify: `resources/views/livewire/employee-dashboard.blade.php`
- Modify: `resources/views/livewire/employee-attendance.blade.php` and/or `resources/views/livewire/duty-schedules.blade.php` only where existing controls need clearer presentation
- Modify: relevant Caregroup/Fellowship/Devotion queue Blade views
- Test: existing `RoleModuleHealthTest`, `ScholarshipRolesAccessTest`, and focused presentation tests

**Interfaces:**
- Existing Livewire actions, scope queries, QR identity, duplicate prevention, and authorization remain unchanged.

- [ ] Add role-specific headings and primary actions for department scanning, assigned Caregroup members, Devotion verification, Fellowship schedules, and scanner work.
- [ ] Improve narrow-screen action layout, table fallback/overflow treatment, loading indicators, empty states, and visible error feedback.
- [ ] Run focused role tests and browser-check representative desktop/mobile pages.

### Task 5: Shared consistency and final verification

**Files:**
- Modify: `resources/css/app.css` only for shared tokens/utilities proven necessary
- Modify: affected Blade views from Tasks 1–4
- Modify: `GOAL.md`, `SDD.md`, `HANDOFFS.md`
- Test: focused and full relevant Pest suites

- [ ] Normalize page header/action spacing, status tones, focus rings, table wrappers, modal feedback, and loading states without broad rewrites.
- [ ] Run `vendor/bin/pint --dirty --format agent`, `composer run visible`, `npm run build`, focused Pest, and the full suite under the verified PHP 8.4 runtime.
- [ ] Browser-check all role navigation/redirects, desktop/mobile key journeys, console errors, and overflow; report simulated mobile separately from physical-device gaps.
- [ ] Update the three project handoff documents with actual changed files, tests, verified routes, and remaining blockers.
