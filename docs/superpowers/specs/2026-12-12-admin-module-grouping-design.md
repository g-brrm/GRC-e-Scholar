# Admin Module Grouping Design

**Status:** Approved by user on 2026-12-12

## Intent

Make the Super Admin and generic admin sidebar easier to scan by grouping canonical modules by the task an administrator is trying to complete. The current navigation puts most modules under `Scholarship Operations`, even when they belong to access management, attendance, compliance, or system setup.

## Approved grouping

| Group | Modules |
| --- | --- |
| Overview | Dashboard |
| People & Access | Scholars, Teams, User Management, Roles & Permissions |
| Attendance & Duty | Attendance Terminals, Attendance Logs, Gratis Duty |
| Fellowship & Compliance | Fellowship, Devotion, Community Service |
| Scholarship Workflow | Updating, Renewal, Vouchers |
| System Setup & Audit | Departments, Academic Year & Semester, System Settings, Activity Logs |

## Goals

- Make the canonical Super Admin sidebar reflect task-based ownership.
- Keep one canonical link per module; retain existing route aliases in each item's current-route metadata.
- Keep permission filtering and role boundaries unchanged.
- Surface Super Admin-only System Settings and Activity Logs under the final group.
- Keep pastor, cell leader, employee, and student menus short and permission-filtered; this change does not broaden their module set. Admin-position accounts reuse the grouped taxonomy and still lose unauthorized items through the existing filter.

## Non-goals

- No route, middleware, permission, or Livewire action changes.
- No merging or splitting of the underlying modules.
- No change to dashboard cards or module page content.
- No replacement of canonical pages with legacy redirect routes.

## Design decisions

- The navigation source of truth remains `App\Services\NavigationService::superAdminMenuItems()`.
- `System Settings` and `Activity Logs` are visible in the main sidebar only for Super Admin through item role constraints. Existing direct route access rules remain the authority for all other roles.
- Existing generic `admin` and scholarship-position admin accounts reuse the same group taxonomy, with unauthorized items filtered out.
- Existing pastor, cell leader, employee, and student menus continue using their current role-specific group names and item sets.

## Acceptance criteria

1. A Super Admin receives exactly the six groups and module order in the approved table.
2. Every canonical item still resolves to an existing named route, and current-route aliases remain intact.
3. A restricted scholarship operator still does not see System Settings, Activity Logs, Roles & Permissions, or other unauthorized modules.
4. The sidebar renders the new group headings and all Super Admin links without changing the existing shell behavior.
