# SDD.md — Scholarship Management System Specification & Design

**Document type:** Spec-Driven Development source of truth / proposed technical design  
**Status:** Approved implementation direction; repository discovery completed; policy-dependent behavior remains configurable
**Version:** 0.3 — 2026-11-07
**Companion files:** `GOAL.md`, `HANDOFFS.md`

> **Specification rule:** `KNOWN` means described by the project owner; `PROPOSED` means architecture/workflow to confirm; `TBD` means Scholar Assistant/Head or repository evidence is needed. Do not convert a PROPOSED rule into a hardcoded business rule without sign-off.

## 1. Current system: what is known

**KNOWN**
- Laravel application using Flux UI, with a working QR-based gratis duty attendance flow.
- Student accounts and QR identities already exist; students can see duty-hours progress.
- Expected gratis requirement: 60 hours per semester.
- Current roles conceptually include Super Admin, Admin (Scholar Head/Assistant), Employee scanner, and Student.
- Target expansion includes Cell Leader (caregroup), Pastor (delegates fellowship scanning), updating twice per semester (Midterm and Finals), semester renewal, devotion verification, grades and vouchers.
- Mobile phones act as the three scanner terminals. Hosting is intended to be an inexpensive Hostinger plan; keep uploaded Renewal Gradeslip/Old COR files in private Google Drive rather than durable Hostinger storage.
- No student portal to retrieve grades automatically.
- Assistant and Scholar Head set Updating and Renewal dates. Midterm and Finals Updating each have a **one-week (7-calendar-day) application window**. Renewal is aligned with enrollment dates chosen by the office; **no fixed 7-day renewal duration** is stated.
- Student-side submission checklists stated by the scholar: **Updating = gratis, fellowship, caregroup, devotion**. **Renewal = old COR, gratis, fellowship, caregroup, gradeslip**. Renewal devotion is not on this confirmed checklist.
- These are **submitted/checked requirements**. Project owner now intends private file uploads specifically for **Old COR and Gradeslip** (Renewal); other requirements remain database-backed without photo uploads. Authentication/verification and retention policy still require office sign-off.
- **Employee** is an assigned department scanner/scheduler account, **not** a scholar who must have a QR. Head/Assistant assign employee departments, and Employees should be able to schedule scholar duty shifts (publishing authority to confirm).

**NOT YET VERIFIED**
- Current migrations/schema, QR token format, existing Role/Permission architecture, Laravel/Livewire/Flux versions, hosting plan capabilities, numerical rules for fellowship/caregroup/devotion/grades, and administrative review authority.

### Repository reconnaissance required BEFORE coding
1. Inventory routes, controllers/Livewire components, policies/middleware, models, migrations, scheduler, auth stack, student QR generation, scan validation, attendance calculation, timezone, and current tests.
2. Draw a current call flow for the existing gratis scan: mobile request → authentication/authorization → QR identity resolution → scan event → attendance computation → student progress display.
3. Identify immutable integration points; define regression tests based on real behavior. **Do not rename or drop working tables/columns as a convenience.**
4. Check hosting prerequisites (PHP extensions, database limits, cron scheduling, public root, filesystem permissions, backup/restore facilities) without assuming specific plan features.
5. Identify constraints around scholarship data retention and who can access grades.

## 2. Proposed module architecture

```text
Existing Laravel Auth + Student Identity + Student QR
             |
             +--> Existing Gratis Scanner + existing duty tables (preserve)
             |                 |
             |          GratisProgressAdapter (read existing verified totals)
             |
             +--> ScannerAuthorization + Sessions
             |       +--> Caregroup Attendance
             |       +--> Fellowship Attendance
             |
             +--> Devotion Verification
             +--> Department Duty Scheduling (planned shifts ≠ recorded gratis hours)
             +--> Semester Grade Submissions + Official-Source Verification
             +--> Renewal Document Gateway -> Restricted Google Drive (Old COR, Gradeslip)
                             |
Academic Periods + Enrollment Windows + Scheduled Updating/Renewal Cycles
                 + Requirement Rules -> EligibilityEvaluator
                             |
                       Application Service
                  +----------+-----------+
                  |                      |
            Updating (2x)          Renewal (1x)
                  |                      |
           Assistant decision     Assistant verification
                                         |
                                  Head final approval
                                         |
                                    Voucher Service

All important writes -> Domain audit events (DB); reporting reads -> indexed views/queries
```

**Engineering boundary:** Controllers and Livewire components authorize and validate requests; domain services own state transitions and business rules. Never trust frontend-calculated eligibility or a role string passed by the client.

## 3. Roles, capabilities, and scope

Internal permission slugs are **proposed**; map them to existing roles/permissions after inspection.

### Current primary-role contract

Every account has exactly one primary system role. `admin` is the scholarship-operations role; `users.scholarship_position` is nullable for a general Admin and is `scholar_head` or `assistant` for the two scholarship designations. `User::isScholarshipHead()` is the server-side authority check for final Renewal approval and voucher issuance. The historical `scholarship_head` and `scholarship_assistant` role names remain available only for compatibility with existing records while the safe migration converts unambiguous accounts. Accounts with multiple legacy roles are reported/blocked, not silently normalized.

| Capability | Super Admin | Head | Assistant | Employee | Cell Leader | Pastor | Assigned fellowship scanner | Student |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Configure system access | Yes | As delegated | No | No | No | No | No | No |
| Manage scholar records | Operational only | Yes | Yes | No | No | No | No | Self-service fields only |
| Configure semester/requirement policies | System support | Yes | As delegated | No | No | No | No | No |
| Scan gratis | Only if assigned | Only if assigned | Only if assigned | Assigned dept | No by default | No by default | No | No |
| Manage gratis duty schedules | No by default | All departments | All departments | Assigned departments, if delegated | No | No | No | Own schedule view only |
| Scan caregroup | No by default | No by default | No by default | No | Assigned group | No by default | No | No |
| Assign fellowship scanner | No by default | As delegated | No by default | No | No by default | Pastor's group | No | No |
| Scan fellowship | If assigned | If assigned | If assigned | If assigned | If assigned | If assigned | Assigned session | No |
| Verify devotion | No by default | Exception with reason | Exception with reason | No | Assigned scholars | No by default | No | No |
| View subject grades | Exceptional permission only | Authorized scholars | Authorized scholars | No | No | No | No | Own only |
| View Renewal Gradeslip / Old COR file | Explicitly granted support access only | Authorized scholars | Authorized scholars | No | No | No | No | Own uploads only |
| Verify official grades | No by default | As approved | Proposed yes | No | No | No | No | No |
| Decide routine updating | No by default | Yes | Proposed yes | No | No | No | No | No |
| Final renewal approval | No by default | Proposed yes | TBD | No | No | No | No | No |
| View own progress and voucher | No | No | No | No | No | No | No | Yes |

**Scope enforcement:** Reject or explicitly reconcile accounts with multiple primary roles before changing access. Authorize each action against the **specific department, caregroup, pastor hierarchy, fellowship session, scholarship program, or student ownership**; a primary role does not bypass data scope.

### Example Laravel Policy methods (names only; adapt to current code)
- `StudentPolicy::view(User $actor, Student $student)`
- `GradeSubmissionPolicy::{view,create,update,submit,verify,requestCorrection,voidVerification}`
- `AttendanceSessionPolicy::{create,assignScanner,scan,correct,close}`
- `DevotionEntryPolicy::{record,verify,correct}`
- `ApplicationPolicy::{create,submit,view,review,approveUpdating,verifyRenewal,approveRenewal,reject,override}`
- `VoucherPolicy::{view,validate,redeem,void,reissue}`
- `RenewalDocumentPolicy::{upload,view,replace,verify,reject,download,delete}` (subject owner and staff scope; do not rely on hidden UI)
- `DutyShiftPolicy::{create,publish,update,cancel,view}` (department ownership, conflict checks)
- System administrator privilege must still be explicit and logged; do not rely on unrestricted `before()` bypass for sensitive grade data unless approved.

## 4. Database design (logical contracts; migration names may differ)

Keep existing tables; new foreign keys should use the actual key types in the repository. Suggested table names are **not** a mandate to recreate existing student/users/attendance tables.

### 4.1 Core calendar and application data

| Table | Key columns / constraints | Notes |
| --- | --- | --- |
| `academic_periods` | `id`, `school_year`, `term`, `starts_on`, `ends_on`, `status`; unique(`school_year`,`term`) | One active semester per program, if current model supports programs |
| `application_cycles` | `id`, `academic_period_id`, `kind` (`midterm_updating`, `finals_updating`, `renewal`), `opens_at`, `closes_at` (**exclusive**), `timezone`, `status`, `rule_set_version`, `created_by`, `published_by`, `published_at`, `enrollment_period_id` nullable | Validated 7-day Updating windows, Renewal linked to configured enrollment window; no duplicate overlapping cycles of same kind unless office approves |
| `enrollment_periods` (if not existing) | `id`, `academic_period_id`, `label`, `starts_on`, `ends_on`, `status`, `created_by` | Dates established by Assistant/Head; Renewal opens/closes within/alongside official enrollment schedule; final mapping TBD |
| `requirement_rules` | `id`, `application_cycle_id`, `requirement_key`, `comparison`, `threshold`, `configuration_json`, `rule_version`, `enabled` | Data-driven; e.g., `gratis_hours >= 60` for renewal, **only if confirmed** |
| `scholarship_applications` | `id`, `student_id`, `application_cycle_id`, `status`, `submitted_at`, `revision`, `eligibility_snapshot_json`, `evaluated_at`, `decision_reason`, `last_decision_by`; unique active application per student/cycle | Record snapshot and immutable decision basis on submission/final action |
| `application_reviews` | `id`, `application_id`, `stage`, `decision`, `reviewer_id`, `reason`, `created_at` | Append-only review history; no silent overwrites |
| `application_exceptions` | `id`, `application_id`, `rule_key`, `reason`, `requested_by`, `decided_by`, `decision`, `decided_at`, `expires_at` | Overrides require documented authority and purpose |
| `application_document_checks` | `id`, `application_id`, `requirement_key` (`old_cor`,`gradeslip`), `referenced_period_id` nullable, `evidence_method`, `reference_no` nullable, `status`, `verified_by`, `verified_at`, `notes`, `revision` | Structured, auditable documentary verification without mandatory image storage; retain historical revisions |

### 4.1a Calendar rules and submission gating (v0.2, KNOWN + implementation PROPOSED)

**KNOWN:** Each Updating period lasts **one week** and its dates are set by Assistant/Head. Renewal is set on dates aligned with enrollment. Updating and Renewal are separate application cycles and use different checklists.

**PROPOSED calendar contract:** interpret one week as **7 consecutive calendar dates in `Asia/Manila`**, rather than seven business days. A selected Updating `start_date` is inclusive and a computed `end_date` is `start_date + 6 days` inclusive. Convert to timezone-aware timestamps `opens_at = local start 00:00`, `closes_at = local start + 7 days at 00:00` (**exclusive**), so `opens_at <= now < closes_at`. Example: November 10–16 includes all November 16, closes at midnight November 17. Confirm preferred open/close hours with office; do not silently impose them if the school uses office hours.

- Only permitted Head/Assistant accounts can create or edit schedule drafts. Permission to **publish** and post-publication change policy is `TBD`, logged in `application_cycle_events` (or existing audit log). Scheduling UI shows semester, cycle type, open date, final inclusive date, countdown/status, and overlaps/conflicts.
- Published Updating cycles reject durations other than 7 calendar days at the domain-service/database-validation boundary. Compute duration on server, not just in Flux UI. Midterm and Finals are separate configured instances, not hardcoded dates.
- Renewal dates are set together with the enrollment calendar. **Do not force Renewal to seven days**; use explicit configurable start/end validated against the authorized enrollment schedule (exact matching rule `TBD`).
- The server prohibits new submissions before opening/after closing; review/approval may continue after closing only if allowed by office policy. Any late submission, extension, early closure, or reopening requires authorized action, reason, and audited decision; an extension conflicts with the fixed-week rule and must be treated as an exceptional policy decision rather than normal UI functionality.
- Use database transactions or optimistic concurrency/version checks so two administrators cannot silently overwrite a published schedule. Publishing/updating triggers notifications or in-app status only if configured; no background workers required to enforce `now` checks.
- Application `submitted_at` and eligibility snapshot are preserved. Later progress/verification changes may trigger a versioned reevaluation or resubmission, but never silently rewrite an already-approved historical snapshot.

**Open policy questions:** Does the one-week window mean 7 full calendar dates, what local opening/closing hours apply, does office accept on-site-only applications, and may reviews occur after the submission close?


### 4.2 Three terminal contexts

**Organization / scope mapping (reuse existing groups if present):** if absent, add `caregroups` (`id`, `name`, `cell_leader_id`, `status`), `caregroup_memberships` (`student_id`, `caregroup_id`, `starts_at`, `ends_at`), and `pastor_leader_assignments` (`pastor_id`, `leader_user_id`, `starts_at`, `ends_at`). A student changing caregroups should preserve historical membership, so past attendance keeps its original session/group. When a Pastor delegates fellowship scanning, verify the leader is under that Pastor **at the time of assignment**, and re-check active authorization at scan time. The Head's cross-group override, if any, is a separate audited permission. Do not create duplicate organization tables if the repository already models these relationships.

| Table | Key columns / constraints | Notes |
| --- | --- | --- |
| **Existing gratis attendance tables** | **No destructive changes** | Access via `GratisProgressAdapter`; verified total must remain authoritative |
| `attendance_sessions` | `id`, `kind` (`caregroup`,`fellowship`), `academic_period_id`, `group_id` or scope, `starts_at`, `ends_at`, `status`, `created_by` | Sessions can be opened/closed; future scheduling supported |
| `scanner_assignments` | `id`, `user_id`, `context`, `attendance_session_id` or `department_id`, `assigned_by`, `starts_at`, `expires_at`, `revoked_at` | Pastor may assign only under authorized hierarchy; time-box grants |
| `session_attendances` | `id`, `session_id`, `student_id`, `scanned_by`, `scanned_at`, `status`, `correction_reason`; unique(`session_id`,`student_id`) | Atomic deduplication; correction is audited |

**QR contract:** resolve the **existing QR payload** through the current verified identity resolver. It is only an identifier/credential to look up a scholar; server authorization and session rules determine whether attendance can be recorded. Do not expose sensitive data in new QR payloads. A copied/static student QR is not cryptographic proof of physical presence; use on-site process controls and short scan windows if needed.

### 4.2a Department duty scheduling (v0.3)

| Table | Key columns / constraints | Notes |
| --- | --- | --- |
| `departments` (reuse if present) | `id`, `name`, `status` | Existing source of truth if available |
| `employee_department_assignments` | `id`, `employee_user_id`, `department_id`, `assigned_by`, `starts_at`, `ends_at`, `revoked_at` | Employee is staff/scheduler/scanner, never automatically a scholar |
| `duty_shifts` | `id`, `student_id`, `department_id`, `start_at`, `end_at`, `status`, `created_by`, `published_by`, `published_at`, `note` | Planned assignments only, not gratis credit |
| `duty_shift_changes` | `id`, `duty_shift_id`, `actor_id`, `event`, `reason`, `before_json`, `after_json`, `created_at` | Audited edits/cancellations |

A server-side `DutySchedulingService` checks active employee assignment, scholar semester status, overlap with existing shifts, maximum shift length when policy exists, and scheduling cutoffs. Provide day/week calendar plus roster and optional recurring templates. Staff can view schedules scoped to their departments; Head/Assistant have global monitoring. **Scheduled hours must not count as completed hours**: legacy scanner records remain authoritative. Existing gratis time-in/time-out and its handling of unscheduled scans remain unchanged until office approves a modification.

### 4.3 Devotion (paperless verification, not diary storage)

**Proposed default**: `devotion_entries` with `id`, `student_id`, `academic_period_id`, `entry_date`, `verified_by`, `verified_at`, `status`, `review_note`; unique(`student_id`,`academic_period_id`,`entry_date`) when **one devotion per date** is the confirmed rule. No diary text/image by default.

If policy allows multiple entries per day or batch counts, **do not impose that unique index blindly**. Instead design a `devotion_verification_batches` ledger with explicit covered dates, idempotency key, verified count, non-overlap constraint checked transactionally, verifier and correction events. This choice is **TBD** with Assistant/Cell Leader.

### 4.4 Grades (the critical upload-light design)

| Table | Key columns / constraints | Notes |
| --- | --- | --- |
| `grade_submissions` | `id`, `student_id`, `academic_period_id`, `revision`, `status` (`draft`,`submitted`,`needs_correction`,`verified`,`superseded`), `source_method`, `submitted_at`, `locked_at`; unique(`student_id`,`academic_period_id`,`revision`) | Separate revisions; no edit to approved revision in place |
| `grade_items` | `id`, `grade_submission_id`, `subject_code`, `subject_name`, `units`, `grade_raw`, `grade_numeric` nullable, `grade_status` (`final`,`incomplete`,`dropped`,`other`) | Subject-by-subject; use decimal precision appropriate to school's grade scale |
| `grade_verifications` | `id`, `grade_submission_id`, `decision` (`verified`,`needs_correction`,`revoked`), `verification_source` (`official_physical_report`,`authorized_registrar_record`,`other_approved`), `verified_by`, `verified_at`, `remarks`, `source_reference` nullable | Append-only evidence that an authorized source was checked, **not** evidence that a file was uploaded |
| `grade_rule_sets` (optional) | `id`, `academic_period_id` or program, `scale`, `minimum_or_maximum_average`, `failed_subject_policy`, `incomplete_policy`, `calculation_json`, `effective_at` | Only implement after official grading rules are confirmed |

**Grade workflow/state machine**

```text
Student Draft --submit--> Submitted (locked)
Submitted --assistant compares to official source--> Verified
Submitted --mismatch / missing source--> Needs Correction
Needs Correction --student creates new revision--> Submitted (new revision)
Verified --authorized discrepancy action--> Revoked/Superseded + fresh verification required
```

- Grades may be entered by the scholar, but **only an authorized verifier can grant verified status**. No student can verify self-submitted grades, even if they also hold a scanner role; handle dual-role conflicts via policy.
- The Assistant sees the entire semester's subject/units/grades table plus GWA **only when calculation rules are confirmed**; the Head can inspect exactly the verified revision and verifier/source during renewal.
- For no portal: student presents an accepted **official document in person**, or office compares with authorized registrar data. Staff records document type/verification date/reference rather than storing an image.
- Do not treat typed values, a screenshot seen casually, or a self-attestation as an official proof. If neither physical nor authorized source exists, mark the grade set **unverified** and route to exceptions; do not forge confidence.
- On a correction, invalidate dependent eligibility and require re-evaluation of applications using grades; preserve historical decisions via revision/snapshot and explicit reconsideration flow.
- Weighted GWA, pass/fail/INC, excluded subjects and incomplete grades are **TBD**; do not invent a school's grade formula.
- Recommended queries: index `grade_submissions(student_id,academic_period_id,status)` and `grade_verifications(grade_submission_id,verified_at)`; grade items indexed by submission.

### 4.4a Private Old COR and Gradeslip evidence — Renewal only (v0.3)

**KNOWN checklist:** Updating = gratis, fellowship, caregroup, devotion; Renewal = old COR, gratis, fellowship, caregroup, gradeslip. **KNOWN new product intent:** Student uploads **Old COR and Gradeslip** to private Google Drive storage through Laravel. Student must see only own documents, never other students' documents nor Drive folder listings. Assistant/Head need appropriate review access. Documents remain unverified until actual authorized checking occurs.

**PROPOSED workflow:**
1. Head/Assistant opens the enrollment-linked Renewal cycle. Student logs in and selects **Renewal → Old COR / Gradeslip → Upload**. Application binds documents to student ID, required document type, source academic period, and renewal cycle.
2. Authenticated Laravel endpoint applies `RenewalDocumentPolicy::upload` and validates actual MIME/content, extension, max bytes, page count where feasible, per-student quotas, and period constraints. Accept *only* policy-approved PDF/JPEG/PNG; never allow executable or active content. Generate opaque storage names, not identifying original names.
3. Laravel Drive integration uses one **office-controlled OAuth 2.0 account** or institutional Shared Drive when available. It uploads through the Drive API into a restricted application-managed folder; **no public/anyone-with-link permission** is created and student Google accounts need no Drive access. Avoid persistent local file storage; temporary PHP uploaded files may exist transiently and must be cleaned up. Drive file belongs to the office account/Shared Drive, not the student's personal Drive.
4. After a successful Drive upload, database stores the opaque `drive_file_id` and metadata. A failed upload or missing Drive file must not be marked submitted. If registration is retried after an uncertain response, use an idempotency key and reconciliation job/process to avoid duplicate orphaned Drive objects.
5. Student sees only their own file metadata and a **Laravel-protected** preview/download URL such as `/renewal/documents/{document}/view`. Backend performs fresh session authentication, policy checks and Drive API read/stream; never disclose permanent Google `webViewLink`, `webContentLink`, public links, access tokens, or folder IDs. Sharing a Laravel link alone must NOT bypass login/ownership.
6. Assistant/Head see authorized students' documents from their Renewal review queue and can mark `under_review`, `verified`, `needs_correction`, `rejected` with reason, reviewer and time. **Uploaded file is proof submitted, not proof authentic**. Staff must use approved authenticity method; typed grades remain unverified until official-source review.
7. On correction, student uploads a new revision; old file and audit history remain subject to the retention policy. Replacing evidence revokes/invalidates prior verification, re-evaluates renewal eligibility, and can require a fresh decision if already approved.
8. Deletion and retention are controlled by the office policy, with an explicit relationship between DB row, Drive file, audit events and backup/reconciliation behavior. No silently public files, automatic deletions of required official records, or unrestricted Drive UI access to students.

**New logical table** `renewal_documents`: `id`, `student_id`, `application_id`, `academic_period_id`, `document_type` (`old_cor`,`gradeslip`), `source_academic_period_id` nullable, `revision`, `drive_file_id` (server-only), `file_mime`, `file_bytes`, `checksum_sha256` nullable, `storage_state` (`uploading`,`stored`,`error`,`deletion_pending`,`deleted`), `review_status` (`pending`,`under_review`,`verified`,`needs_correction`,`rejected`), `submitted_at`, `reviewed_by`, `reviewed_at`, `review_note`, `superseded_at`, timestamps. Index `(student_id, application_id, document_type, revision)` and `(application_id, document_type, review_status)`; add an appropriate unique constraint to enforce one current revision/type per application. Preserve each past version and its verification in separate append-only `document_review_events` and business `audit_events`. Do not publish `drive_file_id` in API resource JSON.

**Storage adapter contract:** `PrivateDocumentStorage::put(UploadedFile $file, OpaqueKey $key): StoredObject`, `readStream(StoredObject $object)`, `delete(StoredObject $object)`; implementation `GoogleDrivePrivateStorage`. `RenewalDocumentService` owns state transitions and idempotency; controllers/Livewire components enforce `auth` and policies before storage calls. Keep provider tokens encrypted in configuration/secret storage (never frontend, logs or DB audit payloads). Narrow OAuth scopes as feasible.

**Google Drive integration caveat:** A standalone service account cannot use its own personal Drive storage quota for file ownership; use an office user's **OAuth 2.0** credentials for My Drive uploads, or a supported institutional Shared Drive with appropriate service credentials. Google Drive storage quotas, OAuth consent/scope limitations, request quotas, credentials continuity and the school's privacy policy must be checked before implementation. Shared Drive membership must not inadvertently expose all students' documents to broad teams.

**Threat model / acceptance:** Horizontal access IDOR attempts, logged-out/private-window access, swapped student/document IDs, forged upload MIME, upload of executable, duplicate uploads, Drive permission drift, disabled staff account, token expiration, oversized uploads, loss of Drive connectivity, revocation/correction, and unaudited document export must all be tested. Retrieval through a server proxy can consume Hostinger bandwidth, so preview/download should be paginated/rate-limited as appropriate and storage/bandwidth quotas monitored. A student who can view their own document may still screenshot/save it; the guarantee is **other students cannot gain access**, not copy prevention.

**TBD with Assistant/Head:** exact acceptable document formats and term mapping; size cap; how to authenticate official gradeslip/COR; staff retention policy; uploader's allowed replacement period; maximum file count; whether alternative in-person check is supported; Drive account ownership/available storage.

### 4.5 Voucher and audit

| Table | Key columns / constraints | Notes |
| --- | --- | --- |
| `renewal_vouchers` | `id`, `application_id` unique, `code_hash` unique, `code_ciphertext` (encrypted), `status` (`issued`,`redeemed`,`void`,`expired`), `issued_at`, `expires_at`, `redeemed_at`, `redeemed_by`, `void_reason` | One active voucher per approved renewal application; safe explicit reissue history if approved |
| `voucher_events` | `id`, `voucher_id`, `event`, `actor_id`, `occurred_at`, `reason`, `metadata_json` | Issuance, validation (if retained), redemption, void, reissue |
| `audit_events` | `id`, `actor_id`, `subject_type`, `subject_id`, `action`, `correlation_id`, `metadata_json`, `created_at` | Immutable business events; no raw grades or QR secrets in generic log metadata |

Voucher codes should use a cryptographically secure random generator and a unique database constraint; validate by secure lookup (e.g., hash of the presented code), not predictable ID. Render HTML/print view and QR on demand instead of storing individual PDFs. Store a separately encrypted recoverable code for authorized re-display, alongside a hash for secure lookup; protect the encryption key and plan for key rotation. A hash alone cannot reproduce a voucher for the student. If policy instead allows only one-time reveal, redesign display/print UX accordingly. Redemption must be atomic and idempotent, including concurrent scans. Monetary properties, expiry and redemption authority are **TBD**.

## 5. Requirement engine and eligibility contract

**Proposed service interfaces (conceptual PHP, not repository-specific implementation):**

```php
interface RequirementProgressSource
{
    public function getProgress(int $studentId, int $academicPeriodId, array $rule): RequirementProgress;
}

interface EligibilityEvaluator
{
    public function evaluate(int $studentId, int $applicationCycleId): EligibilityResult;
}

interface ApplicationWorkflow
{
    public function submit(int $actorId, int $applicationId): ApplicationDecision;
    public function review(int $actorId, int $applicationId, string $decision, ?string $reason): ApplicationDecision;
}
```

`RequirementProgress` includes source, measured value, unit, source cutoff, and verification status. `EligibilityResult` includes rule-set version, each requirement result (`satisfied`, `needs_action`, `unverified`, `exempted`), overall eligibility, as-of timestamp and reasons. Build strongly typed value objects/DTOs consistent with existing project conventions.

**Data source mapping:**
- `gratis_hours`: existing validated gratis attendance calculation through adapter; target 60 hours **for renewal if confirmed**.
- `caregroup_sessions`: unique accepted session-attendance events.
- `fellowship_sessions`: unique accepted fellowship events.
- `devotion_entries`: verified, nonduplicated entries only (**Updating checklist**).
- `old_cor`: verified check of previous COR document against authorized evidence (**Renewal checklist**).
- `gradeslip`: verified official grade document check plus verified semester grade submission, if subject-level grades are required (**Renewal checklist**).
- `manual_exception`: authorized, reasoned waiver/exception only when policy allows.

**Cycle semantics**

| Requirement | Midterm Updating | Finals Updating | Renewal |
| --- | --- | --- | --- |
| Gratis hours | Yes — progress threshold TBD | Yes — progress threshold TBD | Yes — completion target (60 hours expected; exceptions TBD) |
| Fellowship attendance | Yes — progress threshold TBD | Yes — progress threshold TBD | Yes — completion threshold TBD |
| Caregroup attendance | Yes — progress threshold TBD | Yes — progress threshold TBD | Yes — completion threshold TBD |
| Devotion | Yes — verified progress TBD | Yes — verified progress TBD | **No** — not on student-confirmed checklist |
| Old COR | No | No | **Yes** — official evidence check |
| Gradeslip | No | No | **Yes** — official-source grade/document verification |

- **Updating** (Midterm/Finals): strictly a scheduled 7-calendar-day submission period; check its four required categories. An arbitrary `> 0` threshold is **not assumed**.
- **Renewal**: submission occurs during the configured Enrollment-linked renewal window; check its five required categories, completion/grade criteria, then workflow approvals. **Do not require Updating devotion for Renewal unless a future rule change is formally confirmed.**
- Students should see `recorded progress`, `verified progress`, `required threshold`, and `missing/uncertain reasons` separately.
- Re-evaluate on submission **and** approval. Capture a per-application rule version and decision evidence. If rules change after submission, use the approved versioning/reassessment policy rather than silently mutating an old approval.

## 6. Application lifecycle and approval semantics

### Proposed states

```text
DRAFT
  -> SUBMITTED
  -> NEEDS_ACTION (can resubmit)
  -> UNDER_REVIEW
  -> ASSISTANT_VERIFIED (renewal) / APPROVED (updating, if authorized)
  -> HEAD_APPROVED (renewal)
  -> REJECTED
  -> WITHDRAWN (before final decision, if policy allows)
```

Implement **separate transition matrices per cycle** rather than letting an updating action unintentionally issue a renewal voucher. All changes take place through transactional services, not direct UI updates to a `status` column.

### Updating
1. Scholar Head or Assistant (as authorized) configures **Midterm** or **Finals** Updating for a semester: 7-calendar-day window, four-item checklist, versioned progress rules. Publish permission is separately controlled (TBD).
2. Student dashboard lists **gratis, fellowship, caregroup and devotion** with automatic recorded/verified progress and the opening/closing dates; student submits within the active week. An application is a digital *submission of already recorded evidence*, not a request to upload attendance images.
3. Backend checks window and evaluates/snapshots evidence; missing requirements go `NEEDS_ACTION` (or `UNDER_REVIEW` if policy permits exceptions).
4. Assistant triages and may approve routine eligible submissions **if** delegated. Head handles exceptions/final stage **if** required by confirmed policy.
5. Student sees status and reasons; no renewal voucher is issued by default. Closing submissions does not automatically delete or approve pending reviews.

### Renewal
1. Head or Assistant schedules a Renewal cycle **alongside enrollment dates** (duration is explicitly configured; not automatically one week). Configure which academic periods the old COR and gradeslip must cover.
2. Student applies within that window. Review screen shows the five requirements: **old COR, gratis hours, fellowship attendance, caregroup attendance, gradeslip**. Existing attendance totals are pulled automatically; no ordinary attendance uploads.
3. Assistant verifies old COR against an accepted prior enrollment document and gradeslip against an official grade source (where allowed without retaining image copies). The grade-submission revision must be `VERIFIED` under applicable grade rules. **Devotion is not on this Renewal checklist**.
4. Server verifies configured completion criteria, verified document evidence, window, and any authorized exceptions. Assistant records `ASSISTANT_VERIFIED` or requests correction. Head final-approves/rejects if that is the approved authority split (TBD).
5. Inside a **single database transaction**, finalize approved application and create unique voucher only once. Use DB uniqueness and state locking to prevent simultaneous duplicate approvals.
6. Show voucher in student profile; validation and redemption require a separate authorized workflow.

### Review queue
Show indexed, paginated rows with filters by cycle, semester, status, requirement failures, grade verification and assigned reviewer. Provide drill-down, reasoned review decisions, and safe batch action. For batch decisions, **re-authorize and re-evaluate each application on the server**; report partial successes and conflicts, never silently skip.

## 7. Scanner workflow contracts

### Shared scan pipeline for new contexts

1. Authenticated leader/scanner opens an authorized context-specific mobile terminal/session.
2. Client requests camera permission over HTTPS; no mandatory native app.
3. Client sends QR payload + session ID + idempotency key; backend resolves the existing student identity safely.
4. Server checks session active window, scanner assignment/scope, student eligibility for that event, and duplicate attendance constraint.
5. Server creates one attendance record or returns an explicit already-recorded response.
6. Audit scanner identity and any correction. Never trust a forged client timestamp to determine attendance.

### Contexts
- **Gratis duty:** no refactor by default; reuse current terminal, route, source tables, and validated hour computations.
- **Caregroup:** Cell Leader scans assigned student for an active caregroup session.
- **Fellowship:** Pastor creates/authorizes applicable sessions and grants time-boxed scanner assignments to leaders under their scope.

### Corrections
Require permission, reason, who/when, original record reference; attendance changes trigger targeted progress re-evaluation. Decide whether `excused` events count from official policy, not from guesswork.

## 8. API/Livewire boundary (illustrative, adapt after code inspection)

| Operation | Input contract | Server action / output |
| --- | --- | --- |
| `getScholarDashboard(period)` | Authenticated actor; selected period | Authorized progress from adapters, statuses and decisions |
| `scanSession(session, qr, idempotencyKey)` | Scanner + valid assignment | Attendance event or duplicate result |
| `submitGradeSubmission(submission)` | Own student + line items + period | Locked submission revision; pending verification |
| `verifyGrades(submission, source, reference)` | Authorized verifier + approved source | Verification event + current verified revision |
| `saveApplicationCycle(cycle, window)` | Head/Assistant with schedule-management permission | Draft or published Midterm/Finals 7-day window, or Enrollment-linked Renewal window; audit actor and conflicts |
| `uploadRenewalDocument(application, kind, file)` | Own student + valid Renewal window + approved type/size | Private Drive upload + metadata row; remains pending review |
| `viewRenewalDocument(document)` | Authenticated student owner or authorized reviewer | Stream via restricted Drive API gateway after policy check |
| `verifyApplicationDocument(application, kind, source)` | Authorized checker + accepted private old COR / gradeslip evidence | Attributed verification event; never auto-verify solely on upload |
| `scheduleGratisShift(student, department, times)` | Assigned Employee or authorized Head/Assistant | Validate department scope/overlaps; create planned shift without duty credit |
| `submitApplication(cycle)` | Authorized student + within window | Snapshot + status + missing items |
| `reviewApplication(application, decision, reason)` | Authorized reviewer + permitted transition | App review event, updated status |
| `finalizeRenewal(application)` | Head (if policy confirmed) + eligibility | Atomic approval + voucher issuance |
| `redeemVoucher(code)` | Authorized redemption user + nonredeemed code | Idempotent redemption event |

Apply Form Requests / Livewire validation, rate limiting, CSRF and authentication as appropriate to the existing app. Never expose a global student-ID route without owner/scope authorization. API paths and class namespaces are left open until repo discovery.

## 9. Auditing, privacy, and integrity

**Mandatory audit actions**: document upload/replacement/view/download/rejection/verification/deletion, submitted/resubmitted grades, grade verified/revoked/corrected, rule published/changed, session assignment/revocation, duty shift create/publish/change/cancel, attendance correction, devotion verification/correction, application submitted/reviewed/overridden/approved/rejected, voucher issued/redeemed/voided/reissued.

Audit record minimum: actor ID, action, subject IDs, timestamp, prior/new status or related revision, reason when needed, correlation/request ID. Avoid dumping full grade arrays, official document contents, QR payloads or private tokens into generic logs. Reserve grade detail for authorized grade tables and restricted history view. Define retention and access policy with scholarship office before production.

Use model policies **and** query scoping, protected exports, prepared/Eloquent queries, DB constraints, transactions, nonpublic storage if exceptions exist, and no arbitrary client-specified scanner role. Include a rollback plan, migration backups, and recovery test.

## 10. Hostinger / storage-conscious implementation

- **No attendance/progress image uploads.** Attendance, duty scheduling, devotion, decisions, vouchers and subject-grade rows are structured records; **Old COR and Gradeslip** are permitted Renewal file uploads stored privately in Google Drive.
- Uploaded Gradeslip is stored in Drive, not persistently on Hostinger. An authorized reviewer must still verify against accepted evidence; upload by itself cannot set grades to verified. Failure/unavailability of the Drive API leaves the document pending with a safe retry path.
- Vouchers/reports render from data on demand. CSV exports can be streamed without permanently keeping files.
- Define strict PDF/JPEG/PNG type/content allowlisting, configurable small size/file-count limits, upload rate limits, temporary-file cleanup, access-controlled Laravel download gateway, Drive quota monitoring, failure reconciliation and a verified deletion/retention procedure. Never share Drive folders or public links with students.
- Index common filter/lookup columns; paginate all student lists; avoid N+1 queries and all-row Livewire hydration; do not poll every dashboard constantly.
- Prefer database transactions and synchronous small actions; if queues/scheduler are used, verify actual cron/worker capability for the target hosting plan. No assumptions about persistent worker processes.
- Establish database size/headroom monitoring and off-host encrypted backup/restore procedures; check school data-privacy policies.

## 11. Testing and acceptance matrix

| ID | Test / evidence needed | Release gate |
| --- | --- | --- |
| T-01 | Existing QR, duty clock-in/out, historical 60-hour calculations unchanged | Blocker |
| T-02 | Unauthorized employee/cell leader/pastor/scanner cannot scan outside scope | Blocker |
| T-03 | Parallel repeated caregroup/fellowship scans produce one attendance record | Blocker |
| T-04 | Devotion duplicate/overlapping verification cannot inflate totals | Blocker |
| T-05 | Student cannot view another scholar's grades or voucher | Blocker |
| T-06 | Student cannot mark their own grades verified; official-source verification is attributable | Blocker |
| T-07 | Edited/corrected verified grade creates revision and invalidates affected eligibility | Blocker |
| T-08 | Updating rules and renewal rules can differ by period and version | Blocker |
| T-08a | Updating start Nov 10 allows submit through Nov 16, rejects before Nov 10 and beginning Nov 17 (Asia/Manila; midnight assumption TBD), exactly 7 dates | Blocker |
| T-08b | Renewal window follows configured enrollment dates, supports durations other than 7 days, rejects submissions outside window | Blocker |
| T-08c | Updating requires gratis/fellowship/caregroup/devotion; Renewal requires old COR/gratis/fellowship/caregroup/gradeslip and does not silently require devotion | Blocker |
| T-08d | Verified old COR and official gradeslip checks required; attendance taken from existing data without uploads | Blocker |
| T-09 | Ineligible or unverified renewal cannot reach final approval unless an expressly permitted, audited exception exists | Blocker |
| T-10 | Concurrent renewal approvals generate at most one active voucher | Blocker |
| T-11 | Concurrent voucher redemption is idempotent; voided/expired voucher rejected | Blocker |
| T-12 | Audit shows actors/reasons for verification, changes, overrides and final decisions | Blocker |
| T-13 | No file uploads for gratis/fellowship/caregroup/devotion/updating; only authorized Renewal Old COR/Gradeslip uploads, Drive private storage, works on mobile | Blocker |
| T-16 | Student A cannot discover/view/download Student B Old COR or Gradeslip by guessed IDs/URLs; staff access scoped, authenticated, audited | Blocker |
| T-17 | Drive files remain restricted (no anyone-with-link), Drive folder listings never leak, documents can be previewed through authorized Laravel gateway | Blocker |
| T-18 | Invalid/oversized/malicious uploads rejected; Drive outages, quota exhaustion and transient upload failures do not mark document verified/submitted | Blocker |
| T-19 | Employee schedules only assigned department shifts; Head/Assistant see all, overlap detected; scheduled hours never inflate verified gratis hours | Blocker |
| T-14 | Paged Assistant queue filters correctly for a representative-sized dataset | Required |
| T-15 | Staging deployment, backup, restore and rollback rehearsal successful | Blocker |

Use Laravel feature tests, policy tests, service/unit tests and database integration tests; test actual installed version and existing suite. Include negative tests, race-condition tests, and regression tests for the current gratis module.

## 12. Implementation phases / no big-bang rewrite

**Phase 0 — Discovery + baseline (must complete first)**  
Capture schema, permissions, scanner flow, host capabilities, tests and actual policy answers. No schema redesign until compatibility is proven.

**Phase 1 — Academic periods + requirement engine + adapter**  
Add versioned rule definitions, progress DTOs, `GratisProgressAdapter`, scoped student progress display. Do not alter existing scanner.

**Phase 2 — Grade submission and verification**  
Add subject-level semester grade revisions, official-source verification, private Drive-backed gradeslip/old COR upload gateway, Assistant queue, Head visibility, grade-driven eligibility invalidation, audit/tests. No attendance/progress uploads.

**Phase 3 — Updating/renewal workflows + review queue**  
Implement application lifecycle, snapshots, Assistant/Head authorizations, exception queue, guarded batch operations.

**Phase 4 — Caregroup/fellowship attendance + devotion**  
Reuse QR resolver; add sessions, scoped scanner assignments, deduplication, verification and corrections.

**Phase 5 — Voucher lifecycle + reports**  
Issuance after authorized final renewal approval, on-demand render, validation, redemption and controlled reissue.

**Phase 6 — Hardening / rollout**  
Regression, staging, synthetic representative load, backups, audit/policy review, rollback plan, shadow/parallel checking during an agreed semester window.

Phase order may be adjusted for stakeholder needs, but **foundational policy and schema verification cannot be skipped**.

## 13. Definition of Done for any module

- [ ] Business rule linked to a confirmed policy decision or clearly configurable behavior.
- [ ] No breaking changes to existing gratis attendance without separate approved scope.
- [ ] Migration + indexes/constraints + rollback approach reviewed.
- [ ] Backend policy authorization and record scoping tested.
- [ ] Service state transitions, validation, idempotency/concurrency tests pass.
- [ ] UI supports mobile and surfaces clear error/verification reasons.
- [ ] Audit and privacy requirements met; no unintended media upload.
- [ ] Actual `php artisan test` (or project's equivalent), migration checks, and staging validation performed; report what ran, what failed, and what was not verifiable.
- [ ] Documentation and `HANDOFFS.md` updated with file paths, decisions, open questions and next steps.

## 14. Pending decisions (must be confirmed; see HANDOFFS.md)

1. Exact updating progress criteria per Midterm and Finals; **7-calendar-day duration is known**, but time-of-day cutoff, late/extension policy and minimum thresholds are TBD.
2. Caregroup/fellowship session counts and no-show/excused/makeup treatment.
3. Devotion verification unit (per day, per week, batch count) and authority/substitute.
4. Acceptable official gradeslip and old COR, source semesters and who may verify them; registrar access if any; exact private Drive retention and document authenticity policy (student has proposed uploads).
5. Grades scale, weighted average method, handling of INC/DRP/fails/retakes and minimum requirements.
6. Assistant vs Head permission to approve updating, renewal and overrides.
7. Student eligibility status and semester rollover/carryover rules.
8. Voucher fields, issuance trigger, expiration, amount (if applicable), redemption authority and reissue policy.
9. Data retention/privacy, Google Drive document upload permission, acceptable reviewer access and archival/deletion policy.
10. Hosting plan specifics and repository-defined stack limitations.
11. Enrollment/Renewal date relationship (must renewal match enrollment exactly, or fall within a broader enrollment interval?), and who can publish/edit schedules.


## 15. v0.3 evidence/privacy acceptance notes

The office-controlled Google Drive OAuth integration is **proposed**, not yet configured or tested. Student-facing URL is always application-owned; no direct Drive folder access or `anyoneWithLink` ACL. Student ownership does not imply Assistant/Head lack access: they require authorized verification visibility. Staff with direct access to the underlying office Drive account are operationally privileged and must be governed by the scholarship office; app policies cannot restrict a person who separately signs into the owner Drive account.

One private folder per student may help organization, but is **not** the security boundary: Laravel record ownership + Drive restricted ACLs + protected API proxy are. Prefer opaque object names and document IDs. Check Google Drive quota and offsite backup/continuity; using Google Drive as primary evidence storage does not replace a documented backup process.

## 16. Engineering verification update (2026-11-07)

Repository discovery is complete. The existing Gratis scanner/service, semester records, compliance records, roles/permissions, Livewire components, and focused tests were inspected before implementation. The worktree contains user-owned partial rule/document/dashboard changes and is intentionally not reset.

The focused baseline scholarship/attendance run passed: **16 tests, 102 assertions**. The full suite currently stops at a PHP **128 MB** `maennchen/zipstream-php` allocation failure; this is tracked as a test/environment diagnosis item, not an application regression, until the triggering test path is isolated.

The implementation plan and additive schema work must preserve the exact default semantics: 60 verified Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified devotion months, and GWA `<= 2.50`.

## 17. Implemented contract and verification update (2026-11-07)

The staged implementation now covers the following additive schema and service contract:

- `scholarship_rule_sets` stores term/purpose-scoped published versions and JSON configuration. Published protected fields are immutable; applications retain the selected rule and a serialized evaluation snapshot.
- `scholarship_cycles`, `updating_applications`, Renewal snapshots, and the legacy Renewal-window bridge provide seven-calendar-day Updating periods and enrollment-linked Renewal periods.
- `renewal_documents` uses the `PrivateDocumentStorage` boundary. Files are served through the authorized Laravel controller; Drive IDs, links, and tokens are never student-facing.
- Department assignments and duty schedules are scoped and conflict-checked. Scheduled time does not create `GratisHour` records.
- Session, scanner, and attendance tables reuse `AttendanceTerminalService::lookupUser` for the existing QR identity and write only Caregroup/Fellowship records.
- Devotion verifications are scoped, unique by student/month/term, auditable, and revocable without deleting history.
- Review services enforce stored snapshots and pending-review states. Renewal final approval issues at most one voucher; voucher issue/redeem/void operations are transactional and audited.

The exact default compliance contract is regression-tested: 60 Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified devotion months, and GWA `<= 2.50`. No new module changes the existing Gratis scanning service.

Verification completed locally: focused feature suites passed; all migrations ran; Pint and `composer run visible` passed; direct full Pest with a test-only 256 MB limit passed **266 tests / 1,605 assertions**. At the default 128 MB one-process limit, the cumulative spreadsheet path reaches `zipstream-php`; this is an environment/test-process limitation and production memory was left unchanged.

Review hardening is also in place: missing scoped rules and unconfigured non-test document storage fail closed; approval re-evaluates current evidence against the immutable submitted rule version while retaining the submission snapshot; scanner, enrollment, assignment, devotion correction, and draft-queue regressions are covered.

The Google Drive adapter remains unverified against live office credentials. Policy-dependent thresholds, authority, document retention/authenticity, attendance/devotion exceptions, voucher expiry/reissue, staging backup/restore, and real camera/browser checks remain release gates.

## 18. Comprehensive integration and security verification (2026-11-08)

### Integrated role/access matrix

The implemented authorization model was checked through feature tests and the local Flux UI:

| Role | Verified scope | Remaining live check |
| --- | --- | --- |
| Super Admin | Administrative module access and protected technical operations | Staging account/permission review |
| Scholar Head | Scholarship workspace, periods/rules, schedules, sessions, review and final-scope paths | Office authority policy and staging visual pass |
| Scholarship Assistant | Periods, duty schedules, sessions, document/review workspace and student records within permission scope | Staging visual pass and office delegation policy |
| Employee | Employee portal, assigned-department duty scheduling, existing Gratis scanner boundary | Real device/HTTPS scan and assignment rollout |
| Cell Leader | Assigned Caregroup attendance and devotion verification boundaries | Real device/HTTPS scan and caregroup roster policy |
| Pastor | Fellowship oversight/scope restrictions | Real device/HTTPS scan and pastor assignment policy |
| Student | Own dashboard, requirements, planned duties, applications, documents and voucher ownership | Full mobile journey against staging data |

Sensitive Livewire render/refresh actions re-authorize. Document routes require the student owner or the explicit scholarship document-review permission. A Student A/Student B IDOR test covers manipulated document IDs/URLs; Pastor and Cell Leader document access is denied. Renewal gradeslip evidence is based on the current verified Renewal document, not a legacy grade-slip row alone.

### End-to-end boundaries verified

- The existing student QR resolver is reused for all three contexts. Gratis remains in `AttendanceTerminalService`; Caregroup and Fellowship are session-bound and write only their own tables.
- Duplicate, unauthorized, expired, inactive, wrong-term, and invalid-assignment attendance cases are rejected. No scheduled duty record creates completed Gratis hours.
- Updating periods are server-validated as exactly seven calendar days. Renewal periods synchronize with enrollment-linked windows while preserving a cycle once it has history.
- Rule lookup fails closed when a scoped published rule is absent. Submitted applications retain both rule identity and evaluation evidence; later publication does not rewrite historical approval state.
- Approval re-evaluates current evidence against the submitted rule version. Missing or policy-dependent evidence remains pending/incomplete and is not silently auto-approved.
- Voucher issue/redeem/void/reissue constraints are transactionally guarded and audited; duplicate approval cannot create multiple active vouchers.
- Private document storage is abstracted behind a testable adapter. The filesystem adapter is verified locally; Google Drive transfer and restricted ACL behavior still require office credentials. Drive IDs, links, and tokens are not student authorization data.

### Current test evidence

The latest local run record is:

- focused UI slices: **8 passed / 25 assertions**;
- security/workflow slices: **43 passed / 298 assertions**;
- dashboard/application slices: **25 passed / 125 assertions**;
- role/security regression slice: **29 passed / 250 assertions**;
- full Pest at test-only `256M`: **279 passed / 1,663 assertions / 93.71s on the final rerun**;
- full Pest at default `128M`: cumulative spreadsheet processing reaches the `zipstream-php` allocation failure at `File.php:334`; isolated spreadsheet tests pass at that limit (**24 / 125 assertions**);
- Pint, `composer run visible`, and local migration-status checks: passed.

No production PHP memory requirement was changed. The 128 MB issue remains a test-process/environment limitation pending CI/staging configuration review.

### Migration and recovery requirements

The new tables use explicit foreign-key names where MySQL identifier length could otherwise fail. The legacy rule-scope migration is intentionally non-destructive and does not null scope columns; legacy applications without a trustworthy evaluation snapshot require office reconciliation. Local migration status is not a substitute for a staging rehearsal.

Before deployment, take an encrypted off-host staging backup with `mysqldump --single-transaction --routines --triggers --set-gtid-purged=OFF --no-tablespaces`, restore it into a new isolated database with `mysql`, run migrations, compare critical row counts and historical snapshots, and execute the complete Updating -> Renewal -> voucher journey. Rollback is a database endpoint switch to a restored known-good copy, not a destructive production migration. The commands were documented in `HANDOFFS.md` but not run here because staging credentials and the client binaries are unavailable.

### Release decision

The system is **not production-ready yet**. Remaining blockers are live Google Drive OAuth/ownership/ACL verification, staging backup/restore, camera/HTTPS/mobile validation, exact office policy for thresholds/exceptions/authority/document retention/voucher rules, and legacy-record reconciliation. These blockers cannot be safely inferred from the repository or local mocks.

## 19. Hostinger-style staging readiness verification (2026-11-08)

### Verified integration contracts

- The existing Gratis scanner and `AttendanceTerminalService` remain unchanged as the source of completed Gratis hours. Duty schedules are display/planning records only; Caregroup/Fellowship session scans write their own attendance tables.
- The existing Renewal UI accepts PDF/JPG/JPEG/PNG/WEBP. The Livewire temporary-upload gate now includes PDF, and the service retains its 20 MB validation limit before private storage.
- The private Drive adapter uses `multipart/related` for small metadata-plus-media uploads and resumable upload initialization plus media PUT for files over 5 MB. OAuth access tokens are refreshed per operation, upload failures throw before application verification, replacement cleanup remains transactional, and protected downloads include private/no-store cache control.
- All role dashboards are covered by a redirect/render/navigation matrix for Super Admin, Scholar Head, Scholarship Assistant, Employee, Cell Leader, Pastor, and Student. This is route/Livewire rendering evidence; it is not a substitute for mobile browser/device acceptance.

### Staging prerequisites and non-assumptions

The lock-compatible deployment runtime is PHP 8.4.x (`composer.json` requires `>=8.3 <8.5`) with `ext-iconv` and the other Composer platform requirements. The local PHP 8.5.11 CLI fails `composer check-platform-reqs --no-dev` because PhpSpreadsheet requires `<8.5` and iconv is unavailable. The web root must be Laravel `public/`; Node is build-time only. Run `composer install --no-dev --prefer-dist --optimize-autoloader`, `npm ci`, `npm run build`, `php artisan storage:link`, and then explicit migration/status checks on an isolated staging database.

Staging must use HTTPS, `APP_DEBUG=false`, a unique secret `APP_KEY`, secure HTTP-only cookies, database-backed shared session/cache/queue, protected private storage, upload limits compatible with 20 MB documents, and a proxy configuration that trusts only the actual hosting proxy. No persistent queue worker or scheduler is assumed: `schedule:list` currently reports no scheduled tasks, and any Hostinger cron/queue process must be configured and tested explicitly in UTC.

### Security and dependency gate

`composer audit --locked --no-dev` currently reports 55 advisories across 15 packages, including one critical Laravel Framework advisory and high/medium findings in Laravel, Livewire, Guzzle, Symfony, PhpSpreadsheet, CommonMark, Excel, and related packages. This tree is not deployable until the office approves a controlled dependency/lock update and the affected tests plus audit pass. No production memory increase or dependency upgrade was applied during this verification.

### Evidence and remaining external tests

The latest integrated matrix passed 80 tests / 482 assertions. The private document boundary suite passed 8 / 30. Direct full Pest passed 285 / 1,724 in 93.48 seconds under a test-only 256 MB limit on the final tree. Direct full Pest at 128 MB reaches `maennchen/zipstream-php/src/File.php:334`, while the isolated spreadsheet suites pass 24 / 125 at 128 MB. Treat this as test-runner/environment pressure, not a production memory requirement.

Mocks verify Drive request formation, token refresh, failures, downloads, deletes, and storage boundaries. Live OAuth consent, office ownership, restricted ACLs, quota, token rotation, and Drive outage behavior require staging credentials. Likewise, HTTPS camera permission/orientation/scan performance requires a real Android/iOS browser; local feature tests do not prove physical-device capture. Backup/restore requires staging MySQL credentials and client binaries and was not executed.

### Deployment acceptance sequence

1. Remediate Composer advisories in a controlled branch; validate PHP 8.4/extensions and production build.
2. Restore an encrypted staging backup into a new isolated database, run forward migrations, compare critical counts/snapshots, and execute Updating → Renewal → voucher end to end.
3. Configure office-controlled Drive OAuth/folder secrets outside Git; verify restricted ACLs and protected Laravel document access with two test students and authorized reviewers.
4. Run every role dashboard and student journey over HTTPS on a real mobile device; verify camera permission, QR identity reuse, Caregroup/Fellowship separation, and unchanged Gratis time-in/time-out.
5. Validate queue/cron behavior, private storage permissions, log rotation, `/up`, rollback endpoint switching, and office policy sign-off. Until all five gates pass, status remains staging candidate only.

## 20. Final integrated verification record (2026-11-08)

### Local verification

- Focused post-dependency-change matrix: **74 passed / 539 assertions**.
- Full direct Pest: **289 passed / 1,793 assertions / 92.10 seconds** with `memory_limit=256M` applied only to the test process.
- Full direct Pest at `128M`: reproduced cumulative memory exhaustion after substantial suite progress. Isolated `TeamManagementTest` plus `ManagedRoleUsersActionsTest`: **24 passed / 125 assertions at 128M**. This does not justify increasing production memory.
- `vendor/bin/pint --dirty --format agent`: passed.
- `composer validate --strict --no-interaction`: passed.
- `npm run build`: passed with Vite 8.3.6. The only build message is the existing optional-fontaine optimization notice.
- `npm audit --omit=dev`: **0 vulnerabilities** after removing the unused `@google/design.md` package and updating the compatible frontend toolchain.
- `php artisan migrate:status`: all migrations through the final scholarship backfill batch report `Ran`; no `migrate:fresh` was used.

### Runtime and security gates still open

The local CLI is PHP 8.5.11 without loaded `ext-iconv`. `composer check-platform-reqs --no-dev` therefore fails on the locked PhpSpreadsheet PHP <8.5 requirement and iconv. The lock remains at its existing versions; `composer audit --locked --no-dev` reports 55 advisories across 15 packages, including the critical Laravel TokenGuard advisory. Dependency remediation must be performed under PHP 8.4 with a controlled lock update and a fresh regression run.

The role matrix and protected-document/attendance/voucher tests verify server-side boundaries. Browser work verified real Flux rendering for Assistant and Student flows, but live Drive ownership/ACL behavior, HTTPS camera permissions and scan performance, Hostinger plan/extensions, staging MySQL backup/restore, and all-role physical-device acceptance remain external staging checks.

## 21. Controlled dependency and runtime verification (2026-11-08)

The local dependency remediation was performed only after inspecting the dirty worktree and preserving existing user-owned changes. Composer was resolved under an isolated PHP 8.4.27 runtime with `iconv` enabled and without platform bypasses. The root PHP constraint remains `>=8.3 <8.5`, matching the locked PhpSpreadsheet platform boundary.

The safe patch-level resolution is recorded in `composer.lock`: Laravel Framework 13.40.0, Fortify 1.41.0, Livewire 4.4.8, Guzzle 7.16.1, Guzzle PSR-7 2.13.2, CommonMark 2.10.7, Flysystem 3.36.0, Laravel Excel 3.1.70, PhpSpreadsheet 1.30.7, Symfony 8.1.10/8.1.11 including YAML, Laravel Passkeys 0.2.1, and WebAuthn 5.3.12. `composer validate --strict`, optimized autoload/package discovery, `composer check-platform-reqs --no-dev`, and both full and `--no-dev` Composer audits pass; the final Composer audit reports no advisories.

The final application verification record is:

- Full Pest at test-only `256M`: **291 passed / 1,805 assertions / 92.79 seconds**.
- Focused security/role compatibility slice: **18 passed / 93 assertions** after replacing three stale `toThrow(ModelNotFoundException)` Livewire assertions with `assertStatus(404)`. The protected query scopes and fail-closed behavior are unchanged.
- Full Pest at `128M`: cumulative process termination at `TeamManagementTest`; isolated spreadsheet/team tests pass **24 / 125 assertions** at that limit. This is a test-runner memory boundary and does not justify a production memory increase.
- Pint, all migration status checks, production frontend build, `npm audit --omit=dev`, and `composer run visible` pass. Browser smoke checks render the correct admin attendance-session route, staff pages, and student portal pages at desktop/mobile viewports with no application console/page errors.

The staging acceptance contract is unchanged: test with PHP 8.4 and the required extensions; run the full Composer audit; use a private MySQL backup/restore rehearsal; verify live Drive OAuth, restricted ownership/ACLs and token failure recovery; test HTTPS/mobile QR hardware; and obtain the still-pending Updating thresholds, review authority, document/grade authenticity, attendance/devotion exceptions, and voucher expiry/reissue policies. The system must not be called production-ready until those gates pass.

## 22. UI cohesion implementation and verification (2026-11-08)

The frontend now composes the existing Livewire/Flux surfaces into role-oriented workflows without changing the route or permission model. `NavigationService` recursively filters the existing catalog and exposes a stable grouped tree; the shared sidebar renders accessible collapsible branches for desktop and mobile; and `GlobalSearch` flattens only routable leaf entries so grouped navigation does not break search results. Legacy URLs remain available through the existing route definitions.

The dashboard contract is additive. Scholarship Head and Assistant receive an actionable review center linking to existing Updating, Renewal, document, Gratis, and scholar-compliance workspaces. Student progress targets come from the active published `ScholarshipRuleSet` for the relevant purpose, with the existing default requirements preserved. Employee, Cell Leader, and Pastor views add contextual task panels that link to already-authorized scanners, schedules, queues, and verification screens. Duty schedules remain planning data and never credit Gratis hours.

The UI changes do not weaken document ownership checks, protected download endpoints, approval authorization, scanner assignment rules, duplicate scan prevention, or the three attendance contexts. No new role or permission was created. The browser session verified the real Flux Student portal at mobile and desktop sizes, navigation branch interaction, responsive width, and zero console/page errors after fixing the sidebar’s trailing-slash Alpine expression. The session was authenticated as Student; protected staff pages were therefore not represented as browser-verified in this pass.

Verification record:

- Full Pest under PHP 8.4.27 and a test-only `256M` limit: **298 passed / 1,900 assertions / 97.19 seconds**.
- Focused role/dashboard/navigation suite: **31 passed / 445 assertions**.
- Targeted Global Search/restricted admin/session navigation regressions: **11 passed / 61 assertions**.
- Pint, `composer run visible`, Vite production build, Composer validation/platform checks, Composer and npm production audits, and migration status: passed; no pending migrations and no reported dependency advisories/vulnerabilities.

The full suite’s known 128 MB cumulative-process failure remains documented as test/environment memory pressure; isolated affected tests pass and production PHP memory was not raised. Production release remains blocked until staging proves PHP/extensions, backup/restore, live private Drive OAuth/ACL behavior, HTTPS/mobile scanner behavior, hosting workers, and the outstanding office policies.

## 23. Unified Updating and Renewal review workspace (2026-11-08)

The existing `ReviewQueue` abstraction now exposes a serializable `reviewEvidence` payload for selected Updating and Renewal records. It is derived from the selected record's user, academic term, scoped `ScholarshipRuleSet`, stored evaluation snapshot, existing `StudentComplianceService`, and Renewal document relations. It is read-only presentation state; no new persistence or authorization boundary was introduced.

The Updating and Renewal Flux/Blade modals now present the review in separate accessible tabs with explicit tab-to-panel relationships and focus trapping for the custom Updating modal:

- Application summary: student identity, code, department, term, purpose/date, submission status, and submitted rule version.
- Submitted snapshot: the immutable rule/evaluation version and requirement state captured at submission.
- Current evidence or Evidence & documents: current compliance values, Renewal document statuses, the existing protected document-view route, and authorized verification actions.
- Decision: the existing permission-gated approve/reject workflow, rejection validation, voucher/control-number behavior, review history, and return-to-queue action.

The implementation deliberately keeps existing queue filters, routes, approval methods, protected document URLs, server-side policies, and snapshot columns unchanged. A later published rule set cannot change the displayed submitted version for a historical application. Current evidence is labeled as context and is not silently substituted for the submitted snapshot. Missing or malformed snapshots are explicitly marked unavailable/incomplete. Fellowship, Caregroup, Gratis, and Devotion completion uses verification-aware status, and Renewal academic evidence uses the request-scoped Renewal Gradeslip document status rather than legacy grade-slip submissions.

Verification:

- `tests/Feature/ScholarshipReviewWorkspaceTest.php`: Updating and Renewal evidence/presentation coverage passes.
- Review/workflow/dashboard/role/security focused run: **34 passed / 433 assertions / 14.70 seconds**.
- Full Pest under isolated PHP 8.4.27 and test-only `256M`: **303 passed / 1,929 assertions / 100.16 seconds**.
- `vendor/bin/pint --dirty --format agent`: passed.
- `composer run visible`: cache/view clear and Vite production build passed; optional Fontaine optimization notice only.
- Browser Control: authenticated Super Admin dashboard and Updating/Renewal queue pages rendered at desktop and mobile viewport settings with no console/page errors, server-error content, or horizontal overflow. No authenticated pending reviewer record was available for a live modal click-through in the current browser session; the selected-record modal contract is covered by Livewire/Pest tests.

Release status remains **staging candidate only**. Live Drive credentials/ACL ownership, staging backup/restore, physical HTTPS camera testing, hosting workers, and pending office policies are not inferred from local tests. The known cumulative 128 MB test-process limitation remains test-environment pressure and did not change production PHP memory requirements.

## 24. Browser UAT review-workspace contract (2026-11-08)

The authenticated browser-UAT environment uses the existing application and Flux/Livewire pages against the isolated `attendance_grc_browser_uat` schema. `BROWSER_UAT_SEED=true` is required, and the seeder refuses non-local/non-testing application environments. Its accounts and records are synthetic and repeatable; they are not a production fixture or a substitute for staging acceptance.

Updating and Renewal queues keep their existing routes, permission checks, review services, snapshots, and approval transitions. The review workspace is additive presentation state: submitted rule/evaluation snapshots remain immutable historical evidence, while current compliance is shown separately. Assistant users can review and reject/correct records but do not receive final Renewal approval; the existing role/permission boundary remains server-enforced.

Private Renewal document verification requires the configured `PrivateDocumentStorage` provider to confirm that the provider object exists before a document can be marked verified. Provider failures and missing objects fail closed. A reviewer may still reject an unavailable document with a required reason. The local testing adapter uses synthetic filesystem PDFs only; production/local Google Drive behavior still requires real credentials, ownership, ACL, token, quota, and failure-recovery checks.

The Renewal queue status filter is intentionally limited to statuses returned by its pending-review query. Approved/rejected history is not silently added to that queue; existing Renewal records remain the historical view. The student dashboard reads the latest approved current-term voucher through the existing Renewal request relationship and does not issue or alter vouchers.

Browser UAT evidence includes confirmation dialogs, validation errors, focus trapping, protected-document 200/404 behavior under the test adapter, queue return behavior, mobile-simulated modal bounds, and horizontal-overflow checks. Browser simulation does not certify physical cameras, real mobile browsers, live OAuth, or production deployment.

Final verification after the document-review hardening used the available PHP 8.5.11 CLI and passed **312 Pest tests / 2,011 assertions / 126.36 seconds** under the existing test-only `256M` limit. The isolated PHP 8.4.27 binary from the prior compatibility handoff was unavailable for this rerun; PHP 8.4 remains the supported staging target. Pint, `composer run visible` with the Vite production build, migration status, `composer validate --strict`, `composer audit --locked --no-dev`, and `npm audit --omit=dev` passed. `git diff --check` reports only the pre-existing CRLF normalization warning for `resources/views/livewire/system-settings.blade.php`.

## 25. Operations simplification and final verification update (2026-11-08)

### Navigation contract

NavigationService now exposes a flat, permission-filtered operational menu for non-Super Admin roles. Head/Assistant navigation is organized as Overview plus Scholarship Operations (Scholars, Gratis Duty, Attendance, Requirements, Applications, Vouchers) and Administration. Employee, Cell Leader, Pastor, and Student menus remain role-specific task lists. Super Admin retains the grouped/collapsible tree. A technical admin account receives only its permitted Overview/Configuration links. The route catalog and authorization checks remain unchanged.

### Readiness and bulk decisions

ScholarshipApplicationReadinessService evaluates Updating/Renewal records at read time against the record's bound published rule set, current verification-aware StudentComplianceService evidence, submitted snapshot integrity, and Renewal document statuses. It returns stable categories and human-readable blockers without persisting a new mutable compliance result. The existing defaults remain 60 Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA <= 2.50.

The review queues support current-page and all-filtered ready selection. ScholarshipReviewService processes each selected record through the existing locked, transactional single-record approval methods. Selection is re-scoped and re-authorized on the server; non-ready, out-of-scope, stale, invalid, or conflicting records are skipped with a per-record result and audit event. Renewal bulk approval is limited to the existing final-approval roles and retains one-voucher idempotence. No bulk document verification, delete, void, or reissue path was introduced.

### Browser-UAT safety

BrowserUatScholarshipSeeder is opt-in and local/testing-only. Its synthetic scenarios cover complete, incomplete Gratis, pending attendance, missing Devotion verification, pending documents, rejected documents, and eligible Renewal. Re-seeding deletes only vouchers linked to those synthetic Renewal requests while resetting them to pending, preventing a stale local voucher from appearing as issued for a pending request. Production records are not in scope.

### Final evidence

| Check | Result |
| --- | --- |
| Full Pest, isolated PHP 8.4.27, test-only 256M | **325 passed / 2,041 assertions / 118.28s** |
| Full Pest, isolated PHP 8.4.27, 128M | **325 passed / 2,041 assertions / 117.19s** |
| ScholarshipOperationsNavigationTest | **4 passed / 36 assertions** |
| Employee/RestrictedAdmin/ScholarshipSessionAttendance focused slice | **18 passed / 95 assertions** |
| BrowserUatScholarshipSeederTest | **2 passed / 23 assertions** |
| Pint | Passed |
| composer run visible / Vite 8.3.6 | Passed; optional Fontaine notice only |
| Composer validation/platform check/audit | Passed under PHP 8.4.27; **0 advisories** |
| npm production audit | **0 vulnerabilities** |
| Migration status | All migrations report Ran |
| Browser Control | Head UAT queue/dashboard/review/bulk/mobile checks; no console/page errors or horizontal overflow |

The prior 128 MB zipstream-php failure was not reproducible on the current PHP 8.4.27 dependency/runtime tree. It remains documented as historical test-process/environment pressure only; production PHP memory was not changed. Browser CSS viewport simulation does not validate physical camera hardware or real mobile permissions.

Release remains staging candidate only pending live Drive OAuth/ACL ownership and recovery, encrypted MySQL backup/restore rehearsal, HTTPS/physical-camera validation, hosting queue/cron checks, and office decisions on thresholds, review authority, document authenticity/retention, attendance/devotion exceptions, and voucher expiry/reissue.

## 26. Compliance aggregation and resumable bulk approval (2026-11-08)

The operations dashboard previously loaded all active scholars and invoked `evaluationSnapshot()` for each scholar on every refresh. That path has been changed to pass only active scholar IDs to `StudentComplianceService::incompleteUpdatingComplianceCount()`. The service keeps the existing Updating semantics but uses aggregate queries grouped by user for:

- verified `gratis_hours` totals;
- past-term `fellowship_attendances`, including attended/unverified counts;
- term-scoped `caregroup_attendances`, including attended/unverified counts; and
- the required Devotion notebook/verification months.

The rule set is still resolved by academic term and Updating purpose. A missing `approval_policy` remains policy-pending and therefore incomplete for every scholar, matching the existing dashboard category while avoiding unnecessary evidence reads. No summary table, cache invalidation contract, event listener, or persisted readiness state was introduced; this keeps the change additive and avoids allowing a stale summary to become an approval authority.

`StudentComplianceService::evaluationSnapshotWithChecklist()` returns the current snapshot and checklist from one evaluation for review-readiness consumers. `evaluationSnapshot()` retains its existing snapshot-only contract. `ScholarshipApplicationReadinessService` now consumes the combined result, while final approval continues to call the authoritative snapshot method inside the existing locked transactions.

`ScholarshipReviewService` preloads selected Updating/Renewal records once before iterating, eliminating the bulk finder N+1 query. `ReviewQueue` keeps selected IDs in Livewire state and processes at most 25 IDs per `bulkApprove()` request. It stores cumulative approved/skipped results and remaining IDs, exposes a Continue action, and revalidates current scope/readiness for each chunk. A browser disconnect may require the operator to restart/continue the selection, but repeated calls are safe because each item is locked and must still be pending; Renewal voucher issuance remains unique and idempotent.

### Performance evidence

The opt-in `tests/Feature/ScholarshipPerformanceBenchmarkTest.php` creates synthetic records only under the test `RefreshDatabase` and is registered only when `RUN_SCHOLARSHIP_BENCHMARKS=1`. The dashboard component stayed at 34 queries for 50, 100, 300, 500, and 1,000 synthetic scholars. The 1,000-scholar run measured 267.50 ms in SQLite. Mixed bulk Updating runs (25% complete, 75% incomplete) measured 763, 1,528, 4,578, 7,628, and 15,253 queries for 50, 100, 300, 500, and 1,000 applications, with 240.83 ms, 511.29 ms, 1,594.19 ms, 2,385.64 ms, and 5,079.00 ms respectively. These figures include fresh per-record approval validation and audits and are not a Hostinger/MySQL capacity guarantee.

No schema/index migration was added: existing `(user_id, academic_term_id)` and attendance uniqueness/indexes cover the aggregate predicates. Production approval remains correctness-first and must not use the dashboard aggregate as a final decision. Staging still needs MySQL measurements, concurrent-process lock testing, request-timeout validation, and a safe backup/restore rehearsal.

### Final verification update

- Full local Pest: **328 passed / 2,065 assertions / 115.58s**. Focused compliance, readiness, review, and bulk slice: **18 passed / 79 assertions**. Opt-in synthetic performance benchmark: **10 passed / 15 assertions**.
- Pint, Composer validation, `composer audit --locked --no-dev`, `npm audit --omit=dev`, migration status, and `composer run visible` passed. Vite production assets rebuilt; the only build note is the optional Fontaine package recommendation.
- Authenticated browser smoke with the synthetic Head account verified the Updating approval queue on desktop and a simulated 390px mobile viewport. Filters and queue rows rendered, the organized navigation remained available, and no overflow or browser/page errors were observed.
- `composer check-platform-reqs --no-dev` still reports the local PHP 8.5.11/missing `ext-iconv` mismatch against the supported PHP 8.4 lock. This is not an application regression; PHP 8.4.27 was the verified dependency/runtime target. No production memory change was made.

## 27. Single-primary-role authority correction (2026-11-08)

The implementation now aligns account management, navigation, service authorization, and imports around one primary role:

- `PrimaryRoleService` validates allowed primary roles, rejects ambiguous existing assignments, and is used by Administrator, User Access, managed-role, import, legacy-import, and bulk-role paths.
- Administrator creation/editing stores one selected role and an Admin-only scholarship position. Role forms no longer submit multi-role checkbox arrays as an assignment mechanism.
- Admin role permissions contain scholarship operations and exclude technical security-matrix permissions such as System Settings, Roles, Permissions, User Access, and administrator-account management. Super Admin retains the technical navigation tree.
- Legacy scholarship roles are readable for compatibility, but new seed/demo/UAT accounts use `admin` plus position. The migration converts only sole legacy-role accounts and leaves ambiguous records unchanged with a warning log.
- Updating/review/duty/session operations use scholarship-operator semantics. Final Renewal approval and voucher issuance require `isScholarshipHead()`; Super Admin is not promoted implicitly.

The focused role/navigation/onboarding regression slice passes **52 tests / 451 assertions**. Existing scholarship workflow tests remain compatible with the legacy role read path. The migration is additive/non-destructive and its rollback intentionally does not reverse account role decisions.

## 28. Final primary-role verification (2026-11-08)

The role architecture has been validated end-to-end without changing the existing scholarship calculation, attendance, document, or voucher data contracts. The complete local Pest suite passed **341 tests / 2,118 assertions / 109.98 seconds** on PHP 8.5.11 using the repository's test-only 256 MB limit. The focused role/navigation/security set passed **43 tests / 333 assertions**.

Pint, the visible cache-clear/Vite build, Composer validation and locked audit, npm production audit, migration status, and whitespace checks passed. No users with more than one role were found in the local database. The current shell is PHP 8.5.11, so `composer check-platform-reqs --no-dev` remains blocked by the locked PhpSpreadsheet `<8.5` constraint and missing CLI `ext-iconv`; PHP 8.4 is the supported staging runtime. The repository remained intentionally dirty and no production data or deployment target was touched. The remaining release gates are the supported PHP 8.4 staging runtime, live Google Drive credentials/ACL verification, encrypted backup/restore rehearsal, and production legacy-account reconciliation where ambiguous assignments exist.

## 29. Bounded filtered bulk approval (2026-11-08)

Filtered “Select all ready in filters” is now a cursor-based selection mode. The initial Livewire action performs a count-only query over the existing term, search, and status scope and stores no application IDs. Approval continuations query the next 25 pending records by the concrete model table's primary key, eager-load the same review context used by the queue, evaluate readiness only for that bounded chunk, and pass ready IDs to the existing bulk review service. The cursor advances after the chunk is read, and the next request resumes after it. Records that are no longer pending or no longer eligible are not approved; the final approval service still owns authorization, immutable rule/snapshot checks, row locking, audit rows, idempotence, and voucher uniqueness.

The mode accepts the existing `all` and `ready` readiness filters. Other readiness filters are rejected because “select all ready” cannot safely promise a ready set from a filter that explicitly asks for non-ready states. Manual page selection remains ID-based and unchanged. The queue copy states that filtered records are checked in batches of 25, and the approval dialog states that ineligible records remain pending and are reported.

No Teams or `department_head` behavior was removed. Teams remains a real current-team/membership/import and boundary feature. `department_head` remains a real department-scoping role for terminal access, attendance logs, QR identity, and portal behavior. No schema migration or dependency was added for this optimization.

Regression evidence: `ScholarshipBulkApprovalTest` **6 passed / 48 assertions**; role/navigation/onboarding/authorization slice **63 passed / 553 assertions**; full Pest **342 passed / 2,134 assertions / 122.15 seconds**. `vendor/bin/pint --dirty --format agent`, `composer run visible`/Vite, `composer validate --strict`, `composer audit --locked --no-dev`, `npm audit --omit=dev`, `php artisan migrate:status`, and `git diff --check` completed. The only diff-check output remains the pre-existing CRLF normalization warning for `resources/views/livewire/system-settings.blade.php`. The local Composer platform check still reports PHP 8.5.11 and missing `ext-iconv` against the locked dependency constraints; this is an environment issue, not an application test failure.

## 30. Authenticated role browser verification (2026-11-08)

Browser verification used the actual application pages and Flux/Livewire interactions against `attendance_grc_browser_uat`. The opt-in UAT seeder is restricted to testing/local environments and creates synthetic staff, scholars, applications, documents, attendance evidence, and voucher scenarios. It does not target production records.

### Role results

- Super Admin successfully reached the dashboard and administrator management. The administrator form is a single-select primary-role control. Admin selection exposes the scholarship position control; switching to Super Admin clears it reactively. The current Super Admin navigation remains the existing grouped tree, including scholarship branches and technical People/Configuration branches. No Head-only Renewal approval control was rendered, and the existing server-side approval boundary remains authoritative.
- A Head-position Admin reached the flat operational menu and all seven primary destinations: Dashboard, Scholars, Gratis Duty, Attendance, Requirements, Applications, and Vouchers. The Updating queue exposed readiness filters and bounded filtered selection. The Renewal review workspace exposed summary, evidence/documents, immutable submitted snapshot, and decision tabs. Final Renewal approval issued the unique voucher and updated the synthetic student's dashboard.
- An Assistant-position Admin reached the operational workspace but received 403 responses for technical settings, administrator management, and User Access. The Renewal review displayed evidence and protected documents but did not expose final approval. The pending document scenario remained unapproved when mandatory verified evidence was absent.
- Employee, Cell Leader, Pastor, and Student each received focused navigation and role-appropriate routes. Pastor schedule and scanner management was added to the existing Pastor permission/navigation matrix with an additive migration; no new business workflow was introduced. Student document access was owner-scoped: the synthetic owner received 200 PDF content while another student's document request returned 403.

### Verified invariants

The current default compliance targets remain 60 verified Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA <= 2.50. Review UI displayed configured term/rule information and separated immutable submitted snapshots from current evidence. New rule publication did not rewrite the submitted snapshot. The existing Gratis terminal and distinct Fellowship/Caregroup attendance contexts were not changed. Planned duty schedules did not credit completed Gratis hours.

`Select all ready in filters` performed count-only selection and displayed bounded 25-record processing. The approval service still owns authorization, immutable rule/snapshot validation, current-evidence revalidation, locks, audit rows, idempotent retries, and Head-only Renewal/voucher behavior.

### Browser and build evidence

Desktop and browser-simulated mobile checks covered dashboards, queue filters/search states, confirmation dialogs, position-field behavior, protected document success/failure, scanner pages, logout/login transitions, return-to-queue behavior, and horizontal-overflow checks. No normal console/page errors were recorded. The mobile result is not physical-device or camera certification; expected 403 browser resource errors corresponded to intentionally denied requests.

Final local validation: **346 Pest tests / 2,231 assertions / 128.72 seconds**; the focused role/navigation/security/UAT slice passed **54 tests / 552 assertions**; Pint passed; `composer run visible` rebuilt Vite assets; Composer validation/audit and npm production audit passed with zero advisories. The current PHP 8.5.11 shell cannot satisfy the locked PhpSpreadsheet `<8.5.0` platform constraint and lacks `ext-iconv`; the supported PHP 8.4 staging runtime is still required.

Live Google Drive credentials/ACLs, physical camera/HTTPS behavior, PHP 8.4/MySQL staging, encrypted backup/restore, hosting workers/cron, and production deployment were not verified and remain release gates.

## 31. Super Admin technical-only navigation and authorization freeze (2026-11-09)

### Navigation contract

`NavigationService::menuFor()` now selects a dedicated technical menu for `superadmin` accounts. The menu preserves grouped/collapsible rendering and contains only implemented technical destinations:

- Overview: Dashboard.
- System Configuration: Academic Year & Semester, System Settings, Teams, Attendance Logs.
- People & Access: Administrators, Employees, User Access, Roles, Permissions.

Scholarship operations continue through the existing flat Admin-position menu. Scholarship Head and Assistant remain `admin` accounts distinguished by `scholarship_position`; Employee, Cell Leader, Pastor, Student, and department-related interfaces retain their existing role-specific menus.

Global Search traverses the already filtered navigation leaves, so it cannot expose a destination that the current account cannot see. Technical Super Admin search returns Roles; Fellowship and other scholarship operational searches return no result.

### Server-side boundary

The effective permission helper denies Super Admin scholarship operational prefixes and `vouchers.manage`, including stale direct permission assignments. The `deny.superadmin.scholarship` middleware is applied to all 24 scholarship-operation routes plus protected scholarship document downloads. The shared Livewire permission concern no longer treats Super Admin as an unconditional scholarship permission bypass. Scholarship application/document/review/attendance/duty services use effective permissions, and duty management explicitly excludes technical Super Admin.

Technical user management remains available through the Students/Employees/etc. modules. No route was deleted, Teams or department behavior was removed, scholarship data was changed, or business rule was broadened. Renewal final approval and voucher issuance continue to require `User::isScholarshipHead()`.

### Verification and freeze boundary

- Browser walkthrough on isolated UAT: Super Admin technical navigation rendered with no scholarship branches; representative technical routes returned 200 and representative scholarship routes returned 403. Assistant technical routes returned 403 and its Renewal queue had no Approve action. Head operational navigation rendered and its Renewal queue exposed the Head approval action.
- Browser Global Search matched the same boundary: Super Admin Fellowship returned no matching modules, while Roles returned the permitted People & Access destination.
- Full Pest after updating stale Super Admin scholarship-access expectations: **351 passed / 2,244 assertions / 114.44 seconds**.
- `vendor/bin/pint --dirty --format agent`: passed. `composer run visible` cleared Laravel/view caches and completed the Vite production build; only the optional Fontaine optimization notice was emitted.

This is a feature-freeze point. Remaining release blockers are live staging checks: Google Drive OAuth/ACL ownership and recovery, physical mobile QR/camera behavior, Hostinger PHP 8.4 compatibility, hosting cron/queue operation, encrypted database backup/restore, and scholarship-office policy sign-off. No production deployment was performed.

## 32. Final authenticated browser acceptance (2026-11-09)

The final verification used the actual Laravel, Flux, and Livewire pages against the isolated `attendance_grc_browser_uat` database. `BrowserUatScholarshipSeeder` supplied synthetic role accounts and records for complete, incomplete, awaiting-verification, rejected-document, pending-document, and eligible-Renewal states. It is opt-in for local/testing environments and does not target production data.

### Navigation and authorization contract

`NavigationService` now gives `superadmin` a technical-only grouped menu: Overview, System Configuration, and People & Access. Scholarship operations remain in the existing operational Admin-position menu. The route/middleware/service boundary continues to deny Super Admin scholarship operations even if stale permission rows exist, while Head/Assistant accounts remain `admin` accounts distinguished by `scholarship_position`. Head-only Renewal approval and voucher issuance remain position-gated.

Browser results confirmed:

- Super Admin technical pages loaded, scholarship deep links returned 403, and Global Search did not expose Fellowship.
- Head and Assistant saw the direct seven-module operational list. Head could complete the eligible Renewal review and voucher issuance; Assistant could inspect evidence and protected documents but had no final approval action and received 403 on technical administration pages.
- Employee, Cell Leader, Pastor, and Student saw role-specific interfaces. Their focused dashboards, scanner/attendance or management pages, QR/progress pages, and representative unauthorized routes were exercised.

### Review and compliance behavior

The Head review workspace presented summary, current evidence/documents, immutable submitted snapshot, and decision tabs. Protected document routes did not expose Google Drive URLs. Updating filtered selection used count-only state and surfaced bounded 25-record processing. Browser evidence covered successful approval, stale current evidence revalidation, a skipped stale manual selection, confirmation dialogs, status changes, and return-to-queue behavior. The 25-record continuation and idempotent retry behavior remain regression-tested because the isolated browser fixture had fewer than 25 ready records.

The configured default rule values remain 60 verified Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA <= 2.50. Current evidence is evaluated separately from the stored submitted snapshot, and scheduled duty assignments do not create completed Gratis credit.

### Verification record

- Full Pest: **351 passed / 2,244 assertions / 117.22 seconds**.
- Focused role/navigation/UAT/bulk authorization slice: **67 passed / 641 assertions / 22.52 seconds**.
- Pint passed. `composer run visible` cleared Laravel/view caches and completed the Vite production build; only the optional Fontaine notice appeared.
- Composer validation passed; Composer audit reported zero advisories; npm production audit reported zero vulnerabilities.
- Isolated UAT migrations all reported `Ran`. `git diff --check` reported only the existing `system-settings.blade.php` CRLF normalization warning.
- Desktop and simulated 390px mobile browser checks found no uncontrolled horizontal overflow or normal console/page errors on successful pages. Intentional 403 responses generated expected browser resource warnings.

The local PHP 8.5.11 CLI is not the supported deployment runtime: the locked PhpSpreadsheet package requires PHP <8.5 and the CLI lacks `ext-iconv`. No production memory setting was increased.

### Required staging gates

Live Google Drive OAuth/ACL and recovery, physical HTTPS camera testing for all attendance contexts, Hostinger PHP 8.4/MySQL/cron/queue verification, encrypted MySQL backup/restore, and Scholarship Office policy approval remain mandatory staging gates. They were not simulated or claimed as complete.

## 33. Final staging preparation and validation (2026-11-09)

The feature-frozen Laravel/Livewire application was prepared for isolated Hostinger acceptance testing. The implementation boundary remains unchanged: no new scholarship module, interface redesign, policy default, approval authority, data migration, or production deployment was introduced in this pass.

### Deployment contract

The locked dependency set requires PHP `>=8.3 <8.5`; deployment must use PHP 8.4.x with the Composer-required extensions, especially `iconv` and PDO MySQL. The Laravel web root is `public/`; private document files, `.env`, logs, and temporary uploads must not be under the public document root. Staging overrides are documented in `.env.example`: HTTPS, `APP_DEBUG=false`, unique `APP_KEY`, secure HTTP-only cookies, database session/cache/queue, local private storage, and opt-in Drive credentials.

Livewire validates uploads up to 20 MB. Hostinger must prove compatible `upload_max_filesize`, `post_max_size`, memory, execution, and temporary-storage limits through its PHP configuration panel; local CLI limits are not a hosting guarantee. Hostinger's cron schedules use UTC, so queue and recovery commands must be tested in UTC with a non-overlap mechanism. The application currently has no registered scheduled task; this is reported rather than hidden.

### Queue and scheduler decision

`ProcessImportChunk` is a database-backed queued job with three attempts, bounded backoff, a 180-second timeout, and idempotent completed/failed short-circuiting. On a shared plan without persistent workers, the supported staging alternative is a verified cron-driven `queue:work database --stop-when-empty --tries=3 --timeout=180` drain plus the existing `import:recover-stale-chunks --minutes=10` command. A real Hostinger run must prove queue completion, retry/failed-job visibility, recovery after an interrupted worker, and no overlapping workers. No scheduler or worker assumption is made in application code.

### Backup and restoration procedure to execute in staging

Use a newly created isolated database, never the production database. Keep the MySQL client option file and encryption passphrase outside the repository:

```text
umask 077
mysqldump --defaults-extra-file=/secure/grc-mysql.cnf \
  --single-transaction --routines --triggers --set-gtid-purged=OFF --no-tablespaces \
  "$SOURCE_DATABASE" | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt \
  -out "grc-staging-YYYYMMDD.sql.enc"
sha256sum "grc-staging-YYYYMMDD.sql.enc"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 \
  -in "grc-staging-YYYYMMDD.sql.enc" | \
  mysql --defaults-extra-file=/secure/grc-restore.cnf "$ISOLATED_DATABASE"
```

After restoration, run `php artisan migrate:status`, compare users/roles, attendance histories, academic-term enrollment, rule-set/snapshot, renewal-document metadata, and voucher counts, then run the complete synthetic Updating → Renewal → voucher journey. Record the encrypted artifact checksum and restore result. This procedure was not executed locally because the required MySQL client binaries and a safe staging database were unavailable.

### Evidence and blockers

Fresh local evidence is **351 Pest tests / 2,245 assertions / 131.02 seconds**, the staging-sensitive slice is **56 tests / 334 assertions**, Pint passes, Composer validation/audit and npm production audit report zero advisories, the Vite build passes, and isolated UAT migrations are complete. The available browser session confirmed the Super Admin technical navigation and representative 200/403 route boundary.

The required PHP 8.4 runtime, Hostinger plan limits/document root/HTTPS/storage/cron/queue, live private Google Drive OAuth/ACL/quota/recovery, physical mobile QR scanning, encrypted MySQL backup/restore, and Scholarship Office policy decisions remain unverified. Production release criteria are therefore not satisfied.

## 34. Super Admin full authority correction (2026-11-09)

The final authority model treats `superadmin` as the full-system role. It is still one primary role, but its permission set is now the complete permission matrix rather than the technical subset. Existing accounts are upgraded by `2026_11_09_160001_grant_superadmin_full_permissions`; the migration is additive and idempotent, and its down method intentionally does not revoke permissions from an existing account. Fresh databases receive the same result from `RolesAndPermissionsSeeder`.

`NavigationService` gives Super Admin the same operational destinations as the scholarship office plus the technical destinations, grouped under Scholarship Operations and System Administration. The recursive sidebar partial is shared by desktop and mobile layouts and only resolves a route for leaf nodes, preventing nested branch rendering from calling `route()` with a null name. Existing route names, Livewire components, and server-side permission checks remain the source of truth.

The former `DenySuperAdminScholarshipOperations` middleware is retained as a compatibility alias but is pass-through. Its route uses were removed from protected documents and scholarship operation groups. Hard-coded service allowlists were updated only where they represented the old technical-only boundary: duty assignment management, scholarship attendance scanning, devotion verification staff handling, voucher issuance/redemption, Renewal queue actions, and document/review access. Cell Leader assignment scoping was kept after regression testing showed that a broad permission fallback would expose unrelated devotion records.

### Renewal authority and audit contract

Standard Renewal approval accepts a Scholar Head or Super Admin and still locks the pending row, verifies the immutable term/purpose/rule-set/submitted snapshot, recalculates current compliance, and issues the unique voucher in the existing transaction. Super Admin's documented exception path is `ScholarshipReviewService::approveRenewalWithOverride`: it requires `superadmin`, a trimmed reason of at most 2,000 characters, pending state, intact immutable snapshot metadata, and a fresh current evaluation. It never rewrites the submitted snapshot. It records `ScholarshipOverrideDecision` with previous/new state and the incomplete requirement keys, writes `renewal_approved_override` to the audit log, and uses the existing voucher service so retries cannot issue a second voucher.

Bulk approval remains standard-evidence approval only; the per-record override path is deliberately not bulk-enabled because each exception needs its own reason and audit record. Final server-side revalidation, resumable 25-record processing, idempotent retry behavior, and Assistant/Head position permissions remain unchanged.

### Verification record

- Full Pest: **355 passed / 2,284 assertions / 138.16s** after replacing inherited queue ordering with deterministic `id ASC` ordering in the filtered cursor path.
- Relevant role/navigation/review/override regressions passed, including Super Admin direct route and Livewire access, Head/Assistant restrictions, Cell Leader scoping, standard Super Admin Renewal approval, override snapshot preservation, audit creation, voucher uniqueness, and reason validation.
- Pint, Composer validation, Composer locked audit, npm production audit, visible cache clearing, and Vite production build passed. The build emitted only the optional Fontaine optimization notice.
- Authenticated browser UAT used the isolated `attendance_grc_browser_uat` schema. Super Admin grouped navigation, route access, review Decision tab, empty override validation, standard approval, and voucher issuance were observed with zero normal console/page errors. The mutating UAT records were reseeded after the check.

Live Google Drive credentials/ACLs, physical HTTPS camera behavior, Hostinger PHP 8.4 and scheduled jobs, encrypted MySQL backup/restore, and office policy decisions remain staging acceptance work. No production deployment or production-data migration was performed.
