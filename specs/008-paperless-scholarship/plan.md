# Implementation Plan: Paperless Scholarship Workflows

**Branch**: `feat/less-clicking-paperless-20261217` | **Date**: 2026-12-17 | **Spec**: [spec.md](spec.md)

**Input**: Four-phase scholarship workflow improvement request approved by the user.

## Summary

Reduce repeated review and document steps while preserving human renewal review, server-side authorization, audit history, and paperless voucher redemption. Reuse the current Livewire, Flux, scholarship compliance, private-document storage, notification, QR, and review patterns. Add domain events and status views first, then update workflow, document, and voucher capabilities in the user’s phase order.

## Technical Context

**Language/Version**: PHP 8.3+, Laravel 13

**Primary Dependencies**: Livewire 4, Flux UI 2, Spatie Laravel Permission, Pest 4; existing Bacon QR Code and existing browser camera scanner script

**Storage**: Current relational database, Laravel database notifications, existing `PrivateDocumentStorage` implementations; legacy grade slips can still have local file paths

**Testing**: `./vendor/bin/pest`, then `./vendor/bin/pint`, after each phase; focused feature tests are added for each behavior and permission boundary

**Target Platform**: Responsive authenticated web portal for students and scholarship reviewers

**Project Type**: Laravel/Livewire web application

**Performance Goals**: Bulk decisions process at most 25 records per round trip; readiness is evaluated only for visible/selected records and is rechecked inside the final decision transaction; list and digest queries avoid N+1 reads.

**Constraints**: No new composer/npm packages; database notifications only; manual renewal review; updating auto-approval defaults off; all important mutations use `SecurityAuditService::recordRequired()`; additive migrations only; preserve current unique constraints and stored user files; Phase 3 migrations and bridge wait for separate user approval.

**Scale/Scope**: Four student/reviewer workflow slices, current and historical application/document/voucher rows, and role checks for Super Admin, positioned head/assistant, unpositioned admin, and other roles.

## Constitution Check

- **Correctness and Evidence**: Pass. Implementation follows current service, model, storage, and permission behavior; each phase has Pest and Pint gates.
- **Task-First UX and Consistency**: Pass. Reuse existing student portal, admin queue, Flux, and terminal scanner patterns; include loading/error states and mobile layouts.
- **Small, Scoped Changes**: Pass with phased commits. No unrelated work; stage only task-owned files/hunks because the worktree already contains user changes.
- **Verification Before Completion**: Pass. Run required commands after each phase and halt on failure; report deployment scheduling requirements at completion.
- **Safe Data and Authorization**: Pass. Keep current parent rows and indexes, preserve files, append attempt/version/issuance history, require server authorization and transactional required audits.

## Architecture and Decisions

1. Explicitly register after-commit domain events for updating/renewal decisions, renewal-document rejection, voucher lifecycle, and duty assignment. Listeners use the existing database-only `StudentPortalNotification`; remove direct notification calls so each outcome has one notification path. Keep listeners synchronous because each only inserts one database notification.
2. Extract the Reports three-day overdue rule into a shared query service used by Reports and the daily digest. Readiness calculations use existing `StudentComplianceService` and `ScholarshipApplicationReadinessService`.
3. Add `ScholarshipCycle.auto_approve_updating` with default `false`; do not modify immutable `ScholarshipRuleSet` records. A system decision requires an existing policy reference and fresh complete compliance, records an audit with a null user plus explicit `actor_type=system`, and emits the normal updating approval event. Renewal does not use this path.
4. Preserve `updating_applications_user_cycle_unique` and `renewal_requests_user_term_unique`. Add append-only attempt tables and keep the current parent row as the active pointer. Do not drop or replace either index.
5. Use one authorization service for renewal approval, voucher operations, and reasoned overrides/reversals. Permit Super Admin directly; for admin accounts require a positioned `scholar_head`/`assistant` and the relevant effective permission. Unpositioned admins and other roles remain denied. The admin role already has the relevant permission grants; change `User::ADMIN_HEAD_ONLY_PERMISSIONS` enforcement and current head-only service guards to positioned-operator checks. No role-grant migration is planned.
6. For renewal file reuse, add a shared immutable private-file record and nullable pointers from current grade-slip and renewal-document rows. Preserve local paths and provider keys. On first reuse, copy only a present legacy local grade-slip file via `PrivateDocumentStorage`; bridge existing private COR metadata without copying/deleting. Keep review status on its current workflow row. Append a document version before replacement and a renewal attempt at each submit. **Do not create Phase 3 migrations, copy files, or change renewal behavior until the separate approval after Phase 2.**
7. Keep the existing voucher row readable and add an append-only issuance ledger for new and bridged issues. Retain encrypted full codes and hashes; store/search by a short reference. Reissue only when the previous issue is void. Expiry is a scheduled, audited state transition.
8. Reuse `UserQrCodeService`’s Bacon QR renderer and the attendance terminal camera/manual scanner approach. No package is required.

## Phase Delivery and Verification

### Phase 1 — Event and notification layer

- Add explicit events/listeners and event registration; remove duplicate direct notification sends.
- Add `scholarship:review-digest` and its daily schedule; share overdue query semantics with Reports.
- Add the student application status tracker derived from current statuses.
- Migration: none.
- Verify notification count/recipient/reason, rollback behavior, digest counts, tracker states, and focused tests; run full `./vendor/bin/pest` and `./vendor/bin/pint`; commit only after both pass.

### Phase 2 — Updating

- Fix Quick Approve for submitted-ready rows; use the existing chunked approval flow for Approve all ready with preview count and live compliance checks.
- Add rejection presets, missing requirement guidance/links, and policy reference warnings.
- Add the cycle toggle, numbered attempt history, system auto-approval path/filter, and reasoned reopen/reverse actions.
- Update `User.php` and server-side service checks to permit Super Admin and positioned head/assistant accounts where specified while keeping unpositioned admins and other roles blocked.
- Add days-waiting badges and an overdue filter to the updating queue; Phase 3 adds the corresponding renewal view and shared queue behavior.
- Additive migration: cycle boolean; updating application attempt/source fields; `updating_application_attempts` table. Retain existing unique index.
- Verify permissions, audit, retry history, auto/manual decisions, batch changes, and UI loading/confirmation; full Pest and Pint; commit after both pass.

### Phase 3 — Renewal (separate approval gate)

- After separate approval, implement reusable documents and rejected-document replacement/resubmission; add review queue controls, page-scoped readiness, overdue indicators, and reasoned renewal reversal.
- Additive migration(s): shared private-document table and nullable references; renewal document version history; renewal request attempt history. No existing file or row is deleted or moved by a schema migration, and existing unique indexes remain.
- Verify legacy bridge in tests using the private filesystem adapter; full Pest and Pint; commit after both pass.

### Phase 4 — Voucher

- Display a voucher QR on the student page and add scan/typed/scanner redemption page with one explicit confirmation and status-specific feedback.
- Add `scholarship:vouchers:expire` and its daily schedule; support reasoned reissue with old issue retained.
- Additive migration: voucher issuance ledger with issue sequence, encrypted code/hash, short reference, lifecycle states, and legacy-row pointer. No replacement of the legacy voucher row.
- Verify mobile QR, permission matrix, concurrent/duplicate/expired/void/redeemed scans, reissue, audit, and expiry command; full Pest and Pint; commit after both pass.

## Data and Storage Bridge

The Phase 3 application migration will be additive only. Existing `GradeSlipSubmission.file_path` remains populated and its original local file is left in place. When a renewal first reuses a verified grade slip for the active term, the bridge checks that the local file exists, stores a private copy using `PrivateDocumentStorage`, and records the source row and new provider key. Existing COR renewal documents already stored privately are represented by a shared-file row referencing their current encrypted provider key/metadata; no second upload, move, or delete occurs. Source selection is limited to current readiness-approved files and uses term dates, then academic year/semester, to identify the latest applicable source. Missing or unavailable source files are not attached and remain visible as requirements. Before any rejected renewal document is replaced, record the prior file pointer and review result in version history; retain old private objects.

The Phase 4 voucher ledger will be backfilled additively from current rows by copying the existing stored ciphertext/hash and lifecycle fields. The short reference is derived through the model’s existing decryption and persisted by application code, not by a database migration that assumes `APP_KEY` availability.

## Project Structure

### Documentation

```text
specs/008-paperless-scholarship/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/requirements.md
└── tasks.md
```

### Source Code

```text
app/Events/                         # Scholarship decisions and lifecycle events
app/Listeners/                      # Student and reviewer database notifications
app/Models/                         # Attempt, shared-document, and voucher-issue records
app/Services/                       # Scholarship workflows, digest, audit, readiness, storage bridge
app/Livewire/                       # Student hub, updating/renewal queues, voucher scan
resources/views/livewire/           # Student and reviewer pages
database/migrations/                # Additive migrations only
database/seeders/                   # Permission matrix maintenance where needed
bootstrap/app.php                   # Event listener discovery
routes/console.php                  # Digest command and daily schedules
routes/web.php                      # Voucher scan route
tests/Feature/                      # Workflow, audit, notification, and authorization tests
```

**Structure Decision**: Use the existing single Laravel application layout. Keep business mutations in the existing scholarship services and Livewire components as thin authorized entry points; keep views in the matching `resources/views/livewire` tree.

## Complexity Tracking

No constitution violation or new architectural layer is required. Append-only history tables are the smallest safe approach that allows retries/reissues while respecting the approved additive-migrations-only constraint.
