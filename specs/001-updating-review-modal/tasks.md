---

description: "Task list for aligning the Updating review modal with the Renewal review workspace"
---

# Tasks: Updating Review Modal Alignment

**Input**: Design documents from `/specs/001-updating-review-modal/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, and
`quickstart.md`

**Tests**: Included because the feature changes an interactive Livewire review
surface and the project constitution requires verifiable behavior.

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Confirm the existing review surface and keep the implementation
inside the established Blade/CSS/test boundaries.

- [X] T001 Inspect the Renewal and Updating review entry points in `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`, `resources/views/livewire/review-queues/updating-approval-queue.blade.php`, and `tests/Feature/ScholarshipReviewWorkspaceTest.php` before editing

---

## Phase 2: Foundational (Shared Review Shell)

**Purpose**: Make the modal sizing contract reusable by both review workflows.

- [X] T002 Add the shared review-workspace modal shell hook in `resources/css/app.css` and apply it to both review modal shells in `resources/views/livewire/review-queues/renewal-approval-queue.blade.php` and `resources/views/livewire/review-queues/updating-approval-queue.blade.php`, preserving the existing Renewal-specific marker

**Checkpoint**: Both review workflows use the same viewport-sized shell before
Updating-specific content is changed.

---

## Phase 3: User Story 1 - Scan an Updating application quickly (Priority: P1) 🎯 MVP

**Goal**: Give Updating reviewers the same compact, low-clutter review workspace
as Renewal while retaining Updating-specific evidence.

**Independent Test**: Open a pending Updating application through Livewire and
verify the compact identity header, readiness state, 5/7 review workspace,
current evidence list, collapsed snapshot, focused Updating context area, and
responsive-safe decision frame.

### Tests for User Story 1

- [X] T003 [US1] Add Updating modal layout assertions for the shared workspace, readiness, current evidence, collapsed snapshot, Updating context panel, and decision markers in `tests/Feature/ScholarshipReviewWorkspaceTest.php`

### Implementation for User Story 1

- [X] T004 [US1] Replace the stacked Updating review content with the compact header, readiness treatment, 5/7 evidence workspace, collapsed submitted snapshot, focused Updating application context panel, and responsive inner-scroll structure in `resources/views/livewire/review-queues/updating-approval-queue.blade.php`

**Checkpoint**: User Story 1 is independently demonstrable by opening an
Updating application at wide and narrow viewport sizes.

---

## Phase 4: User Story 2 - Decide without changing workflow rules (Priority: P1)

**Goal**: Keep Updating approval, rejection, readiness, authorization, loading,
and close behavior intact in the aligned decision footer.

**Independent Test**: Exercise the existing Updating approval and rejection
workflow tests after the view change and confirm the modal still exposes only
the permitted actions with the same outcomes.

### Tests for User Story 2

- [X] T005 [US2] Add assertions for Updating action visibility, rejection entry point, approval readiness gating, Return to queue, and Livewire loading targets in `tests/Feature/ScholarshipReviewWorkspaceTest.php`

### Implementation for User Story 2

- [X] T006 [US2] Preserve the existing Updating action bindings, permission checks, rejection reason validation, and close behavior while moving them into the aligned decision area in `resources/views/livewire/review-queues/updating-approval-queue.blade.php`

**Checkpoint**: User Stories 1 and 2 are independently testable and no
UpdatingApprovalQueue or ReviewQueue action method requires a behavior change.

---

## Phase 5: Polish & Cross-Cutting Validation

**Purpose**: Verify the shared visual contract and prevent regressions in both
review workflows.

- [X] T007 [P] Run `php artisan test --compact tests/Feature/ScholarshipReviewWorkspaceTest.php` and `php artisan test --compact tests/Feature/RenewalApprovalQuickWorkflowTest.php` for Updating and Renewal regression coverage
- [X] T008 [P] Run `php artisan view:cache`, `./vendor/bin/pint --test tests/Feature/ScholarshipReviewWorkspaceTest.php`, `npm run build`, and `git diff --check` for rendered-view, formatting, asset, and whitespace validation
- [ ] T009 Run the manual viewport checks in `specs/001-updating-review-modal/quickstart.md` and record any browser-only limitation in the handoff

---

## Phase 6: Convergence

- [ ] T010 Run the wide and narrow viewport checks in `specs/001-updating-review-modal/quickstart.md` when a browser is available; if the environment remains browserless, attach the limitation to the release handoff instead of claiming visual verification (partial, LOW)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies.
- **Foundational (Phase 2)**: Depends on T001 and blocks the modal layout work.
- **User Story 1 (Phase 3)**: Depends on T002; T003 is written before T004.
- **User Story 2 (Phase 4)**: Depends on T004; T005 is written before T006.
- **Polish (Phase 5)**: Depends on T004 and T006.

### User Story Dependencies

- **User Story 1 (P1)**: Depends only on the shared shell task T002.
- **User Story 2 (P1)**: Uses the layout from User Story 1 but preserves existing
  behavior; it does not add a backend dependency.

### Parallel Opportunities

- T007 and T008 can run in parallel after the story tasks complete because they
  are independent verification commands.

## Implementation Strategy

### MVP First

1. Complete T001-T002 to establish the shared modal shell.
2. Complete T003-T004 to align the Updating review workspace.
3. Stop and validate User Story 1 with the focused workspace test and manual
   viewport checks.

### Incremental Delivery

1. Complete T005-T006 to verify the decision footer and preserve existing
   action behavior.
2. Run T007-T009 to validate both Updating and Renewal review workflows.

## Notes

- `[P]` marks verification tasks that can run independently.
- No database, route, permission, Livewire action, or document-storage changes
  are planned for this presentation-only feature.
