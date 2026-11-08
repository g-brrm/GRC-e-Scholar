# SDD.md — Scholarship Management System Specification & Design

**Document type:** Spec-Driven Development source of truth / proposed technical design  
**Status:** DRAFT — stakeholder and repository discovery pending  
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

**Scope enforcement:** If a user has multiple roles, authorize each action against the **specific department, caregroup, pastor hierarchy, fellowship session, scholarship program, or student ownership**; a general role does not bypass data scope.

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
