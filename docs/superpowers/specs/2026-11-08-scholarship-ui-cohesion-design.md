# Scholarship UI Cohesion Design

## Intent

Make the existing Laravel, Livewire, Tailwind, and Flux interfaces feel like one scholarship operations platform. The primary users are Scholarship Head/Assistant reviewers, students, department employees, Cell Leaders, Pastors, and Super Admins. The result must reduce navigation cost, make action queues obvious, and keep the existing backend behavior and authorization boundaries intact.

## Current inventory and mapping

| Current surface | Current issue | Cohesive destination |
| --- | --- | --- |
| `NavigationService` + app sidebar | overlapping legacy groups and queue names rendered as peers | permission-filtered collapsible functional groups |
| `ScholarshipDashboard` | useful counts are not consistently actionable | operational overview with linked review queues and term context |
| `StudentDashboard` | compliance is present but actions and missing work are visually secondary | personal progress dashboard with requirement targets, next actions, schedules, and documents |
| `EmployeeDashboard` / `EmployeeAttendance` / `DutySchedules` | scanner work, schedules, and attendance are split across generic admin surfaces | employee work area with clear scan CTA, department context, and planned-vs-credited distinction |
| Caregroup/Fellowship/Devotion/Grade queues | each page works but the workflow is fragmented | grouped navigation and consistent queue/review presentation; routes remain compatible |
| app shell and page views | inconsistent headers, action placement, table/mobile treatment | shared visual contracts using existing Flux components and CSS tokens |

## Approach

Use hierarchical navigation data with recursive permission filtering and collapsible Flux sidebar sections. Keep all existing named routes, Livewire components, policies, and permission strings. Add contextual links and action summaries in existing dashboard views instead of creating duplicate aggregate modules. Reuse current `admin-page`, `dash`, Flux cards/tables/modals, and Tailwind tokens; add only small shared view patterns where duplication is material.

## Goals

- Group Scholarship Head/Assistant work into Overview, Scholar Management, Department & Duty, Attendance, Requirements, Updating, Renewal, Vouchers/approval context, and Configuration.
- Give each role only the navigation relevant to its permissions and responsibility.
- Make review queues and missing requirements actionable from dashboards.
- Make student progress targets reflect the values already supplied by the Livewire components and compliance service.
- Improve responsive behavior, focus states, loading/empty/error feedback, and table overflow without adding a frontend framework or heavy dependencies.
- Preserve direct routes and fail-closed server authorization.

## Non-goals and anti-goals

- No database migration, compliance calculation, QR scan logic, Drive storage change, approval-rule change, or new permission.
- No removal of existing functionality or route compatibility.
- No large custom component library, decorative chart expansion, polling increase, or animation-heavy redesign.
- Browser-simulated mobile checks do not substitute for physical camera/HTTPS acceptance.

## Slice order

1. Shared sidebar/navigation hierarchy and role-aware shell.
2. Scholarship Head/Assistant actionable dashboard and review-entry presentation.
3. Student personal dashboard and document/application next-action clarity.
4. Employee, Cell Leader, and Pastor task-focused surfaces using existing pages.
5. Shared table/form/modal/accessibility polish, browser verification, and documentation.

## Acceptance contract

Existing named routes continue to return successfully for authorized roles and remain forbidden for unauthorized roles. Automated tests cover menu structure and role visibility. Browser checks cover desktop and simulated mobile views, console errors, horizontal overflow, focusable controls, and the primary dashboard/navigation flows. Final status reports any physical-device or office-policy items separately.
