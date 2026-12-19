# Implementation Plan: Superadmin Dashboard Redesign

**Branch**: `005-superadmin-dashboard-redesign` | **Date**: 2026-12-15 | **Spec**: [spec.md](spec.md)

## Summary

Keep the existing `dashboard.admin` route and the current Dashboard component
for non-Superadmin administrators. For Superadmin users, render the existing
ScholarshipDashboard Livewire component as the dashboard composition so the
requested reference layout and its established scholarship data, permissions,
term filtering, polling, and empty states are reused without duplication.

## Technical Context

**Language/Version**: PHP 8.2+, Blade, Laravel 13, Livewire 4

**Primary Dependencies**: Existing Livewire and Flux UI components; no new dependencies

**Storage**: Existing database and models; no schema changes

**Testing**: Pest feature tests, Blade cache, targeted Pint, Vite build, authenticated browser inspection

**Target Platform**: Responsive authenticated admin web UI from 320 CSS pixels upward

**Project Type**: Laravel web application

**Performance Goals**: Avoid running the old attendance dashboard queries for Superadmins when the scholarship dashboard child is rendered

**Constraints**: Preserve the `dashboard.admin` route, existing admin/department-head presentation, scholarship permission gates, term filtering, refresh/polling behavior, and dirty-worktree changes; do not add migrations, routes, dependencies, or duplicate scholarship data loading

**Scale/Scope**: One full-page admin dashboard presentation and its existing nested ScholarshipDashboard component

## Constitution Check

- Correctness/evidence: PASS — inspect current Dashboard and ScholarshipDashboard before changing the presentation.
- Reuse before reinvention: PASS — use the existing ScholarshipDashboard component/view as the reference source of truth.
- Least-change architecture: PASS — add only a Superadmin presentation branch and skip redundant parent data loading.
- Permissions and safety: PASS — keep the existing route middleware and ScholarshipDashboard permission checks authoritative.
- Verification: PASS — add/adjust feature assertions, run focused tests, cache/build checks, and verify the authenticated browser view.

## Research Decisions

1. The supplied target composition already exists in `resources/views/livewire/scholarship-dashboard.blade.php` and is backed by `app/Livewire/ScholarshipDashboard.php`.
2. The safest switch point is inside `Dashboard` because changing the route would alter redirect and bookmark contracts for existing users.
3. The parent Dashboard should skip attendance queries for Superadmins when its view delegates to ScholarshipDashboard; this avoids unnecessary duplicate work.
4. Non-Superadmin users continue to receive the current attendance-oriented Dashboard view unchanged.

## Project Structure

```text
app/Livewire/Dashboard.php                         # Superadmin branch and query short-circuit
resources/views/livewire/dashboard.blade.php       # Existing admin view with conditional child
resources/views/livewire/scholarship-dashboard.blade.php # Reused reference composition
tests/Feature/DashboardPresentationTest.php        # Role-specific presentation assertions
specs/005-superadmin-dashboard-redesign/           # Feature artifacts
```

**Structure Decision**: Keep the existing class-based Livewire components and
Blade view conventions. No new component, route, service, model, or stylesheet
is required because the requested UI already exists as a maintained dashboard.

## Implementation Phases

### Phase 0 — Evidence and regression contract

- Confirm the target composition and Superadmin permission matrix.
- Add a failing presentation assertion that the admin route renders the target
  scholarship composition only for Superadmins.

### Phase 1 — Role-aware composition switch

- Short-circuit the old Dashboard data refresh for Superadmins.
- Render the existing ScholarshipDashboard child for Superadmins.
- Keep the existing Dashboard markup for all other admin roles.

### Phase 2 — Verification and visual finish

- Verify role-specific feature tests, Blade cache, Pint, Vite, and diff checks.
- Open the authenticated admin route and compare the visual composition against
  the supplied reference at desktop and narrow widths.

## Risks and Mitigations

| Risk | Mitigation |
|---|---|
| Nested Livewire component is not rendered from the full-page Dashboard | Add an HTTP presentation test for the nested `data-dashboard-shell="scholarship"` marker and verify in browser. |
| Superadmin loses existing admin links | Keep the existing sidebar and route access; only replace the landing composition with the requested reference dashboard. |
| Non-Superadmin dashboard changes accidentally | Guard the branch with the existing `User::isSuperAdmin()` method and assert admin/department-head output remains unchanged. |
| Duplicate database work | Return before `refreshDashboardData()` for Superadmins; ScholarshipDashboard remains the only scholarship data loader. |

## Complexity Tracking

No constitution violation or new architectural complexity is required.
