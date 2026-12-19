# Feature Specification: Global Reference Table Toolbar

**Feature Branch**: `004-global-table-toolbar`

**Created**: 2026-12-15

**Status**: Draft

**Input**: User feedback: "Roles and Permissions are not using the reference table design; override the existing styles so the design applies to every module."

## User Scenarios & Testing

### User Story 1 - Consistent selection toolbar (Priority: P1)

As an administrator, I want selection controls and bulk actions to appear in
the same table toolbar across modules so I can select records and act on them
without learning a different page layout.

**Why this priority**: Roles and Permissions expose the existing bulk actions
above the table, which makes them visibly different from the reference table.

**Independent Test**: Open Roles, Permissions, Departments, Administrators,
Attendance Logs, and managed user tables, then confirm the selection toolbar is
inside the table surface and preserves the existing actions.

**Acceptance Scenarios**:

1. **Given** a module has selection controls, **When** its table renders, **Then**
   the select-page control, selected count, clear action, and existing bulk
   dropdown appear in one reference-style toolbar above the table header.
2. **Given** one or more records are selected, **When** Livewire re-renders the
   table, **Then** the existing 0/1/2+ bulk-action threshold and permissions are
   unchanged.

### User Story 2 - Preserve module workflows (Priority: P1)

As an administrator with role-specific access, I want the toolbar relocation
to preserve existing filters, create/import/export buttons, row actions,
permissions, and pagination.

**Independent Test**: Run the affected UI and access test suites and compare
the existing action labels and Livewire handlers in each view.

**Acceptance Scenarios**:

1. **Given** a module has page-level search or create actions, **When** the
   toolbar is normalized, **Then** those actions remain in their existing page
   header and are not moved into the selection toolbar.
2. **Given** a module has restricted bulk or row actions, **When** the table
   renders, **Then** the same authorization gates and handlers remain in place.

### User Story 3 - Responsive and accessible table region (Priority: P2)

As a keyboard or small-screen user, I want the normalized toolbar and table to
remain reachable and scrollable without page-level overflow.

**Independent Test**: Inspect representative affected views for semantic table
markup, a named scroll region, visible focus, and wrapping toolbar controls.

**Acceptance Scenarios**:

1. **Given** the table is wider than its container, **When** a user scrolls the
   table region, **Then** only the table region scrolls horizontally.
2. **Given** the toolbar is narrow, **When** controls do not fit in one row,
   **Then** they wrap without clipping or hiding the bulk action button.

## Edge Cases

- A module may expose a bulk component only for one role or embedding mode;
  toolbar markup must remain inside the same conditional gate.
- A module may have a private Livewire `clearSelection` method; relocation must
  reuse the existing event binding rather than introduce a new action.
- Modules without selection controls must not gain bulk actions.
- Terminal-specific tables retain their existing palette and layout.

## Requirements

### Functional Requirements

- **FR-001**: All existing selection-enabled module tables MUST render their
  current selection controls and bulk menu inside the shared table panel.
- **FR-002**: The shared toolbar MUST preserve each module's existing labels,
  handlers, permission gates, and 0/1/2+ behavior.
- **FR-003**: Page-level filters, create/import/export actions, row menus,
  status badges, empty states, and pagination MUST remain unchanged.
- **FR-004**: The shared presentation MUST override legacy module-specific
  toolbar/table spacing and separator styles without changing data or business
  logic.
- **FR-005**: Affected table regions MUST retain semantic markup, bounded
  horizontal overflow, visible focus, and accessible names.
- **FR-006**: The change MUST NOT add dependencies, migrations, routes, or
  authorization/business logic.

### Key Entities

- **Selection toolbar**: Existing module controls for page selection, selection
  count, clearing selection, and module-authorized bulk actions.
- **Table panel**: Existing admin table container that owns the toolbar, header,
  rows, actions, and pagination presentation.

## Success Criteria

### Measurable Outcomes

- **SC-001**: All selection-enabled module table views in the repository have a
  single reference-style toolbar directly inside their table panel.
- **SC-002**: Roles and Permissions visually match the Scholars reference in
  toolbar position, header hierarchy, row separators, and action alignment.
- **SC-003**: Affected focused tests pass without changing existing bulk or role
  authorization behavior.
- **SC-004**: No affected table adds page-level horizontal overflow at a 320 CSS
  pixel viewport.
- **SC-005**: No new package, migration, route, or business-logic class is
  introduced for the presentation change.

## Assumptions

- Existing `<x-bulk-action-menu>` behavior is authoritative and will be reused.
- Existing shared `.admin-table-panel` and `data-responsive-table` hooks remain
  the styling boundary.
- Assignment-only and terminal-specific tables remain outside the bulk toolbar
  scope.
