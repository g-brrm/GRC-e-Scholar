# Research: Updating Review Modal Alignment

## Decision 1: Reuse the Renewal review workspace pattern

- **Decision**: Adapt the existing Renewal modal structure for Updating instead
  of creating a new modal component.
- **Rationale**: `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`
  already implements the requested compact header, 5/7 workspace, collapsible
  readiness blockers, collapsed submitted snapshot, and focused decision footer.
  Reusing that pattern keeps the two review workflows visually consistent and
  minimizes duplicated layout code.
- **Alternatives considered**: A new Blade component or a full shared review
  component was rejected because this request only needs one sibling view
  aligned and the data/action sections remain workflow-specific.

## Decision 2: Share modal shell sizing through a generic CSS hook

- **Decision**: Add a generic review-workspace class to both review modal shells
  and keep the existing Renewal-specific class/data marker for compatibility.
- **Rationale**: The viewport sizing, flex column shell, padding, and mobile
  breakpoint are identical visual behavior. A shared hook prevents future drift
  without changing unrelated modal rules.
- **Alternatives considered**: Duplicating the exact CSS under an Updating-only
  selector was rejected because the two shells would diverge on the next change.

## Decision 3: Use Updating application context in the right workspace

- **Decision**: The Updating modal's right workspace area will show a focused,
  read-only application context panel rather than Renewal document preview tabs.
- **Rationale**: `ReviewQueue::buildReviewEvidence()` returns no document
  attachments for `UpdatingApplication`; copying Renewal document controls
  would create misleading or undefined behavior. The panel can still use the
  same visual weight and spacing as the Renewal preview area while showing
  purpose, term, submitted time, rule version, and snapshot state.
- **Alternatives considered**: A blank document-preview panel was rejected
  because it adds visual noise without a useful action.

## Decision 4: Keep behavior in the existing Livewire component

- **Decision**: Do not change `ReviewQueue` or `UpdatingApprovalQueue` action
  methods unless the view audit exposes a rendering dependency.
- **Rationale**: The existing component already loads the evidence once on
  `openReview`, revalidates actions, enforces permissions, and clears state on
  `closeReview`. This feature is explicitly a modal alignment change.
- **Alternatives considered**: Refactoring the shared review evidence builder
  was rejected as out of scope and higher risk.
