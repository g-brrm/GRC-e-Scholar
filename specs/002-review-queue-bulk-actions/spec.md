# Feature Specification: Reference-Style GRC-e-Scholar Bulk Actions

**Feature Branch**: `002-review-queue-bulk-actions`

**Created**: 2026-12-14

**Status**: Draft

**Input**: User description: "Apply the GRC-e-Clearance bulk-action workflow to GRC-e-Scholar while preserving its existing rules and permissions."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Select and process a visible review set (Priority: P1)

As an authorized Updating or Renewal reviewer, I want to select ready records
on the current queue page and approve or reject a selected set together so I do
not have to repeat the same decision flow for every record.

**Why this priority**: It is the core efficiency gain from the reference
system, and the Scholar application already has the authoritative per-record
approval services needed to make it safe.

**Independent Test**: Open an Updating or Renewal queue as an authorized
reviewer, select visible records, confirm approval or rejection, and verify
statuses, audits, notifications, and queue refresh behavior.

**Acceptance Scenarios**:

1. **Given** an authorized reviewer is viewing a pending Updating or Renewal
   queue, **When** they select records on the current page, **Then** the queue
   shows the selection count and exposes only actions allowed for that role.
2. **Given** the reviewer has selected zero or one record, **When** the queue
   renders the selection state, **Then** no bulk-action dropdown is shown; one
   selected record instead explains that another record is required.
3. **Given** the reviewer has selected at least two records, **When** the queue
   renders the selection state, **Then** one Bulk action dropdown exposes the
   permitted actions and a Deselect action.
4. **Given** selected records are ready for approval, **When** the reviewer
   confirms bulk approval, **Then** each record uses its existing approval
   service and the result reports approved and skipped records separately.
5. **Given** selected records require a rejection reason, **When** the reviewer
   submits the bulk rejection form without a valid reason, **Then** no selected
   record is rejected and the validation message remains visible.
6. **Given** the reviewer confirms a valid bulk rejection, **When** processing
   finishes, **Then** the existing rejection status, reason, audit, and Renewal
   notification behavior are preserved.

---

### User Story 2 - Select the current filtered result (Priority: P1)

As a reviewer processing a large queue, I want to select all records matching
the current search, status, readiness, and term filters, then continue through
bounded batches, so I can work through the queue without repeating page-level
selection.

**Why this priority**: The reference system makes result-set selection visible
and understandable. The Scholar implementation must apply that idea without
loading an unbounded selection into the browser or bypassing readiness checks.

**Independent Test**: Apply a filter containing more than one page, select all
matching results, process successive batches, and verify progress, completion,
and skip reasons.

**Acceptance Scenarios**:

1. **Given** the visible page’s actionable rows are selected, **When** the
   reviewer chooses Select all matching, **Then** the queue identifies the
   matching count and enters filtered-selection mode.
2. **Given** filtered selection is active, **When** one bounded batch completes,
   **Then** the queue shows processed and remaining counts and provides a clear
   Continue action when another batch remains.
3. **Given** a selected record becomes finalized, unavailable, or fails a live
   readiness check before its batch runs, **When** the batch is processed,
   **Then** that record is skipped with a reason and other eligible records
   continue processing.
4. **Given** the reviewer changes search, status, readiness, term, or Renewal
   pending/history view, **When** the filter change is applied, **Then** the
   prior selection and in-progress selection scope are cleared.

---

### User Story 3 - Understand partial results (Priority: P2)

As a non-technical reviewer, I want bulk-action progress and exceptions stated
in plain language so I know what completed and what needs attention without
checking database records or repeating a completed action.

**Why this priority**: Bulk work is safe only when partial success, stale data,
and remaining work are visible rather than silently ignored.

**Independent Test**: Run a mixed selection containing ready, blocked, and stale
records, then verify the success summary, skip reasons, loading state, and
selection reset.

**Acceptance Scenarios**:

1. **Given** a batch contains successful and skipped records, **When** it
   completes, **Then** the queue shows separate counts and a plain-language
   reason for every skipped record.
2. **Given** a batch action is loading, **When** the reviewer sees the action
   controls, **Then** they are disabled and show processing feedback.
3. **Given** all batches finish, **When** the summary is shown, **Then** the
   selection is cleared, finalized records leave the pending queue, and a new
   selection can start without stale state.
4. **Given** a reviewer lacks the required permission, **When** they attempt a
   direct bulk action call, **Then** the existing access protection rejects the
   action and no record changes.

### User Story 4 - Use one bulk-action pattern across existing modules (Priority: P1)

As a non-technical administrator, I want the same selection threshold and Bulk
action dropdown across every Scholar module that already supports bulk actions,
so I do not have to learn a different toolbar behavior on each screen.

**In scope**: Updating, Renewal, Devotion, Academic Terms, Administrators,
Departments, Permissions, Roles, Teams, User Access, managed role users,
Scholars, Vouchers, and Attendance Logs. Selection checkboxes used only for
Fellowship/Caregroup assignment are not bulk-action surfaces.

**Acceptance Scenarios**:

1. **Given** a module has no selected records, **When** the module renders,
   **Then** its Bulk action dropdown is hidden.
2. **Given** exactly one record is selected, **When** the module renders,
   **Then** it shows a clear instruction to select one more record and no bulk
   action can be launched from the dropdown.
3. **Given** at least two records are selected, **When** the module renders,
   **Then** one Bulk action dropdown shows only that module’s existing actions.
4. **Given** a module has no existing bulk mutation/export action, **When** a
   user selects assignment rows, **Then** no new bulk action is introduced.

### Edge Cases

- The filters match no records; the queue must show a clear validation message
  and must not enter bulk-processing mode.
- The reviewer deselects an item after selecting the page; the action must use
  the updated selection only.
- A record disappears between selection and processing; it must be reported as
  skipped rather than causing the entire batch to roll back.
- Readiness changes between selection and approval; final service validation is
  authoritative and the record is skipped if it is no longer ready.
- A bulk rejection reason is whitespace-only, too short, or too long; existing
  rejection validation must prevent the action.
- Renewal approval must still auto-verify eligible pending documents, issue one
  voucher, audit the decision, and notify the student exactly as before.
- Renewal history view must never expose pending bulk approval controls.
- One selected record must not expose the bulk-action dropdown; the reviewer
  must be told to select at least one more record.
- Existing protected records, system teams, active terms, and current user
  safeguards must continue to apply after a dropdown action is chosen.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST provide the same 0/1/2+ selection presentation
  across every existing module with a row-level bulk action, reusing existing
  module permissions, actions, and visual conventions.
- **FR-002**: The system MUST allow an authorized reviewer to select eligible
  rows on the current page and see the number selected.
- **FR-003**: The system MUST provide a visible Select all matching action after
  the actionable rows on the current page are selected.
- **FR-004**: The system MUST keep each module’s existing eligibility and
  role-specific permission checks; Updating and Renewal remain governed by
  their live readiness and approval rules.
- **FR-005**: The system MUST process large filtered selections in the existing
  bounded, resumable batches and expose processed and remaining counts after
  each incomplete batch.
- **FR-006**: The system MUST process each selected record independently so a
  stale, unavailable, or ineligible record does not undo valid decisions for
  other records in the same batch.
- **FR-007**: The system MUST report approved records separately from skipped
  records and show a reason for every skipped record.
- **FR-008**: The system MUST require and validate the existing rejection reason
  rules before any bulk rejection changes a record.
- **FR-009**: The system MUST preserve existing authorization, status
  transitions, audit events, notifications, readiness gates, immutable
  snapshot checks, and Renewal voucher side effects.
- **FR-010**: The system MUST clear selection state when the reviewer changes a
  search, status, readiness, term, or queue view filter.
- **FR-011**: The system MUST prevent duplicate submissions while a bulk action
  request is loading and MUST provide visible processing and completion feedback.
- **FR-012**: The system MUST apply the active readiness filter to the filtered
  bulk-selection count, candidate set, remaining count, and final batch scope.
- **FR-013**: The system MUST use the existing database structure, services,
  permissions, audit storage, and synchronous bounded processing model; it MUST
  NOT add a bulk-run schema, queue worker, or external dependency.
- **FR-014**: Bulk controls and result messaging MUST remain usable with
  keyboard navigation, visible focus states, semantic labels, and status text
  that does not rely on color alone.
- **FR-015**: The system MUST hide the Bulk action dropdown when the effective
  selection count is below two, show a plain-language one-selection reminder,
  and expose the dropdown only when at least two records are selected. This is
  a presentation rule; existing server-side authorization and direct action
  validation remain authoritative.

### Key Entities

- **Updating application**: A pending Updating submission under the existing
  scholarship review and readiness rules.
- **Renewal request**: A pending Renewal submission whose final approval may
  issue a voucher and notify the student.
- **Bulk selection scope**: Either explicitly selected page records or all
  records matching the current queue filters.
- **Bulk result**: The current batch’s processed count, remaining count,
  successful decisions, and skipped records with reasons.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: An authorized user can invoke an existing multi-record action in
  every in-scope bulk-action module without repeating the row action one record
  at a time.
- **SC-002**: A filtered result larger than one page can be processed in bounded
  batches with a visible remaining count after every incomplete batch.
- **SC-003**: In mixed selections, every skipped record is represented in the
  result with a reason and eligible records continue processing.
- **SC-004**: Existing permission, readiness, audit, notification, voucher, and
  stale-record tests remain passing after the presentation and scope changes.
- **SC-005**: Changing queue search or filters leaves no previously selected
  record available to the next bulk action.
- **SC-006**: The bulk controls expose no action that the current reviewer role
  cannot perform, while direct unauthorized calls remain rejected.
- **SC-007**: With zero or one selected record, no Bulk action dropdown is
  rendered; with two or more selected records, exactly one dropdown is rendered
  with only the actions allowed for that reviewer.

## Assumptions

- Updating and Renewal queues remain the source of truth for scholarship
  readiness and final approval rules; bulk actions continue to call those rules
  rather than duplicate them.
- The reference project’s durable background run history and retry tables are
  not copied because this project’s existing operating decision is synchronous
  bounded processing without a required queue worker.
- Bulk approval remains limited to Updating and final Renewal approval, as
  documented by the existing scholarship operations design. Other in-scope
  modules only expose their already-existing bulk actions; no new approval or
  mutation capability is introduced.
- Existing routes, role assignments, audit storage, notifications, database
  tables, and component conventions remain unchanged.
- The reference project’s minimum-two rule applies to the Scholar presentation
  only. Existing direct Livewire/service methods may continue to support one
  record where current tests and business rules require it.
