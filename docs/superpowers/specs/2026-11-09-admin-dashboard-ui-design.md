# Admin Dashboard UI Design

## Intent

Make the existing admin and super admin dashboard the visible starting point
for the agreed operations: scholar records, attendance fallback scanning,
fellowship/caregroup structure, and review/configuration work.

## Scope

- Keep the existing `dashboard.admin` route and Livewire component.
- Rename the page presentation from attendance-only to admin operations.
- Add one grouped workspace section with permission-aware links.
- Keep the existing attendance metrics, trend, recent activity, and term
  filter.
- Keep the sidebar hierarchy as the source of truth for the full navigation.

## Approaches

1. Add workspace cards to the existing dashboard — chosen because it exposes
   the agreed workflows without another route or duplicated data layer.
2. Create a second operations dashboard — rejected because it would split the
   starting point and add another navigation decision.
3. Copy every sidebar item into the dashboard — rejected because it recreates
   the overloaded module list the user wants removed.

## UI Shape

The dashboard keeps its current stats and activity sections, then adds
permission-aware workspace cards:

- Student Records — Excel-shaped scholar table and student-data editing.
- Attendance Station — manual Student ID fallback for unavailable scanners.
- Fellowship & Caregroup — schedule, pastor, caregroup, cell leader, and
  scholar assignments in one structure screen.
- Reviews & Setup — attendance logs, fellowship schedules, terms, and review
  queues.

Each card contains only links the authenticated account can use. No new
authorization is granted by the dashboard.

## Non-goals

- No new database tables or dashboard-specific statistics.
- No removal of legacy routes used by existing bookmarks or role-specific
  workspaces.
- No duplicated CRUD forms inside the dashboard.

## Acceptance

- Admin and superadmin see the new operations hub on `dashboard.admin`.
- Scholarship operators keep their existing compact dashboard/workspace.
- Unauthorized links are absent from the rendered HTML.
- Existing dashboard tests and the full suite remain green.
