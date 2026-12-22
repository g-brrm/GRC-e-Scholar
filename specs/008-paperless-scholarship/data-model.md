# Data Model: Paperless Scholarship Workflows

## Existing records retained

| Entity | Current role | Constraint retained |
|---|---|---|
| `ScholarshipCycle` | Defines an updating or renewal window and published rules | Published rule sets remain immutable. |
| `UpdatingApplication` | Current student/cycle updating record and current decision | Keep unique `(user_id, scholarship_cycle_id)`. |
| `RenewalRequest` | Current student/term renewal record | Keep unique `(user_id, academic_term_id)`. |
| `GradeSlipSubmission` | Current grade slip and GWA per student/term | Keep unique `(user_id, academic_term_id)` and legacy `file_path` readable. |
| `RenewalDocument` | Current document decision for each renewal/type | Keep unique `(renewal_request_id, type)` and encrypted provider fields. |
| `ScholarshipVoucher` | Legacy first voucher per renewal | Preserve row, encrypted code, hash, and existing audit data. |
| `ScholarshipOverrideDecision` | Existing override decision history | Reuse for requirement and decision overrides where its fields fit. |
| `AuditLog` / notifications | Existing security audit and database notification stores | Required audit writes share the mutation transaction; notifications are database-only. |

## Additive entities and fields

### Updating cycle and attempts (Phase 2)

`ScholarshipCycle.auto_approve_updating` is a boolean, default `false`. It is an operational cycle setting, independent of immutable rule snapshots.

`UpdatingApplication.attempt_number` identifies the current attempt. `UpdatingApplication.approval_source` distinguishes manual approval from system auto-approval. Existing application identity and unique index remain unchanged.

`UpdatingApplicationAttempt` is append-only history with `updating_application_id`, `attempt_number`, `status`, `submitted_at`, `rule_snapshot`, `compliance_snapshot`, `decision_source`, `reviewed_by`, `reviewed_at`, `review_notes`, and timestamps. It is unique by `(updating_application_id, attempt_number)`. Each initial submission and resubmission creates a row. Reopening/reversal is retained in decision/audit history; it does not erase an earlier attempt.

### Shared private student documents (Phase 3; separate approval required)

`ScholarshipStudentDocument` represents one immutable file version and contains:

- `user_id`, `academic_term_id`, and `type` (`gradeslip` or `old_cor`);
- `provider`, encrypted `provider_key`, and encrypted `provider_metadata`;
- `original_name`, `mime_type`, `size_bytes`, and `checksum`;
- `uploaded_by`, `uploaded_at`, nullable `source_type`/`source_id` for legacy provenance;
- nullable `previous_document_id` for replacement lineage.

Add nullable `scholarship_student_document_id` references to `GradeSlipSubmission` and `RenewalDocument`. Existing local paths, encrypted provider keys, current statuses, and unique indexes remain readable. Verification status remains on the workflow record because grade-slip verification and renewal-specific document review are separate decisions.

`RenewalDocumentVersion` is append-only history with `renewal_document_id`, `version_number`, nullable `scholarship_student_document_id`, `status`, `submitted_by`, `reviewed_by`, `reviewed_at`, and `review_notes`. It is unique by `(renewal_document_id, version_number)` and snapshots the prior file/review state before a current document is replaced.

`RenewalRequestAttempt` is append-only history with `renewal_request_id`, `attempt_number`, `status`, `submitted_at`, `rule_snapshot`, `compliance_snapshot`, `reviewed_by`, `reviewed_at`, and `review_notes`. It is unique by `(renewal_request_id, attempt_number)`. The current request remains the single row for a student and term.

### Voucher issuance history (Phase 4)

`ScholarshipVoucherIssue` is append-only and supports multiple issuance records for one renewal. It contains `renewal_request_id`, nullable `legacy_voucher_id`, `issue_number`, encrypted `code_ciphertext`, unique `code_hash`, short `code_reference`, `status`, `issued_at`, `expires_at`, `redeemed_at`, `redeemed_by`, `void_reason`, and nullable `replaces_issue_id`. `(renewal_request_id, issue_number)` is unique. A new issue is allowed only after the current issue is void; the old issue remains void and searchable.

Existing voucher rows are bridged into issuance history without replacing or decrypting their stored ciphertext in a schema migration. The application derives a short reference using the existing model decryption and stores it in the new ledger.

## Lifecycle constraints

- Updating auto-approval is allowed only when the cycle toggle is on, the policy reference exists, and live compliance is complete.
- Renewal approval always requires a human actor.
- Attempts and document versions are append-only; current parent rows remain the active pointers.
- Replacing a renewal document updates only that document type and only after its prior file/review state is preserved.
- Renewal reversal is blocked if any current voucher issue is redeemed; an issued, unredeemed voucher is voided in the same transaction as the reversal.
- Voucher expiry is a state transition recorded with a required security audit entry.
- Super Admin and positioned `scholar_head`/`assistant` users may perform the specified operations; other users remain denied at the service/action boundary.
