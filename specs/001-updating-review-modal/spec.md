# Feature Specification: Updating Review Modal Alignment

**Feature Branch**: `001-updating-review-modal`

**Created**: 2026-12-12

**Status**: Draft

**Input**: User description: "Palitan din ang Review Updating Application modal para kapareho ng Renewal review modal."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Scan an Updating application quickly (Priority: P1)

As a scholarship reviewer, I want the Updating application review modal to use
the same compact workspace pattern as Renewal so I can identify the student,
see approval readiness, and scan current evidence without wading through
repeated cards or a tall scrolling form.

**Why this priority**: The modal is the primary review surface. A consistent,
compact layout reduces visual clutter and makes the decision path easier to
understand.

**Independent Test**: Open a pending Updating application and verify that the
modal presents a compact identity header, a two-area review workspace, a
readiness state, current evidence, and a collapsed submitted snapshot within
the viewport.

**Acceptance Scenarios**:

1. **Given** a reviewer opens a pending Updating application, **When** the
   review modal appears, **Then** the student identity, user code, department,
   term, submission date, and readiness state are visible in a compact header.
2. **Given** the Updating application has current compliance evidence, **When**
   the reviewer scans the modal, **Then** the evidence is shown as a concise
   status list with complete and attention states that do not rely on color
   alone.
3. **Given** the Updating application has a submitted evaluation snapshot,
   **When** the modal opens, **Then** the snapshot is available as a collapsed
   secondary section and can be expanded without changing its stored values.
4. **Given** a narrow viewport, **When** the reviewer opens the modal, **Then**
   the layout remains usable within the viewport without accidental horizontal
   scrolling.

---

### User Story 2 - Decide without changing workflow rules (Priority: P1)

As a scholarship reviewer, I want the Updating modal's existing approval and
rejection actions to remain clear and available in the new layout so I can
finish a review without learning a different workflow.

**Why this priority**: Visual alignment must not weaken the existing approval
gates, rejection requirement, authorization checks, or close behavior.

**Independent Test**: From the aligned Updating modal, exercise Return to queue,
Reject, rejection confirmation, and Approve for authorized and unauthorized
reviewers; verify that the existing outcomes and readiness restrictions remain
unchanged.

**Acceptance Scenarios**:

1. **Given** an Updating application is not ready, **When** the reviewer opens
   the modal, **Then** approval remains unavailable and the blocking reasons
   remain inspectable.
2. **Given** the reviewer has review permission, **When** they choose Reject,
   **Then** the compact decision area reveals a required rejection reason and
   rejects only after the reason is provided.
3. **Given** the reviewer has approval permission and the application is ready,
   **When** they choose Approve, **Then** the existing Updating approval action
   completes and the modal closes as before.
4. **Given** the reviewer closes the modal or completes an action, **When** the
   queue is shown again, **Then** the selected review state is cleared and no
   stale application evidence remains visible.

### Edge Cases

- The submitted snapshot is missing or malformed; the modal must identify it as
  unavailable or incomplete and must not present it as current approval proof.
- Current evidence is empty or unavailable; the evidence area must show a clear
  empty state without breaking the decision footer.
- A reviewer lacks approval or review permission; the corresponding action
  must remain unavailable according to the existing authorization behavior.
- A record becomes finalized between opening the modal and submitting an action;
  the existing validation error must be shown and the stale record must not be
  overwritten.
- The viewport is shorter than the modal workspace; only the intended inner
  areas may scroll while the modal header and decision area remain usable.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The Updating review modal MUST use the same compact identity
  header, readiness treatment, two-area workspace, collapsed submitted snapshot,
  and focused decision-area hierarchy used by the Renewal review modal.
- **FR-002**: The modal MUST preserve Updating-specific application details and
  current compliance evidence, including student, department, term, purpose,
  submission, rule version, and evaluation snapshot information.
- **FR-003**: The modal MUST show current evidence as a concise status list with
  readable labels, values, units, and non-color status indicators.
- **FR-004**: The submitted snapshot MUST be secondary by default, expandable
  on demand, and read-only.
- **FR-005**: The modal MUST provide an Updating-specific focused context area
  when no Renewal documents exist, rather than displaying Renewal-only document
  controls or misleading empty document actions.
- **FR-006**: The modal MUST keep the existing Updating approval, rejection,
  readiness, authorization, validation, and close behavior unchanged.
- **FR-007**: The modal MUST remain usable on narrow and short viewports without
  accidental horizontal scrolling or loss of the decision controls.
- **FR-008**: The implementation MUST preserve accessible dialog semantics,
  keyboard close behavior, visible focus states, and loading feedback for
  actions.

### Key Entities

- **Updating application**: A scholarship Updating submission under review,
  including its student, term, purpose, status, rule snapshot, and evaluation
  snapshot.
- **Current compliance evidence**: Read-only, current attendance and activity
  results used to determine whether the application is ready for approval.
- **Submitted evaluation snapshot**: The immutable evidence captured when the
  Updating application was submitted.
- **Review decision**: An authorized approval or rejection action with its
  existing validation and audit behavior.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: At a wide viewport, reviewers can see the identity header, the
  readiness state, the current evidence list, and the decision controls without
  scrolling the outer modal frame.
- **SC-002**: At least 95% of the modal's review information remains available
  within two clearly separated areas, with submitted snapshot details hidden
  until requested.
- **SC-003**: All existing Updating approval and rejection workflow checks pass
  with the aligned modal, including authorization, readiness, validation, and
  stale-record protection.
- **SC-004**: On a narrow viewport, reviewers can reach Return to queue and any
  permitted decision action without horizontal scrolling.
- **SC-005**: Reviewers can distinguish ready, blocked, complete, incomplete,
  and unavailable states from text and structure without relying on color alone.

## Assumptions

- The existing Updating review evidence and action methods remain the source of
  truth; this feature changes presentation and does not change approval policy.
- Updating applications do not use Renewal document attachments, so the right
  workspace area will present Updating application context instead of Renewal
  document preview controls.
- Existing queue permissions, routes, notification behavior, and audit logging
  remain unchanged.
- The project already provides the modal backdrop, Livewire state, and styling
  tokens used by the Renewal review modal.
