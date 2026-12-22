# Implementation Plan: Unified Reference-Style Table Surface

**Branch**: `003-unified-table-surface` | **Date**: 2026-12-15 | **Spec**: [spec.md](spec.md)

## Summary

Apply the existing reference-style table contract at the shared CSS boundary,
then add the missing scoped hook to modal and legacy tables that are not
currently covered. The implementation will style existing `admin-table-panel`
and `data-responsive-table` surfaces across Flux and raw HTML tables, including
the dark card/header/row hierarchy, row separators, aligned action cells,
selection toolbar treatment, focus states, and bounded horizontal scrolling. No
Livewire actions, permissions, data, routes, migrations, or dependencies change.

## Technical Context

**Language/Version**: PHP 8.3+, Blade/CSS, JavaScript only where existing table
hydration already runs

**Primary Dependencies**: Laravel 13, Livewire 4, Flux UI 2, Tailwind CSS 4,
Vite

**Storage**: Existing relational database; no storage changes

**Testing**: Pest 4 feature/presentation tests, Blade view cache, Vite build,
diff checks

**Target Platform**: Responsive web admin UI, including keyboard and touch
users down to a 320 CSS-pixel viewport

**Project Type**: Laravel Livewire web application

**Performance Goals**: Styling must remain CSS-only at runtime; no additional
per-row network requests or client-side table state

**Constraints**: Preserve existing module-specific markup, permissions,
actions, empty/loading/error/pagination states, and the current light/dark
palette. Do not add dependencies or database changes.

**Scale/Scope**: All table-bearing views under `resources/views/livewire`, the
legacy portal attendance partial, and the two legacy tables under
`resources/views/pages/super-admin`; assignment grids and terminal-specific
business styling remain behaviorally unchanged.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- I. Correctness and Evidence: PASS — repository CSS and table-bearing view
  wrappers were inspected before implementation; focused tests and build checks
  are planned.
- II. Task-First UX and Consistency: PASS — the shared table hook is reused,
  with semantic region/focus behavior retained and no new workflow steps.
- III. Small, Scoped Changes: PASS — implementation is limited to shared CSS,
  missing table hooks, and presentation assertions; no unrelated refactor.
- IV. Verification Before Completion: PASS — view cache, focused Pest tests,
  Vite build, and diff checks are included.
- V. Safe Data and Authorization: PASS — no data or authorization code changes.

## Research Summary

See [research.md](research.md). Key decisions:

1. Use the existing `admin-table-panel` and `data-responsive-table` selectors
   instead of introducing a new per-module component.
2. Use an inner overflow region with `role="region"`, `tabindex="0"`, and an
   accessible name where a table can exceed its container.
3. Keep native/Flux table semantics and existing row actions; the visual layer
   must not add or remove bulk behavior.
4. Scope missing hooks to the modal/legacy tables found by the repository
   inventory; leave terminal palette variables authoritative while sharing only
   generic table behavior.

## Project Structure

```text
specs/003-unified-table-surface/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
└── tasks.md

resources/css/
├── app.css
└── queueing-reference.css

resources/views/livewire/
└── existing table-bearing module views

resources/views/pages/super-admin/
├── academic-year-semester.blade.php
└── placeholder.blade.php

tests/Feature/
└── AdminTablePresentationTest.php
```

**Structure Decision**: Keep the existing single Laravel project structure.
Presentation rules remain in the already-imported CSS contract; Blade changes
are limited to wrapper hooks for views not currently covered.

## Implementation Phases

### Phase 0 — Evidence and contract

- Confirm all table-bearing views and classify shared, assignment-only, modal,
  portal, and terminal-specific tables.
- Record responsive/accessibility guidance and existing selector contracts.
- Add presentation assertions before the implementation changes.

### Phase 1 — Shared presentation

- Add the reference-style table surface overrides to the shared CSS layer so
  all existing `admin-table-panel` tables visibly share the screenshot's dark
  card/header/row hierarchy while retaining light mode.
- Normalize toolbar, action-column, row checkbox, badge, separator, and focus
  presentation using existing data attributes and Flux hooks.
- Keep table overflow inside the existing scroll region and avoid viewport-wide
  overflow.

### Phase 2 — Missing module hooks

- Apply the shared table wrapper/region contract to table-bearing modals,
  legacy portal attendance markup, and legacy Super Admin HTML tables where the
  repository inventory shows no shared hook.
- Preserve existing custom column visibility controls, specialized terminal
  tokens, and all existing actions.

### Phase 3 — Verification and convergence

- Run focused presentation tests and render/cache validation.
- Run relevant Livewire regression tests, Vite build, formatting/diff checks,
  and visual inspection when the browser is available.
- Converge the feature artifacts against the implemented behavior.

## Risks and Mitigations

| Risk | Mitigation |
|---|---|
| Existing Tailwind/Flux selectors override the new table surface | Keep the override in the shared imported CSS layer with scoped selectors and use `!important` only where an existing contract already requires it. |
| A raw table receives Flux-only selectors | Pair Flux data attributes with native `table`, `thead`, `tbody`, `tr`, `th`, and `td` selectors. |
| Wide tables cause page-level overflow | Keep `overflow-x: auto` on the table region and use `min-width: 0`; verify at 320px. |
| Styling assignment grids as bulk surfaces changes behavior | Limit selection-toolbar rules to existing bulk hooks and do not add actions to assignment-only views. |
| Terminal-specific table loses its palette | Do not override its `--terminal-*` colors; only apply generic scroll/focus rules where selectors are explicitly shared. |
| A generic last-child rule aligns a data column as an action column | Prefer explicit `data-col="actions"` selectors and add missing labels only where markup can be changed safely. |

## Complexity Tracking

No constitution violations or new architectural complexity are required.
