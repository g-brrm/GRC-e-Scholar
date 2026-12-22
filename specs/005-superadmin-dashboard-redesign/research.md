# Research: Superadmin Dashboard Redesign

## Decision 1: Reuse the existing scholarship dashboard composition

**Decision**: Render the existing ScholarshipDashboard Livewire component for
Superadmins instead of copying its Blade markup or data-loading code.

**Rationale**: The supplied reference is already represented by
`resources/views/livewire/scholarship-dashboard.blade.php`, including the exact
Scholarship Overview, Scholarship Activity, Quick Actions, Upcoming Activities,
term selector, chart, empty states, and permission gates. Reuse keeps the two
views visually and behaviorally aligned.

**Alternatives considered**:

- Copy the scholarship Blade into the admin dashboard: rejected because it
  duplicates a large, evolving presentation and risks diverging data behavior.
- Redirect Superadmins to `scholarship.dashboard`: rejected because it changes
  the existing `dashboard.admin` route contract and bookmark/redirect behavior.
- Rebuild scholarship queries in `Dashboard`: rejected because it duplicates
  data logic and increases query and authorization risk.

## Decision 2: Switch at the existing Dashboard component boundary

**Decision**: Keep `Dashboard` as the route component and branch only for
Superadmins; leave the current view for all other admin roles.

**Rationale**: The route middleware and existing non-Superadmin workflows stay
unchanged. The existing `User::isSuperAdmin()` method is already the project's
role check.

## Decision 3: Avoid redundant parent refresh work

**Decision**: Skip `Dashboard::refreshDashboardData()` during Superadmin mount.

**Rationale**: The parent has no visible attendance dashboard when delegating to
ScholarshipDashboard, so loading its attendance series and recent logs would be
unnecessary database work. The child continues to own its existing polling and
refresh behavior.
