# Admin Navigation Consolidation Design

## Intent

Reduce the visible process count for admin and superadmin without removing routes, permissions, or existing workflows.

## User-facing shape

- Each workflow appears as one clickable sidebar item, with no nested branch or chevron.
- `Fellowship & Caregroup` is one item for structure, schedules, attendance, and caregroup work.
- `Attendance` is one item for gratis, terminal, session, scanner, and log work.
- `Devotion` and `Grade Slips` each use one records-and-review item.
- `Updating` and `Renewal` each use one lifecycle item.
- Existing leaf routes stay reachable through route aliases and existing page links.
- Student, employee, pastor, caregroup, and scholarship-operator menus retain their current flat role-specific behavior.

## Implementation boundary

The first pass changes only management navigation composition. No route, controller, Livewire component, database table, or authorization rule is removed.

## Validation

The navigation tests must prove the new branch structure, preserve access-filtering behavior, and keep the existing module routes reachable. The rendered sidebar and asset build must also remain valid.
