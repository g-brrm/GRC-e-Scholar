# Research: Global Reference Table Toolbar

## Decision: reuse the existing bulk component

The repository already centralizes the 0/1/2+ behavior in
`resources/views/components/bulk-action-menu.blade.php`. The fix should move
that component's placement, not duplicate its state or actions.

## Decision: table panel owns selection controls

The Scholars, Vouchers, Teams, Academic Terms, and User Access views already
demonstrate the desired structure: a selection row directly inside
`admin-table-panel`, followed by the table scroll region. Roles, Permissions,
Departments, Administrators, Attendance Logs, and managed role users are the
outliers.

## Decision: preserve data and authorization boundaries

All changes are Blade placement and CSS presentation. Existing Livewire methods,
permission directives, and menu items remain in their current views.
