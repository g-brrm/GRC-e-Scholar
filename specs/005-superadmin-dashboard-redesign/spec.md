# Feature Specification: Superadmin Dashboard Redesign

**Feature Branch**: `005-superadmin-dashboard-redesign`

**Created**: 2026-12-15

**Status**: Draft

**Input**: User feedback requesting that the Superadmin dashboard use the compact Scholarship Overview / Scholarship Activity / Quick Actions / Upcoming Activities layout shown in the supplied reference image.

## User Scenarios & Testing

### User Story 1 - Superadmin sees the reference dashboard (Priority: P1)

As a Superadmin, I want the dashboard to present scholarship workload and
activity in the compact reference layout so I can understand what needs
attention without scanning a large empty attendance chart.

**Why this priority**: This is the requested visual and information-hierarchy
change for the Superadmin landing page.

**Independent Test**: Open the admin dashboard as a Superadmin and confirm the
reference dashboard sections, responsive two-column composition, and existing
scholarship data are rendered.

**Acceptance Scenarios**:

1. **Given** a Superadmin opens the admin dashboard, **When** the page renders,
   **Then** it presents Scholarship Overview, Scholarship Activity, Quick
   Actions, and Upcoming Activities in the reference-style composition.
2. **Given** scholarship records or fellowship schedules exist, **When** the
   dashboard renders, **Then** the existing values, statuses, chart labels, and
   upcoming activities remain data-driven.

### User Story 2 - Existing admin workflows remain stable (Priority: P1)

As an administrator who is not a Superadmin, I want my existing dashboard and
permission-aware workspaces to remain unchanged so the redesign does not alter
my workflow.

**Independent Test**: Open the admin dashboard as an admin and a department
head, then verify the existing Attendance Overview / Admin Operations content
and permission-aware links remain present.

**Acceptance Scenarios**:

1. **Given** a non-Superadmin administrator opens the admin dashboard, **When**
   the page renders, **Then** the existing attendance-oriented dashboard remains
   available.
2. **Given** a user lacks a workspace permission, **When** either dashboard
   renders, **Then** the corresponding link or action remains hidden.

### User Story 3 - Dashboard remains live and usable (Priority: P2)

As a Superadmin using a keyboard or a small screen, I want the redesigned
dashboard to retain live refresh, term filtering, readable hierarchy, and
reachable actions.

**Independent Test**: Exercise the term selector and refresh action, inspect
keyboard focus, and verify the layout at narrow and wide widths.

**Acceptance Scenarios**:

1. **Given** a Superadmin changes the academic-term scope, **When** the Livewire
   update completes, **Then** scholarship overview, activity, and upcoming
   activity values update for the selected scope.
2. **Given** the dashboard is viewed at a narrow width, **When** columns no
   longer fit side by side, **Then** the cards stack without clipping or page
   level horizontal overflow.

## Edge Cases

- No scholarship activity or upcoming fellowship schedules must show the
  existing empty-state messages instead of a blank panel.
- A Superadmin must retain access to the existing admin route and dashboard
  refresh behavior.
- Users without the Superadmin role must not receive the Superadmin dashboard
  composition through the admin route.
- Existing scholarship permission gates must continue to control quick actions.

## Requirements

### Functional Requirements

- **FR-001**: The admin dashboard MUST render the reference scholarship
  composition for Superadmin users.
- **FR-002**: The Superadmin composition MUST retain the existing scholarship
  overview, activity, quick-action, upcoming-activity, term-filter, refresh, and
  empty-state behavior.
- **FR-003**: Non-Superadmin admin dashboard users MUST retain the existing
  attendance overview and Admin Operations composition.
- **FR-004**: Existing permission gates and route destinations MUST remain
  authoritative for all dashboard actions.
- **FR-005**: The dashboard MUST remain responsive, keyboard reachable, and
  readable in dark and light themes.
- **FR-006**: The change MUST NOT add migrations, dependencies, new routes, or
  duplicate scholarship data-loading logic.

## Key Entities

- **Dashboard audience**: The authenticated role context that selects the
  Superadmin or existing admin presentation.
- **Scholarship dashboard data**: Existing scholarship overview, activity,
  recent activity, upcoming fellowship activity, academic-term scope, and
  permission-gated actions.

## Success Criteria

### Measurable Outcomes

- **SC-001**: A Superadmin opening the admin dashboard sees all four reference
  sections: Scholarship Overview, Scholarship Activity, Quick Actions, and
  Upcoming Activities.
- **SC-002**: Existing dashboard presentation/access tests for non-Superadmin
  administrators continue to pass without changing their expected workspaces.
- **SC-003**: The Superadmin dashboard uses the existing scholarship data and
  permission behavior; no new data-loading path is introduced.
- **SC-004**: At a 320 CSS-pixel viewport, dashboard cards stack without page
  level horizontal overflow or clipped primary actions.
- **SC-005**: The admin dashboard route and Superadmin authorization behavior
  remain unchanged.

## Assumptions

- The existing ScholarshipDashboard component is the authoritative source for
  the reference layout and scholarship dashboard behavior.
- Superadmins already have the scholarship dashboard permission set through the
  existing role matrix.
- The existing dashboard remains the correct experience for other admin roles.
