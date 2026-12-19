---

description: "Implementation tasks for the unified reference-style table surface"

---

# Tasks: Unified Reference-Style Table Surface

**Input**: Design documents from `/specs/003-unified-table-surface/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, and
`quickstart.md`

**Tests**: Required. This feature changes shared table presentation and wrapper
semantics, so the existing Pest presentation coverage must be extended before
implementation is considered complete.

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Confirm the scoped table inventory and preserve the dirty-worktree
boundary before presentation changes.

- [X] T001 Inventory all table-bearing views and classify shared, modal, portal,
  legacy, assignment-only, and terminal-specific tables in
  `resources/views/livewire`, `resources/views/portal/partials`, and
  `resources/views/pages/super-admin`.
- [X] T002 Record the existing `admin-table-panel`,
  `data-responsive-table`, `data-col="actions"`, and bulk-toolbar contracts in
  `tests/Feature/AdminTablePresentationTest.php` without changing business
  behavior.

## Phase 2: Foundational (Blocking Presentation Contract)

**Purpose**: Establish one shared CSS contract that all user stories consume.

- [X] T003 [P] Add failing source assertions for the reference table surface,
  stronger dark separators, explicit action-cell alignment, named scroll
  regions, and the legacy/modal wrapper hooks in
  `tests/Feature/AdminTablePresentationTest.php`.
- [X] T004 Define the final shared table surface override in
  `resources/css/app.css` using the existing `admin-table-panel` and
  `data-responsive-table` hooks; cover dark/light surfaces, header/body
  separators, row hover, cell rhythm, status/badge readability, toolbar and
  action-column alignment, and `:focus-visible`/touch-safe controls.
- [X] T005 Keep wide tables inside their existing scroll regions in
  `resources/css/app.css`; preserve terminal-specific `--terminal-*` colors and
  restore vertical scrolling for any table wrapper that also has
  `data-table-scroll-y`.

## Phase 3: User Story 1 - Read and act on any module table (P1) 🎯 MVP

**Goal**: Make every existing module table visibly follow the reference surface
without changing its data or actions.

**Independent Test**: Render representative Scholars, Academic Terms,
Administrators, Departments, User Access, Updating/Renewal, and Attendance
tables and confirm the shared card/header/row/action treatment is visible.

### Tests for User Story 1

- [X] T006 [US1] Add presentation assertions in
  `tests/Feature/AdminTablePresentationTest.php` that representative Flux and
  raw HTML tables retain their semantic table markup and receive the shared
  hooks.

### Implementation for User Story 1

- [X] T007 [P] [US1] Add `admin-table-panel` and named scroll-region hooks to
  the Teams members table in `resources/views/livewire/teams.blade.php` while
  preserving member/role/action columns and leader restrictions.
- [X] T008 [P] [US1] Add the shared table/scroll hook to the Activity attendance
  table in `resources/views/livewire/attendance-review-table.blade.php` while
  preserving searchable attendance toggles and the existing vertical scroll.
- [X] T009 [P] [US1] Add the shared table hook and named scroll region to the
  portal attendance table in `resources/views/portal/partials/attendance-log-table.blade.php`
  without changing status resolution or pagination.
- [X] T010 [P] [US1] Add the shared panel/scroll hooks to the legacy Academic
  Terms and Departments tables in
  `resources/views/pages/super-admin/academic-year-semester.blade.php` and
  `resources/views/pages/super-admin/placeholder.blade.php` without changing
  their existing static actions or column controls.
- [X] T011 [US1] Mark the existing action columns explicitly with
  `data-col="actions"` in `resources/views/livewire/scholarship-attendance-sessions.blade.php`
  and `resources/views/livewire/student-duty-assignments.blade.php` so the
  shared alignment rule cannot mistake a final data column for an action cell.

**Checkpoint**: All table families have the same visible surface, and existing
module-specific actions remain present.

## Phase 4: User Story 2 - Preserve module-specific work (P1)

**Goal**: Verify that styling changes do not alter permissions, actions, or
  workflow states.

**Independent Test**: Run the focused presentation, role/access, review-queue,
  and render suites and compare restricted/full-role table output.

### Tests for User Story 2

- [X] T012 [P] [US2] Extend `tests/Feature/AdminTablePresentationTest.php` to
  assert existing bulk component hooks, action dropdown hooks, empty-state
  hooks, and module-specific action cells remain in place.
- [X] T013 [P] [US2] Run the focused role and module render coverage in
  `tests/Feature/SuperAdminModulesAccessTest.php`,
  `tests/Feature/SuperAdminModuleRenderTest.php`, and
  `tests/Feature/ScholarUiBlueprintTest.php` after the shared presentation
  changes.

### Implementation for User Story 2

- [X] T014 [US2] Review the final selectors in `resources/css/app.css` and
  confirm they do not target assignment-only grids, terminal-specific table
  tokens, modal buttons, or row handlers; adjust only scoped selectors if a
  regression is found.

**Checkpoint**: Existing permissions, actions, statuses, empty states, and
pagination remain unchanged and verified.

## Phase 5: User Story 3 - Use tables on narrow screens and with a keyboard (P2)

**Goal**: Keep table regions scrollable, named, focusable, and usable at narrow
screen widths without page-level overflow.

**Independent Test**: Verify a 320px table viewport and keyboard navigation on a
representative Flux table, raw table, and table-bearing modal.

### Tests for User Story 3

- [X] T015 [US3] Add responsive contract assertions in
  `tests/Feature/AdminTablePresentationTest.php` for `overflow-x: auto`, named
  `role="region"`/`tabindex="0"` wrappers, visible focus selectors, and the
  absence of the old card-transform contract.

### Implementation for User Story 3

- [X] T016 [US3] Verify and correct the named scroll-region markup in the
  affected modal, portal, and legacy table views without adding page-wide
  overflow or replacing tables with card layouts.
- [X] T017 [US3] Verify the final table rules in
  `resources/css/app.css` against keyboard focus, reduced motion, coarse
  pointer, light theme, and terminal-table fallback behavior.

**Checkpoint**: Wide content scrolls inside the table region and every existing
interactive table control remains reachable.

## Phase 6: Polish and Verification

**Purpose**: Validate the complete feature and close the Spec Kit loop.

- [X] T018 Run `php artisan test --compact tests/Feature/AdminTablePresentationTest.php`
  and the relevant review, role/access, and render suites from
  `specs/003-unified-table-surface/quickstart.md`.
- [X] T019 Run `php artisan view:cache`, `./vendor/bin/pint --test` on touched
  PHP/Blade tests, `npm run build`, and `git diff --check`; record exact output
  and any pre-existing warning.
- [X] T020 Perform a browser visual check of representative tables in dark and
  light themes at desktop and narrow widths; record any unverified browser
  limitation in the handoff.
- [X] T021 Run Spec Kit convergence against
  `specs/003-unified-table-surface/spec.md`, `plan.md`, and `tasks.md`, then
  append only evidence-backed gaps if any requirement remains unmet.

## Dependencies & Execution Order

- **Phase 1**: No code dependency; inventory precedes implementation.
- **Phase 2**: Depends on Phase 1; blocks user-story work.
- **User Story 1 (P1)**: Depends on Phase 2 and is the MVP.
- **User Story 2 (P1)**: Depends on the shared CSS and wrapper changes from US1.
- **User Story 3 (P2)**: Depends on the shared CSS and wrapper changes from US1;
  it can be checked in parallel with US2 after the shared contract exists.
- **Phase 6**: Depends on all implementation and focused verification tasks.

### Parallel Opportunities

- T007–T010 touch disjoint view files and can be reviewed in parallel after
  T003–T005 establish the shared contract.
- T012 and T013 can run in parallel after the view changes are complete.
- T015 and T016 can be prepared in parallel, but browser verification remains a
  final integrated check.

## Implementation Strategy

### MVP First

1. Complete the inventory and shared CSS contract.
2. Cover the missing table wrappers.
3. Run the presentation suite and inspect Scholars plus one raw table.

### Incremental Delivery

1. Shared CSS makes the existing panels consistent.
2. Missing wrapper hooks make modal/portal/legacy tables visible under the same
   contract.
3. Verification confirms no business or authorization behavior changed.

## Notes

- No database migration, route, model, Livewire action, or dependency is part of
  this feature.
- Assignment-only attendance checkboxes remain record-level controls, not bulk
  action surfaces.
- Browser Control verified the Scholars table in the authenticated desktop dark
  theme, including the 0/1/2+ selection threshold and bulk dropdown. The local
  headless audit could not run because Chrome/Chromium is not installed, so
  narrow-width and light-theme screenshots remain unverified in this session.
