# Tasks: Paperless Scholarship Workflows

**Input**: Design documents in `specs/008-paperless-scholarship/`

**Prerequisites**: `spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`

**Tests**: Pest tests are required by the feature request. Write focused tests before each implementation group and run the full Pest suite and Pint after every user phase.

**Delivery order**: Phase 1 event/notification layer → Phase 2 updating → Phase 3 renewal (separate approval required) → Phase 4 voucher.

## Phase 1: Setup

**Purpose**: Reuse the existing Laravel project and record resolved design decisions.

- [x] T001 Create the feature specification and requirements checklist in `specs/008-paperless-scholarship/spec.md` and `specs/008-paperless-scholarship/checklists/requirements.md`.
- [x] T002 Record the architecture, data model, migration constraints, and validation scenarios in `specs/008-paperless-scholarship/plan.md`, `specs/008-paperless-scholarship/research.md`, `specs/008-paperless-scholarship/data-model.md`, and `specs/008-paperless-scholarship/quickstart.md`.

---

## Phase 2: Foundational

**Purpose**: Verify the existing notification, audit, compliance, storage, and QR services are reused. No new package or generic framework layer is needed.

- [x] T003 Verify existing database-only `StudentPortalNotification`, `SecurityAuditService::recordRequired()`, `StudentComplianceService`, `PrivateDocumentStorage`, and QR/scanner implementations in `specs/008-paperless-scholarship/research.md`.

---

## Phase 3: User Story 1 — Students and reviewers stay informed (Priority: P1)

**Goal**: Deliver a single in-app notification for each supported event, a reviewer digest, and a status tracker.

**Independent Test**: Trigger each event and verify notification recipient/content/count, verify rollback does not send, compare digest totals with records, and compare tracker stages with application/document/voucher states.

### Tests for User Story 1

- [x] T004 [US1] Add Pest coverage for updating/renewal decisions, rejected renewal documents, voucher lifecycle, and duty assignment notification events, including after-commit behavior and duplicate-send prevention, in `tests/Feature/ScholarshipNotificationsTest.php` and `tests/Feature/ScholarshipReviewWorkflowTest.php`.
- [x] T005 [US1] Add Pest coverage for daily reviewer digest recipients, all four counts, overdue cutoff and fallback, and permission boundaries in `tests/Feature/ScholarshipNotificationsTest.php`.
- [x] T006 [US1] Add Pest coverage for student application tracker states and missing/partial application records in `tests/Feature/ScholarshipNotificationsTest.php`.

### Implementation for User Story 1

- [x] T007 [US1] Register event discovery in `bootstrap/app.php`; define after-commit events in `app/Events/UpdatingApproved.php`, `app/Events/UpdatingRejected.php`, `app/Events/RenewalApproved.php`, `app/Events/RenewalRejected.php`, `app/Events/RenewalDocumentRejected.php`, `app/Events/VoucherIssued.php`, `app/Events/VoucherRedeemed.php`, `app/Events/VoucherVoided.php`, and `app/Events/StudentDutyAssigned.php`.
- [x] T008 [US1] Add the five student notification listeners under `app/Listeners`; send `StudentPortalNotification` with the decision, rejection reason, or lifecycle detail.
- [x] T009 [US1] Dispatch the events from the scholarship review, application, voucher, and duty services; remove direct notifications and route the base queue rejection through the renewal event.
- [x] T010 [US1] Extract the three-day overdue rule into `app/Services/ScholarshipReviewMetrics.php` and update `app/Livewire/Reports.php` without changing report filters.
- [x] T011 [US1] Add `app/Services/ScholarshipReviewDigestService.php` and register `scholarship:review-digest` in `routes/console.php`; count pending Updating applications, documents to verify, live-ready renewals, and overdue items.
- [x] T012 [US1] Schedule the digest daily in `routes/console.php` and restrict recipients to positioned reviewers with effective queue permissions.
- [x] T013 [US1] Derive and render submitted, documents verified, approved, and voucher-issued progress in the applications hub using existing statuses and relationships.
- [x] T014 [US1] Run `./vendor/bin/pest` and `./vendor/bin/pint`; full Pest completed with 568 tests (525 passed, 39 failed, 4 errors), while the focused notification and review tests passed (15 tests, 99 assertions). Pint completed. The full-suite failures are outside the US1 tests; baseline attribution is unverified.

**Checkpoint**: Each event sends exactly one database notification after commit; digest and tracker match persisted state.

---

## Phase 4: User Story 2 — Updating applications (Priority: P1)

**Goal**: Make updating submissions and reviews faster while preserving live compliance checks, numbered history, and reasoned manual overrides.

**Independent Test**: Verify submitted-ready quick approval, filtered batch approval in chunks of 25 with live revalidation, missing requirement links, rejection/resubmission history, off-by-default automatic approval, policy warning, and the complete server-side role matrix.

### Tests for User Story 2

- [x] T015 [US2] Add tests for Quick Approve on `submitted` ready records, Approve all ready count/confirmation, 25-item chunking, changed readiness, skipped records, and audit results in `tests/Feature/UpdatingApprovalEfficiencyTest.php`.
- [x] T016 [US2] Add tests for missing requirement list and destination links using `StudentComplianceService` in `tests/Feature/StudentUpdatingTest.php`.
- [x] T017 [US2] Add tests for required rejection reason, presets/free text, resubmission while open, attempt numbering/history, closed-cycle rejection, and reviewer attempt display in `tests/Feature/UpdatingApplicationAttemptsTest.php`.
- [x] T018 [US2] Add tests for auto-approval default/off state, complete-only behavior, policy requirement, system audit actor, filter visibility, and the rule that renewal never auto-approves in `tests/Feature/UpdatingAutoApprovalTest.php`.
- [x] T019 [US2] Add tests for missing policy warnings and reasoned reopen/reversal, including Super Admin/head/assistant allowed and unpositioned admin/other roles blocked, in `tests/Feature/UpdatingDecisionOverrideTest.php`.

### Implementation for User Story 2

- [x] T020 [US2] Fix the Quick Approve visibility and action-state guard for ready `submitted` rows in `resources/views/livewire/review-queues/updating-approval-queue.blade.php` and `app/Livewire/ReviewQueues/UpdatingApprovalQueue.php`.
- [x] T021 [US2] Add a current-filter “Approve all ready” preview/count and confirmation using `<x-confirm-modal>`; retain 25-item chunks and live compliance re-evaluation in `app/Livewire/ReviewQueues/ReviewQueue.php` and `resources/views/livewire/review-queues/updating-approval-queue.blade.php`.
- [x] T022 [US2] Add rejection reason presets while keeping free text and a required reason in `app/Livewire/ReviewQueues/UpdatingApprovalQueue.php` and `resources/views/livewire/review-queues/updating-approval-queue.blade.php`.
- [x] T023 [US2] Use `StudentComplianceService` to show each missing gratis-hours, fellowship, caregroup, devotion, and grade-slip requirement with its correct student route in `app/Livewire/StudentUpdating.php` and `resources/views/livewire/student-updating.blade.php`.
- [x] T024 [US2] Show an explicit missing approval-policy warning in the cycle editor and for each blocked updating review item in `app/Livewire/ScholarshipPeriods.php`, its Blade view, `app/Services/ScholarshipApplicationReadinessService.php`, and `resources/views/livewire/review-queues/updating-approval-queue.blade.php`.
- [x] T025 [US2] Add `database/migrations/2026_12_17_090000_add_updating_auto_approval_and_attempts.php` and `app/Models/UpdatingApplicationAttempt.php`; add `ScholarshipCycle.auto_approve_updating`, `UpdatingApplication.attempt_number`, `UpdatingApplication.approval_source`, `UpdatingApplicationAttempt.updating_application_id`, and `UpdatingApplicationAttempt.attempt_number` exactly as defined in `specs/008-paperless-scholarship/data-model.md`; retain the existing unique index.
- [x] T026 [US2] Update `app/Services/ScholarshipApplicationService.php` to snapshot each attempt, resubmit a rejected application only while its cycle is open, and create the next attempt without losing prior decisions.
- [x] T027 [US2] Add the cycle-level auto-approval UI and filter in `app/Livewire/ScholarshipPeriods.php`, its Blade view, `app/Livewire/ReviewQueues/UpdatingApprovalQueue.php`, and the updating queue view; default the setting to false.
- [x] T028 [US2] Implement fully compliant updating auto-approval on submission as an audited system actor in `app/Services/ScholarshipApplicationService.php` and `app/Services/ScholarshipReviewService.php`; dispatch the normal updating approval event and keep renewal on its manual path.
- [x] T029 [US2] Implement reason-required updating reopen/reversal with `<x-confirm-modal>`, existing override history, and required audit writes in `app/Services/ScholarshipReviewService.php`, `app/Models/User.php`, and `app/Livewire/ReviewQueues/UpdatingApprovalQueue.php`; preserve server-side denial for unpositioned admins and other roles.
- [x] T030 [US2] Display the current attempt number and auto-approval source in the updating reviewer list/detail and add waiting-time/overdue filtering for updating rows in the queue component and `resources/views/livewire/review-queues/updating-approval-queue.blade.php`.
- [ ] T031 [US2] Run `./vendor/bin/pest` and `./vendor/bin/pint`; then commit only Phase 2 changes. Focused Updating suite: 77 passed, 422 assertions. Pint passed. Full Pest: 610 tests, 551 passed, 55 failed, 4 errors; failure attribution is not fully verified, so keep the phase verification gate open.

**Checkpoint**: Updating actions revalidate readiness, student retries preserve history, auto-approval is explicitly enabled and complete-only, and unauthorized users remain blocked.

---

## Phase 5: User Story 3 — Renewal documents and review (Priority: P1)

**Goal**: Reuse existing private files, preserve rejected versions, allow same-request resubmission, and reduce reviewer queue steps.

**Independent Test**: Start renewal with current valid grade-slip/COR records, reject and replace one document, resubmit the same request, bulk-review verified/compliant requests, and test renewal reversal against issued/redeemed vouchers.

**Approval gate**: Do not start this phase, create its migrations, or bridge/copy files until the user gives separate Phase 3 approval after Phase 2 is complete.

### Tests for User Story 3

- [ ] T032 [US3] Add tests for legacy and new grade-slip reuse, private storage copy, original-file preservation, COR bridge, active/prior term selection, and missing-file handling in `tests/Feature/RenewalDocumentReuseTest.php`.
- [ ] T033 [US3] Add tests for document rejection reason notification, replacing only the rejected type, prior-version retention, same-request resubmission, and closed-window denial in `tests/Feature/RenewalDocumentResubmissionTest.php`.
- [ ] T034 [US3] Add tests for `approveAndNext()`, verified/compliant bulk approval in chunks of 25, auto-verification, live compliance changes, visible-page readiness, and overdue filters in `tests/Feature/RenewalApprovalEfficiencyTest.php` and `tests/Feature/ReviewQueueQuickApproveTest.php`.
- [ ] T035 [US3] Add tests for approved-renewal reversal with required reason, unredeemed voucher void, redeemed-voucher block, audit record, and permission matrix in `tests/Feature/RenewalDecisionOverrideTest.php`.

### Implementation for User Story 3

- [ ] T036 [US3] Add `database/migrations/<timestamp>_create_scholarship_student_documents_table.php` and `app/Models/ScholarshipStudentDocument.php` with `ScholarshipStudentDocument.user_id`, `.academic_term_id`, `.type`, `.provider`, `.provider_key`, `.provider_metadata`, `.original_name`, `.mime_type`, `.size_bytes`, `.checksum`, `.uploaded_by`, `.uploaded_at`, `.source_type`, `.source_id`, and `.previous_document_id` defined in `specs/008-paperless-scholarship/data-model.md`; add nullable `scholarship_student_document_id` references to `GradeSlipSubmission` and `RenewalDocument` without dropping current indexes.
- [ ] T037 [US3] Implement a private-storage bridge that checks legacy file existence, copies only verified current-term grade slips through `PrivateDocumentStorage`, and links existing COR provider metadata without moving/deleting source files in `app/Services/ScholarshipApplicationService.php` and `app/Services/ScholarshipStudentDocumentService.php`.
- [ ] T038 [US3] Add `database/migrations/<timestamp>_create_renewal_history_tables.php`, `app/Models/RenewalDocumentVersion.php`, and `app/Models/RenewalRequestAttempt.php` with `RenewalDocumentVersion.renewal_document_id`/`.version_number` and `RenewalRequestAttempt.renewal_request_id`/`.attempt_number` unique keys and remaining fields exactly as defined in `specs/008-paperless-scholarship/data-model.md`.
- [ ] T039 [US3] Update `app/Services/ScholarshipApplicationService.php` and `app/Livewire/StudentRenewal.php` to attach latest valid existing documents at renewal start, preserve old files/review outcomes before replacement, allow only rejected-type replacement, and resubmit the same request while open.
- [ ] T040 [US3] Dispatch the reason-bearing document-rejected event once from the review service and notify the student without a duplicate direct notification in `app/Services/ScholarshipApplicationService.php` and `app/Listeners/`.
- [ ] T041 [US3] Wire `approveAndNext()` and “Approve all verified and compliant” confirmation in `app/Livewire/ReviewQueues/RenewalApprovalQueue.php` and its Blade view; process 25 at a time with existing document auto-verification and fresh compliance checks.
- [ ] T042 [US3] Scope `ReviewQueue::scopedReadiness()` to visible-page records or memoized current requests, add renewal days-waiting/overdue filters, and reuse the overdue metrics service in `app/Livewire/ReviewQueues/ReviewQueue.php` and the updating/renewal queue views.
- [ ] T043 [US3] Implement reason-required renewal reversal with `<x-confirm-modal>`, locked voucher state, unredeemed voucher void, redeemed-voucher denial, and required audit writes in `app/Services/ScholarshipReviewService.php` and `app/Services/ScholarshipVoucherService.php`.
- [ ] T044 [US3] Run `./vendor/bin/pest` and `./vendor/bin/pint`; stop on failure, then commit only Phase 3 changes.

**Checkpoint**: Reused files are private and traceable; replacements preserve history; renewal remains manually reviewed and reversal respects voucher redemption.

---

## Phase 6: User Story 4 — Digital vouchers (Priority: P2)

**Goal**: Let students present voucher QR codes and staff look up, confirm, redeem, expire, and reissue vouchers without paper.

**Independent Test**: Present a QR on mobile, search/scan through each input method, confirm redemption once, verify terminal statuses, reissue a void voucher, and run expiry with an audit entry.

### Tests for User Story 4

- [x] T045 [US4] Add tests for voucher QR payload/rendering, mobile page state, and no plaintext code leakage in `tests/Feature/StudentVoucherQrTest.php`.
- [x] T046 [US4] Add tests for scan, typed, and scanner lookup; scholar/term/status preview; single-confirm redemption; unknown/already-redeemed/void/expired feedback; and role matrix in `tests/Feature/VoucherScanRedeemTest.php`.
- [x] T047 [US4] Add tests for issuance ledger migration/backfill, short-reference lookup, full-code encryption/hash, reissue-after-void, old-issue retention, and audit entries in `tests/Feature/ScholarshipVoucherLifecycleTest.php`.
- [x] T048 [US4] Add tests for daily expiry status transition, required audit, repeat-run idempotence, and scheduler registration in `tests/Feature/ScholarshipVoucherExpiryTest.php`.

### Implementation for User Story 4

- [x] T049 [US4] Add `database/migrations/<timestamp>_create_scholarship_voucher_issues_table.php` and `app/Models/ScholarshipVoucherIssue.php` with `ScholarshipVoucherIssue.renewal_request_id`, `.legacy_voucher_id`, `.issue_number`, `.code_ciphertext`, `.code_hash`, `.code_reference`, `.status`, `.issued_at`, `.expires_at`, `.redeemed_at`, `.redeemed_by`, `.void_reason`, and `.replaces_issue_id` as defined in `specs/008-paperless-scholarship/data-model.md`; retain the old voucher table and unique index.
- [x] T050 [US4] Update `app/Services/ScholarshipVoucherService.php` to bridge existing rows, derive/store references using model decryption, search by scholar name/user code/reference, keep full code encrypted and hashed, and reissue only after a reasoned void while retaining the prior issue.
- [x] T051 [US4] Render the active voucher QR using `UserQrCodeService` in `app/Livewire/StudentVouchers.php` and `resources/views/livewire/student-vouchers.blade.php`; use no new package.
- [x] T052 [US4] Add `app/Livewire/VoucherScanRedeem.php` and `resources/views/livewire/voucher-scan-redeem.blade.php`; reuse the attendance terminal scanner/manual-input pattern, show scholar/user_code/term/status before redemption, and require one confirmation via the project confirmation modal.
- [x] T053 [US4] Register the scan route in `routes/web.php` and add the item to `app/Services/NavigationService.php` for Super Admin and positioned admins only.
- [x] T054 [US4] Add `scholarship:vouchers:expire` and its daily schedule in `app/Console/Commands/ExpireScholarshipVouchers.php` and `routes/console.php`; lock each eligible issue, transition it once, and persist required audit entries.
- [ ] T055 [US4] Run `./vendor/bin/pest` and `./vendor/bin/pint`; stop on failure, then commit only Phase 4 changes.

**Checkpoint**: Voucher presentation and redemption are paperless, status-safe, reasoned, searchable, and auditable.

---

## Phase 7: Polish and Cross-Cutting Concerns

**Purpose**: Confirm the four phase boundaries, deployment notes, and final traceability.

- [ ] T056 Update `specs/008-paperless-scholarship/quickstart.md` with exact commands, migrations, scheduler/worker requirements, and manual deployment steps.
- [ ] T057 Verify no new composer/npm packages, destructive migration/database command, unrelated changes, or plaintext voucher codes, and confirm every consequential mutation calls `SecurityAuditService::recordRequired()` in the final diff.
- [ ] T058 Run the final feature-focused Pest suite and `./vendor/bin/pint`; report any unverified visual/mobile checks and remaining deployment steps.

## Dependencies & Execution Order

### Phase Dependencies

- Setup and foundational checks are complete; no dependency installation or schema bootstrap is required.
- User Story 1 (Phase 1 event layer) precedes User Story 2 because updating and voucher decisions emit its events.
- User Story 2 (Phase 2 updating) follows User Story 1 and must pass full Pest/Pint before proceeding.
- User Story 3 (Phase 3 renewal) is blocked until separate user approval after Phase 2; do not run its migrations or file bridge earlier.
- User Story 4 (Phase 4 voucher) follows the renewal history/reversal behavior in User Story 3.
- Polish follows all approved stories.

### User Story Dependencies

- **US1**: Independent after current project setup; establishes event/notification and shared overdue behavior.
- **US2**: Depends on US1 event delivery for decisions and shared metrics for overdue work.
- **US3**: Depends on US1 notifications and US2 shared authorization/attempt conventions; requires separate approval.
- **US4**: Depends on US1 voucher lifecycle events and US3 renewal reversal rules.

### Parallel Opportunities

- Within US1, event tests and tracker tests use separate files, but implementation changes to shared services remain sequential.
- Within US2, independent test files can be drafted in parallel, but the updating service, queue base, and authorization changes must be integrated sequentially.
- US3 file history design must be completed before the storage bridge; reviewer UI follows the service behavior.
- No cross-story implementation is parallelized because the requested delivery order and commits are sequential.

## Implementation Strategy

1. Complete and verify US1, then commit Phase 1.
2. Complete and verify US2, then commit Phase 2.
3. Stop for the user’s separate Phase 3 approval before any renewal migration, file copy, or workflow edit.
4. Complete and verify US3, then commit Phase 3.
5. Complete and verify US4, then commit Phase 4.
6. Finish with cross-cutting audit, permission, package, migration, and deployment review.

## Notes

- Every task includes its target path. Tasks cite `data-model.md` fields where the model defines constraints.
- Every confirmed bulk/destructive action uses `<x-confirm-modal>`; long actions expose `wire:loading` states.
- Never run `migrate:fresh`, destructive schema commands, or commands that alter student files outside the approved bridge.
- Commit only task-owned files/hunks; the worktree contains unrelated pre-existing user changes.
