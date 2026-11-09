# Admin Dashboard UI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Surface the already-built admin and superadmin workflows through one focused dashboard UI.

**Architecture:** Extend the existing `Dashboard` Livewire view only. Use the existing named routes and Blade `@can` checks so the page is a launch surface, not a second authorization or CRUD layer.

**Tech Stack:** Laravel, Livewire, Blade, Flux UI, Tailwind CSS, Pest.

**Spec:** `docs/superpowers/specs/2026-11-09-admin-dashboard-ui-design.md`

## Global Constraints

- Preserve the existing `dashboard.admin` route and dashboard data flow.
- Do not add dashboard-specific migrations, dependencies, or duplicate forms.
- Hide links when the current account lacks the route's existing permission.
- Keep the shared Flux/Tailwind dashboard presentation and responsive layout.

## Review Focus

- Admin and superadmin render the same operations hub with their allowed links.
- A user without a permission does not receive that workspace link in HTML.
- Existing dashboard metrics, term selector, activity table, and polling remain intact.
- Mobile markup remains usable through responsive grid classes.

### Task 1: Lock the dashboard operations hub contract

**Files:**
- Modify: `tests/Feature/DashboardPresentationTest.php`
- Test: `tests/Feature/DashboardPresentationTest.php`

**Interfaces:**
- Consumes: existing `dashboard.admin` route and seeded permissions.
- Produces: assertions for workspace headings, agreed links, and permission-aware rendering.

- [ ] Add a test for an admin rendering `Admin Operations`, `Student Records`, `Attendance Station`, `Fellowship & Caregroup`, and their named routes.
- [ ] Add a test for a superadmin rendering the same operations hub.
- [ ] Add a test that a role without a given permission does not receive that link.
- [ ] Run the focused tests and observe the expected failure before changing the view.

### Task 2: Add the operations hub to the existing dashboard

**Files:**
- Modify: `resources/views/livewire/dashboard.blade.php`

**Interfaces:**
- Consumes: existing dashboard properties and named routes.
- Produces: permission-aware workspace cards for the agreed admin workflows.

- [ ] Update the dashboard heading/subheading to describe admin operations.
- [ ] Add one responsive `Admin Operations` section after the summary stats.
- [ ] Add cards for Student Records, Attendance Station, Fellowship & Caregroup,
  and Reviews & Setup using existing Flux icons and `wire:navigate` links.
- [ ] Wrap every card/link in its existing `@can` permission check.
- [ ] Keep current stats, trend, quick actions, recent activities, and polling unchanged.

### Task 3: Verify the complete UI change

**Files:**
- Test: `tests/Feature/DashboardPresentationTest.php`

- [ ] Run the focused dashboard tests and read the complete result.
- [ ] Run Pint on changed PHP files and `git diff --check`.
- [ ] Run the full project test command and confirm the final counts.
- [ ] Review the rendered Blade diff for missing permission guards or broken route names.
