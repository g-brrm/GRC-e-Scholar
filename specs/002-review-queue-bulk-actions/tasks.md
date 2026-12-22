---

description: "Implementation tasks for reference-style Scholarship bulk actions"

---

# Tasks: Reference-Style GRC-e-Scholar Bulk Actions

**Input**: Design documents from `/specs/002-review-queue-bulk-actions/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, and
`quickstart.md`

**Tests**: Required. This feature changes Livewire selection behavior and must
be covered by Pest feature tests before implementation is considered complete.

## Phase 1: Setup and boundaries

- [X] T001 Confirm all existing bulk-action surfaces, the no-schema constraint,
  and existing dirty worktree boundaries against the relevant Livewire classes,
  views, and current bulk tests.

## Phase 2: User Story 1 - Select and process a visible review set (P1)

**Goal**: Make the existing page selection and bulk result surface read like
the reference workflow without changing approval or rejection rules.

### Tests first

- [X] T002 [US1] Add/extend Pest assertions in
  `tests/Feature/ScholarshipBulkApprovalTest.php` for the authorized Updating
  toolbar, selected count, clear-selection action, approval result, and existing
  rejection path.
- [X] T003 [US1] Add/extend Pest assertions in
  `tests/Feature/ScholarshipBulkApprovalTest.php` that Renewal history mode
  does not expose pending bulk approval controls and that existing role gates
  remain unchanged.

### Implementation

- [X] T004 [US1] Update
  `resources/views/livewire/review-queues/updating-approval-queue.blade.php`
  with reference-style selection-scope messaging, explicit clear/deselect
  affordance, stable semantic/data hooks, and loading feedback while preserving
  existing Livewire actions and rejection modal.
- [X] T005 [US1] Update
  `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`
  with the same selection-scope and result presentation for pending Renewal
  requests while keeping history and queue-specific document behavior intact.

## Phase 3: User Story 2 - Select the current filtered result (P1)

**Goal**: Ensure Select all matching uses the active readiness filter in its
count, candidate set, cursor progress, and completion state.

### Tests first

- [X] T006 [US2] Add a failing Pest scenario in
  `tests/Feature/ScholarshipBulkApprovalTest.php` proving that a `ready`
  readiness filter selects/counts only ready records and does not scan blocked
  records as part of the filtered result.
- [X] T007 [US2] Add a Pest scenario in
  `tests/Feature/ScholarshipBulkApprovalTest.php` proving that changing the
  readiness filter clears filtered selection mode, cursor, pending IDs, and
  result progress before another action.

### Implementation

- [X] T008 [US2] Update
  `app/Livewire/ReviewQueues/ReviewQueue.php` so filtered-selection totals,
  candidate batches, and remaining counts apply the active readiness filter
  without changing the existing 25-record cursor behavior for the default
  `all` scope.
- [X] T009 [US2] Preserve the existing server-side scope and final service
  checks in `app/Livewire/ReviewQueues/ReviewQueue.php`; add or adjust only the
  smallest skip/result handling needed for filtered readiness boundaries.

## Phase 4: User Story 3 - Understand partial results (P2)

**Goal**: Make partial completion and skipped-record reasons obvious and avoid
duplicate submissions.

### Tests first

- [X] T010 [US3] Add/extend Pest assertions in
  `tests/Feature/ScholarshipBulkApprovalTest.php` for processed/remaining
  counts, Continue visibility after a partial batch, skip reasons, and cleared
  selection after the final batch.

### Implementation

- [X] T011 [US3] Align the Updating and Renewal result/status markup with the
  existing `role="status"`, `wire:loading`, disabled-state, and visible-focus
  conventions without adding a new dependency.

## Phase 5: Verification and convergence

- [X] T012 Run the focused Pest bulk, Renewal workflow, review workspace, and
  role/access tests from `specs/002-review-queue-bulk-actions/quickstart.md`.
- [X] T013 Run `php artisan view:cache`, `./vendor/bin/pint --test`, `git diff --check`,
  and `npm run build`; record exact results and any pre-existing failures.
- [X] T014 Run Spec Kit convergence checks and append only evidence-backed gaps
  to this task list if the implementation does not satisfy the specification.

## Phase 6: Reference dropdown correction

- [X] T015 Update the Updating and Renewal selection surfaces so the Bulk
  action dropdown is hidden for zero/one selection, shows a one-selection
  reminder, and opens at two or more selected records.
- [X] T016 Add Livewire render assertions for the zero/one/two-selection
  states and keep the existing role/action gates covered.
- [X] T017 Rerun the focused and related regression suites, view compilation,
  formatting, build, diff checks, and Spec Kit convergence after the dropdown
  correction.

## Phase 7: Apply the shared pattern to all existing bulk-action modules

- [X] T018 Inventory existing row-level bulk actions and exclude assignment-only
  selection forms.
- [X] T019 Add the shared `x-bulk-action-menu` Blade component for the 0/1/2+
  presentation rule.
- [X] T020 Apply the shared component to all in-scope admin, scholarship,
  voucher, user, term, team, review, Devotion, and attendance bulk surfaces
  while preserving each module’s existing action and permission checks.
- [X] T021 Add presentation coverage for a standalone admin bulk module and run
  the full in-scope bulk regression suite.

## Dependencies and execution order

- T001 precedes all implementation work.
- T002/T003 must be written before T004/T005.
- T006/T007 must be written before T008/T009.
- T010 must be written before T011.
- T012/T013 follow implementation; T014 is last.
- T004 and T005 touch separate views and can be reviewed independently after
  their tests, but both depend on the existing shared component state.

## Scope guard

Do not add `BulkActionRun` models, migrations, jobs, retry/history UI, queue
workers, routes, new permissions, or changes to the Renewal authority matrix.
Do not introduce bulk actions to assignment-only selection forms.
