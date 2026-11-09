# Beadle Retirement Design

## Intent

Retire the Beadle duty and credit workflow without deleting or rewriting any existing assignment or gratis-hour records.

## Goals

- Remove Beadle from new assignment validation, forms, and active navigation.
- Remove the Beadle approval route, Livewire component, view, and permission seeding.
- Keep existing `student_duty_assignments.duty_type = 'beadle'` and `gratis_hours.duty_type = 'beadle_credit'` rows intact.
- Render legacy Beadle rows as historical, read-only records; regular and advance duty flows keep their current behavior.
- Update focused tests so the retired surface cannot return accidentally.

## Non-goals

- Do not delete Beadle rows, detach their foreign keys, or drop schema columns.
- Do not add a data-cleanup migration.
- Do not change the unrelated Gratis Hours, Regular Duty, or Advance Duty workflows.

## Approaches

1. **Destructive purge:** delete Beadle assignments and credit rows. Rejected because it loses audit history.
2. **Navigation-only removal:** hide links while leaving server-side assignment and approval paths. Rejected because direct requests would still create or modify Beadle data.
3. **Runtime retirement with legacy compatibility (chosen):** remove creation and approval paths, keep the raw rows, and make legacy rows read-only in active screens. This satisfies removal without data loss.

## Design

- Keep the database schema and legacy raw values unchanged.
- Restrict `StudentDutyAssignment` creation to `regular_duty` and `advance_duty`; retain only the compatibility mapping needed to read old Beadle-linked hours.
- Remove Beadle controls from assignment, dashboard, and Gratis Hours views.
- Remove the Beadle queue route, component, view, navigation item, and fresh-install permission entries.
- Reject edits, verification, and deletion of legacy Beadle records while leaving them visible as historical rows.
- Replace Beadle-specific assertions with coverage for the retained historical behavior and the two supported duty types.

## Verification

Run the focused student workflow, role/navigation, and table-presentation Pest tests, then run `php artisan test` and a repository-wide case-insensitive `beadle` search to confirm only intentional legacy compatibility references remain.
