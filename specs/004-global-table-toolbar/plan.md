# Implementation Plan: Global Reference Table Toolbar

**Branch**: `004-global-table-toolbar` | **Date**: 2026-12-15 | **Spec**: [spec.md](spec.md)

## Summary

Normalize the existing selection-enabled table views so their current select,
count, clear, and bulk-action controls render inside the existing
`admin-table-panel`. Keep page-level search/create/import/export controls in
their current header and preserve all Livewire handlers and permission gates.

## Technical Context

**Language/Version**: Blade/CSS, Laravel 13, Livewire 4, Flux UI 2, Tailwind CSS 4

**Storage**: Existing database; no storage changes

**Testing**: Pest presentation/UI/access suites, Blade cache, Vite build, diff checks

**Target Platform**: Responsive admin web UI down to a 320 CSS-pixel viewport

**Constraints**: Preserve dirty-worktree changes, data, permissions, actions,
pagination, and existing 0/1/2+ bulk threshold; no dependencies, routes,
migrations, or backend logic.

## Constitution Check

- Correctness/evidence: PASS — inspect each affected view and add source
  assertions before moving markup.
- Task-first consistency: PASS — reuse the existing bulk component and table
  panel instead of adding a new workflow.
- Small scoped changes: PASS — modify only shared table CSS, affected Blade
  placement, and presentation tests/spec artifacts.
- Verification: PASS — run focused tests, view cache, build, and browser check
  when available.
- Safe data/authorization: PASS — no model, action, policy, or database changes.

## Research Decisions

1. Move only selection controls and the existing bulk component into the table
   panel; leave page-level controls in the page header.
2. Remove duplicate select-page checkboxes from column headers where a toolbar
   now owns that control, matching the reference table hierarchy.
3. Use the existing shared toolbar/data attributes and append a final scoped CSS
   override for legacy module wrappers.
4. Keep terminal-specific styling and modules without selection controls out of
   the bulk-toolbar normalization.

## Implementation Phases

### Phase 0 — Evidence and regression contract

- Audit selection-enabled views and existing `data-bulk-action-surface` usage.
- Add source assertions for toolbar placement and preserved action hooks.

### Phase 1 — Shared presentation

- Add a reusable visual contract for table-panel selection toolbars,
  responsive wrapping, separators, and focus/touch behavior.

### Phase 2 — Affected view normalization

- Move selection toolbar markup in Roles, Permissions, Departments,
  Administrators, Attendance Logs, and managed role-user tables.
- Preserve conditional gates and existing bulk menu slots.

### Phase 3 — Verification

- Run affected UI/access tests, Blade cache, Vite build, formatting/diff checks,
  and authenticated browser verification.

## Risks and Mitigations

| Risk | Mitigation |
|---|---|
| Moving a Livewire control changes its component context | Keep the markup inside the same Livewire view and conditional gate; change only its DOM parent. |
| Private `clearSelection` handler is exposed incorrectly | Reuse the existing `wire:click` pattern already used by the component. |
| Page actions become mixed with selection actions | Move only selection controls; leave filter/create/import/export buttons in the page header. |
| Legacy CSS wins over the shared surface | Put the scoped contract at the end of `resources/css/app.css` and use existing data attributes. |

## Complexity Tracking

No new dependency, migration, route, model, service, or business logic is required.
