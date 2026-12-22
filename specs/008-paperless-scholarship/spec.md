# Feature Specification: Paperless Scholarship Workflows

**Feature Branch**: `008-paperless-scholarship`

**Created**: 2026-12-17

**Status**: Draft

**Input**: User description: Reduce clicks and paper across scholarship applications, review queues, notifications, and vouchers while retaining human review, authorization, and auditability.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Students and reviewers stay informed (Priority: P1)

Students receive one in-app notification when an application decision, rejected renewal document, duty assignment, or voucher event occurs. Students can see the current progress of their application in one place. Reviewers receive a daily summary of pending and overdue work.

**Why this priority**: Clear status and timely decisions reduce follow-up messages and help students complete the next required step.

**Independent Test**: Trigger each supported decision and verify one database notification per event; compare the application tracker and reviewer digest with the underlying records.

**Acceptance Scenarios**:

1. **Given** an application decision is recorded, **When** the decision commits, **Then** the student receives one matching in-app notification with the decision and relevant reason.
2. **Given** a renewal document is rejected, **When** the rejection commits, **Then** the student receives the document type and rejection reason and can identify the replacement step.
3. **Given** a student has an application in progress, **When** they open the application hub, **Then** they see submitted, documents verified, approved, and voucher-issued progress based on current records.
4. **Given** reviewers have pending work, **When** the daily digest runs, **Then** each eligible reviewer sees counts for pending updating applications, documents to verify, renewals ready for approval, and items at least three days overdue.

---

### User Story 2 - Students submit and reviewers process updating applications efficiently (Priority: P1)

Students can see the exact compliance requirements they still need, correct a rejected application while its cycle remains open, and track each attempt. Reviewers can approve ready applications in batches, reject with a clear reason, and correct or reverse a decision with a reason. A cycle may optionally approve a fully compliant updating application automatically; that setting is off by default. Renewal applications always remain subject to human review.

**Why this priority**: Updating decisions are frequent and readiness is already computed from existing compliance evidence; surfacing blockers and batching ready work removes repeated navigation without weakening review controls.

**Independent Test**: Submit an incomplete and a complete updating application, verify missing-requirement guidance, quick approval, batch revalidation, rejected resubmission history, optional auto-approval, and role-restricted reasoned reversal.

**Acceptance Scenarios**:

1. **Given** an updating application is ready and has status submitted, **When** an authorized reviewer opens its actions, **Then** Quick Approve is available and rechecks readiness before approval.
2. **Given** multiple ready applications match the current filter, **When** a reviewer confirms Approve all ready, **Then** the system shows the count, processes at most 25 at a time, and re-evaluates compliance before each approval.
3. **Given** a student lacks one or more requirements, **When** they try to submit, **Then** the page identifies each missing requirement and links to its relevant page.
4. **Given** an application was rejected and its cycle is open, **When** the student resubmits, **Then** the new attempt is recorded without erasing the prior attempt or review.
5. **Given** a cycle has automatic approval enabled, **When** a fully compliant updating application is submitted, **Then** it is marked as system-approved, audited, and visible under its dedicated filter; renewal is never auto-approved.
6. **Given** a policy reference is missing, **When** an administrator configures the cycle or a reviewer views a blocked application, **Then** a clear warning explains that review is blocked pending the policy reference.
7. **Given** a decision needs correction, **When** a permitted role reopens or reverses it with a reason, **Then** the reason and before/after state are retained in the audit history.

---

### User Story 3 - Students reuse renewal documents and reviewers handle exceptions (Priority: P1)

Students upload a grade slip and old certificate of registration once. Starting a renewal attaches the latest valid files for the applicable terms so the student only reviews and submits. Renewal documents remain manually reviewed. A student can replace a rejected document and resubmit the same renewal while the window is open. Reviewers can approve the next item or process a batch of verified and compliant renewals. An approved renewal may be reversed only with a reason and only when its voucher has not been redeemed.

**Why this priority**: Renewal is the most repetitive paper flow, and document reuse reduces duplicate uploads while preserving human verification.

**Independent Test**: Reuse valid legacy and new documents for a renewal, replace one rejected document, resubmit the same request, approve a batch with live revalidation, and verify reversal behavior for issued versus redeemed vouchers.

**Acceptance Scenarios**:

1. **Given** valid documents exist for the applicable terms, **When** a student starts renewal, **Then** those files are attached for review and the student can submit without uploading duplicates.
2. **Given** a reviewer rejects one renewal document with a reason, **When** the student replaces it, **Then** only that document is replaced, the previous review remains in history, and the same renewal can be resubmitted while open.
3. **Given** verified and compliant renewals match the reviewer’s filter, **When** the reviewer confirms bulk approval, **Then** processing is chunked and each item’s compliance is checked again immediately before approval.
4. **Given** an approved renewal has an issued, unredeemed voucher, **When** an authorized reviewer reverses the approval with a reason, **Then** the voucher is voided and the reversal is audited.
5. **Given** an approved renewal’s voucher was redeemed, **When** a reversal is attempted, **Then** the action is blocked and the renewal remains approved.

---

### User Story 4 - Staff redeem and students present vouchers digitally (Priority: P2)

Students can present a voucher QR code on their phone. Authorized staff can scan, type, or use scanner input to find a voucher, review the scholar and voucher details, and confirm redemption once. Staff can search by scholar name, user code, or short voucher reference. Voided vouchers can be reissued with a reason while retaining the old voucher in history. Expired vouchers are clearly identified and recorded.

**Why this priority**: Digital presentation removes printing and makes redemption faster, while explicit confirmation and retained history protect against mistaken or duplicate redemption.

**Independent Test**: Present and redeem a voucher through each input mode; verify expired, void, already redeemed, unauthorized, reversal, reissue, and audit outcomes.

**Acceptance Scenarios**:

1. **Given** a student has an active voucher, **When** they open their vouchers page on a phone, **Then** they can present its QR code without printing.
2. **Given** authorized staff scan or enter a code, **When** a matching voucher is found, **Then** the scholar name, user code, term, and voucher status appear before a single redemption confirmation.
3. **Given** a voucher is already redeemed, void, or expired, **When** staff look it up, **Then** the page explains that state and does not redeem it.
4. **Given** a renewal has a voided voucher, **When** an authorized staff member reissues it with a reason, **Then** a new code is issued and the former voucher remains void in history.
5. **Given** an issued voucher passes its expiry date, **When** the daily expiry process runs, **Then** its status changes to expired and an audit entry is recorded.

### Edge Cases

- Compliance changes between the batch count and processing; items that are no longer ready are skipped with a recorded reason.
- The approval policy reference is blank; no approval path treats that as ready.
- A student resubmits at the same time as another request; the existing application remains the single current record and both attempts remain distinguishable.
- A legacy document is missing from storage or fails verification; renewal startup does not attach it as valid and clearly identifies the missing document.
- A document is replaced after rejection; its earlier file and reviewer decision remain recoverable in history.
- Two staff members scan the same voucher concurrently; at most one redemption succeeds.
- A reversal races with redemption; the final state must not permit a redeemed voucher to be voided as part of a renewal reversal.
- A reviewer lacks the required position or permission; server-side actions remain denied even if invoked directly.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Students MUST receive one in-app notification for each supported application decision, renewal-document rejection, duty assignment, and voucher lifecycle event; no email notification is sent.
- **FR-002**: Reviewers MUST receive a daily digest with counts for pending updating applications, renewal documents awaiting verification, renewals ready for approval, and items overdue by at least three days.
- **FR-003**: The application hub MUST show a student’s current progress through submission, document verification, approval, and voucher issuance based on existing application records.
- **FR-004**: Updating readiness MUST be evaluated on the server before every individual or bulk approval.
- **FR-005**: Reviewers MUST be able to approve all ready updating applications in the current filter, with a confirmed count and batches no larger than 25.
- **FR-006**: Updating rejections MUST require a reason; reviewers MUST be able to choose a preset or enter free text.
- **FR-007**: Students MUST see each missing updating requirement and a link to the relevant action page before submission.
- **FR-008**: Rejected updating applications MUST be resubmittable while their cycle is open, with each attempt and reviewer decision retained and numbered.
- **FR-009**: A missing approval policy reference MUST be clearly warned to administrators and reviewers and MUST block approval.
- **FR-010**: Automatic updating approval MUST be an explicit cycle-level option, disabled by default, restricted to fully compliant submissions, and identifiable as a system decision.
- **FR-011**: Renewal MUST remain manually reviewed even when updating automatic approval is enabled.
- **FR-012**: Starting renewal MUST reuse the latest valid grade slip and applicable old certificate of registration, preserving their source files and provenance.
- **FR-013**: A rejected renewal document MUST be replaceable individually; its reason and prior version MUST remain available, and the same renewal MUST be resubmittable while the window is open.
- **FR-014**: Reviewers MUST be able to approve the next ready renewal and batch approve verified, compliant renewals with live revalidation and batches no larger than 25.
- **FR-015**: Updating and renewal queues MUST identify waiting time and support an overdue filter for items at least three days old.
- **FR-016**: Authorized users MUST be able to reopen or reverse updating decisions and reverse renewal approvals with a required reason; renewal reversal MUST be blocked after voucher redemption and MUST void an unredeemed voucher.
- **FR-017**: Students MUST be able to present a voucher QR code without printing.
- **FR-018**: Authorized staff MUST be able to look up and redeem vouchers using camera, typed, or scanner input, with one confirmation after seeing the scholar and voucher details.
- **FR-019**: Voucher lookup MUST support scholar name, user code, and a short human-readable voucher reference while keeping the full voucher code encrypted and hashed.
- **FR-020**: Voided vouchers MUST be reissuable with a required reason and a new code while the previous voucher remains in history.
- **FR-021**: Expired vouchers MUST be marked by a daily process and each expiry MUST be audited.
- **FR-022**: Every important mutation MUST be authorized at the server action boundary and recorded in the security audit log; bulk and destructive actions MUST require explicit confirmation.
- **FR-023**: Super Admin and positioned `scholar_head` and `assistant` admins MUST be permitted for the specified review, override, reversal, and voucher operations; unpositioned admins and other roles MUST remain blocked.
- **FR-024**: All student and reviewer pages MUST remain usable on mobile and show loading, success, and actionable error states for long-running actions.

### Key Entities *(include if feature involves data)*

- **Updating application attempt**: A numbered submission and decision history for the current student/cycle application.
- **Renewal document**: A student file and its verification outcome, replacement history, and source provenance.
- **Reviewer digest**: A daily summary of pending and overdue scholarship work for an eligible reviewer.
- **Voucher issuance**: One issued code and its lifecycle state, short reference, and relation to a renewal and prior issuance.
- **Security audit entry**: The actor, action, reason, affected record, and before/after details for important changes.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Each supported decision or voucher event produces exactly one corresponding in-app student notification.
- **SC-002**: A reviewer can process up to 25 currently ready applications from one confirmed bulk action, with every approval revalidated at processing time.
- **SC-003**: A student with reusable valid renewal documents can submit renewal without uploading those same files again.
- **SC-004**: A student can present an active voucher without printing, and staff can complete redemption with one confirmation after lookup.
- **SC-005**: All unauthorized role-matrix cases are rejected server-side, and every approved override, reversal, redemption, reissue, and expiry has an audit entry.
- **SC-006**: No renewal is approved automatically, and updating automatic approval remains disabled unless an administrator explicitly enables it for a cycle.

## Assumptions

- “Admin” for the specified operations means a positioned `scholar_head` or `assistant`; an unpositioned admin is not authorized.
- The existing current updating application and renewal request remain the single current records; attempt and document history is retained additively.
- Only documents considered valid by the existing compliance/readiness rules are reused.
- Existing private document storage and voucher QR generation remain the source of truth; no package or email provider is added.
- Daily digest, expiry, and queued notification delivery require the application scheduler and queue worker to be operational where configured.
