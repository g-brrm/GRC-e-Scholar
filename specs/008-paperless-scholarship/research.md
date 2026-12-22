# Research: Paperless Scholarship Workflows

**Date**: 2026-12-17

## Decision: Keep student decision notifications database-only and dispatch after commit

- **Finding**: `StudentPortalNotification` already uses only the database channel. Decision and duty-assignment notifications are currently sent directly from services/components.
- **Decision**: Dispatch domain events after the transaction commits, then use listeners to send the existing notification. Make event registration explicit through a provider. Keep the database notification write synchronous; it is short work and does not need a queue worker.
- **Rationale**: This prevents notifications for rolled-back changes and gives one notification owner per event. Removing existing direct sends prevents duplicates.
- **Alternatives considered**: Queue each listener. Rejected because a database insert is not long-running and queuing would delay the notification and require a worker for this feature.

## Decision: Reuse the current overdue definition and readiness services

- **Finding**: `Reports.php` counts submitted/pending-review/pending applications at least three days old, preferring `submitted_at` and falling back to `created_at`. `ScholarshipApplicationReadinessService` and `StudentComplianceService` already evaluate readiness.
- **Decision**: Extract the overdue query into a shared service and use the existing compliance/readiness services for digest counts and bulk decisions. Queue readiness is evaluated for visible records; each approval is revalidated while the record is locked.
- **Rationale**: One definition avoids queue, digest, and report counts drifting. Reusing live readiness avoids stale bulk approvals.
- **Alternatives considered**: Duplicate the report query and use submitted snapshots as final approval evidence. Rejected because the definitions can diverge and snapshots can be stale.

## Decision: Keep the cycle-level updating toggle separate from published rules

- **Finding**: Published `ScholarshipRuleSet` records are immutable; `ScholarshipCycle` owns period state and is the natural workflow setting.
- **Decision**: Add `auto_approve_updating`, default false, to `scholarship_cycles`. Automatic approval applies only to fully compliant updating submissions; renewal continues to require a human decision.
- **Rationale**: A mutable operational switch does not alter the published compliance rule snapshot.
- **Alternatives considered**: Put the toggle on `ScholarshipRuleSet`. Rejected because it would change the immutable published rule object.

## Decision: Preserve one current updating application and append numbered attempt history

- **Finding**: `updating_applications` has a unique `(user_id, scholarship_cycle_id)` index. Replacing that index would conflict with the approved additive-migrations-only constraint.
- **Decision**: Keep the unique current row; add an attempt number and an append-only `updating_application_attempts` table recording each submission and decision. Update the current row when resubmitted after rejection, while retaining prior state in the attempt table.
- **Rationale**: Resubmission works without dropping the existing constraint or losing review history.
- **Alternatives considered**: Drop the unique index and create a new parent application per attempt. Rejected unless the user later authorizes a non-additive index replacement.

## Decision: Keep renewal review manual and version document replacements

- **Finding**: `renewal_requests` already has a unique student/term index. `renewal_documents` has one current row per request/type and stores an encrypted private-storage key. Replacing a document currently overwrites its review metadata and deletes its previous stored file.
- **Decision**: Keep the current request and per-type rows; add append-only attempt/document-file history and nullable links to shared private-document records. A replacement updates the current pointer only after the previous file and review outcome are preserved. Rejected-document replacement is limited to the rejected type and an open renewal window.
- **Rationale**: Students can resubmit the same renewal while reviewers retain the prior file and decision. No existing data or uniqueness constraint must be removed.
- **Alternatives considered**: Create a new renewal request for every attempt or overwrite the old private object. Rejected because either option loses continuity or history.

## Decision: Bridge existing document data without a destructive bulk migration

- **Finding**: `GradeSlipSubmission.file_path` points to legacy local files; `RenewalDocument.provider_key` is already encrypted and backed by `PrivateDocumentStorage`.
- **Decision**: Add a shared file-record table and nullable source references. For the latest verified grade slip in the active term, lazily copy a present legacy local file into `PrivateDocumentStorage` on first reuse and retain its old path/file. For the latest valid old COR applicable to the renewal, create a shared record from the existing private-storage metadata/key without copying or deleting the object. Select only records accepted by current readiness rules and order source terms by dates, then academic year/semester. If a source file is absent, leave it unattached and show the missing requirement.
- **Rationale**: The schema migration remains additive, avoids assuming all legacy files exist, and preserves provider keys and source provenance.
- **Alternatives considered**: Move all files in a schema migration. Rejected because database migrations should not depend on provider availability or mutate user files.

## Decision: Use a separate append-only voucher issuance ledger

- **Finding**: Existing `scholarship_vouchers` permits one row per renewal and stores an encrypted full code plus a hash. Its issue/void flow cannot retain multiple codes for one renewal.
- **Decision**: Add a voucher-issuance history table with a unique code hash, encrypted code, short reference, issue sequence, status and lifecycle timestamps. Bridge existing voucher rows additively, derive the short reference through the existing model decryption, and retain the legacy row. Reissue only after a prior issue is voided.
- **Rationale**: This preserves encrypted/hash storage and old voucher history without dropping the existing unique index.
- **Alternatives considered**: Reuse the old row by replacing its code. Rejected because the voided code and its audit history must remain searchable and intact.

## Decision: Reuse existing QR and scanner approaches

- **Finding**: The project already has Bacon QR generation in `UserQrCodeService` and a camera/manual scanner flow in the attendance terminal.
- **Decision**: Reuse Bacon QR generation and the existing scanner input approach for voucher presentation and redemption. Add no composer/npm package.
- **Rationale**: Existing dependencies meet the user-facing need and match project patterns.
- **Alternatives considered**: Add another QR or camera package. Rejected as unnecessary duplication.

## Decision: Centralize the permission boundary and audit every consequential change

- **Finding**: Current renewal/voucher code and `User::ADMIN_HEAD_ONLY_PERMISSIONS` restrict these operations to `scholar_head`; the admin role already has the relevant permission grants. The approved target allows Super Admin plus positioned `scholar_head` and `assistant` users. The existing `ScholarshipOverrideDecision` model and `SecurityAuditService::recordRequired()` support reasoned, transactional audit records.
- **Decision**: Use one server-side authorization service for the specified decisions, overrides, reversals, and voucher operations. Permit Super Admin directly; require both a positioned `scholar_head`/`assistant` and the relevant effective permission for admins. Change the current head-only guards to positioned-operator guards; do not grant permissions to unpositioned admins or add a permission migration. Require reasons for overrides, reversals, rejection, void, and reissue. Persist required audit records in the same transaction as the state change.
- **Rationale**: A shared boundary prevents UI-only permission checks and inconsistent role behavior. Required audit failures abort the associated mutation.
- **Alternatives considered**: Duplicate role checks in every Livewire action or rely only on hidden controls. Rejected because they are easy to make inconsistent and are not a server security boundary.
