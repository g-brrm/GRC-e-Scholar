# SDD.md — Scholarship Management System Specification & Design

**Document type:** Spec-Driven Development source of truth / proposed technical design  
**Status:** DRAFT — stakeholder and repository discovery pending  
**Version:** 0.1 — 2026-11-07  
**Companion files:** `GOAL.md`, `HANDOFFS.md`

> **Specification rule:** `KNOWN` means described by the project owner; `PROPOSED` means architecture/workflow to confirm; `TBD` means Scholar Assistant/Head or repository evidence is needed. Do not convert a PROPOSED rule into a hardcoded business rule without sign-off.

## 1. Current system: what is known

**KNOWN**
- Laravel application using Flux UI, with a working QR-based gratis duty attendance flow.
- Student accounts and QR identities already exist; students can see duty-hours progress.
- Expected gratis requirement: 60 hours per semester.
- Current roles conceptually include Super Admin, Admin (Scholar Head/Assistant), Employee scanner, and Student.
- Target expansion includes Cell Leader (caregroup), Pastor (delegates fellowship scanning), updating twice per semester (Midterm and Finals), semester renewal, devotion verification, grades and vouchers.
- Mobile phones act as the three scanner terminals. Hosting is intended to be an inexpensive Hostinger plan; avoid persistent uploaded documents.
- No student portal to retrieve grades automatically.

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
             +--> Semester Grade Submissions + Official-Source Verification
                             |
Academic Periods + Requirement Rules -> EligibilityEvaluator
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
| Scan caregroup | No by default | No by default | No by default | No | Assigned group | No by default | No | No |
| Assign fellowship scanner | No by default | As delegated | No by default | No | No by default | Pastor's group | No | No |
| Scan fellowship | If assigned | If assigned | If assigned | If assigned | If assigned | If assigned | Assigned session | No |
| Verify devotion | No by default | Exception with reason | Exception with reason | No | Assigned scholars | No by default | No | No |
| View subject grades | Exceptional permission only | Authorized scholars | Authorized scholars | No | No | No | No | Own only |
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
- System administrator privilege must still be explicit and logged; do not rely on unrestricted `before()` bypass for sensitive grade data unless approved.

## 4. Database design (logical contracts; migration names may differ)

Keep existing tables; new foreign keys should use the actual key types in the repository. Suggested table names are **not** a mandate to recreate existing student/users/attendance tables.

### 4.1 Core calendar and application data

| Table | Key columns / constraints | Notes |
| --- | --- | --- |
| `academic_periods` | `id`, `school_year`, `term`, `starts_on`, `ends_on`, `status`; unique(`school_year`,`term`) | One active semester per program, if current model supports programs |
| `application_cycles` | `id`, `academic_period_id`, `kind` (`midterm_updating`, `finals_updating`, `renewal`), `opens_at`, `closes_at`, `status`, `rule_set_version` | No overlapping duplicate cycle of same kind unless policy permits |
| `requirement_rules` | `id`, `application_cycle_id`, `requirement_key`, `comparison`, `threshold`, `configuration_json`, `rule_version`, `enabled` | Data-driven; e.g., `gratis_hours >= 60` for renewal, **only if confirmed** |
| `scholarship_applications` | `id`, `student_id`, `application_cycle_id`, `status`, `submitted_at`, `revision`, `eligibility_snapshot_json`, `evaluated_at`, `decision_reason`, `last_decision_by`; unique active application per student/cycle | Record snapshot and immutable decision basis on submission/final action |
| `application_reviews` | `id`, `application_id`, `stage`, `decision`, `reviewer_id`, `reason`, `created_at` | Append-only review history; no silent overwrites |
| `application_exceptions` | `id`, `application_id`, `rule_key`, `reason`, `requested_by`, `decided_by`, `decision`, `decided_at`, `expires_at` | Overrides require documented authority and purpose |

### 4.2 Three terminal contexts

**Organization / scope mapping (reuse existing groups if present):** if absent, add `caregroups` (`id`, `name`, `cell_leader_id`, `status`), `caregroup_memberships` (`student_id`, `caregroup_id`, `starts_at`, `ends_at`), and `pastor_leader_assignments` (`pastor_id`, `leader_user_id`, `starts_at`, `ends_at`). A student changing caregroups should preserve historical membership, so past attendance keeps its original session/group. When a Pastor delegates fellowship scanning, verify the leader is under that Pastor **at the time of assignment**, and re-check active authorization at scan time. The Head's cross-group override, if any, is a separate audited permission. Do not create duplicate organization tables if the repository already models these relationships.

| Table | Key columns / constraints | Notes |
| --- | --- | --- |
| **Existing gratis attendance tables** | **No destructive changes** | Access via `GratisProgressAdapter`; verified total must remain authoritative |
| `attendance_sessions` | `id`, `kind` (`caregroup`,`fellowship`), `academic_period_id`, `group_id` or scope, `starts_at`, `ends_at`, `status`, `created_by` | Sessions can be opened/closed; future scheduling supported |
| `scanner_assignments` | `id`, `user_id`, `context`, `attendance_session_id` or `department_id`, `assigned_by`, `starts_at`, `expires_at`, `revoked_at` | Pastor may assign only under authorized hierarchy; time-box grants |
| `session_attendances` | `id`, `session_id`, `student_id`, `scanned_by`, `scanned_at`, `status`, `correction_reason`; unique(`session_id`,`student_id`) | Atomic deduplication; correction is audited |

**QR contract:** resolve the **existing QR payload** through the current verified identity resolver. It is only an identifier/credential to look up a scholar; server authorization and session rules determine whether attendance can be recorded. Do not expose sensitive data in new QR payloads. A copied/static student QR is not cryptographic proof of physical presence; use on-site process controls and short scan windows if needed.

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
- `devotion_entries`: verified, nonduplicated entries only.
- `grades`: **verified grade submission revision** + approved grade rule set; unverified always blocks a verified-grades requirement.
- `manual_exception`: authorized, reasoned waiver/exception only when policy allows.

**Cycle semantics**
- **Updating** (Midterm/Finals): check configured progress requirements and any required verification. An arbitrary `> 0` progress threshold is **not assumed**.
- **Renewal**: check configured full completion and verified grades, then workflow approvals.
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
1. Head creates a cycle with explicit timeframe, rule set, and applicable semester.
2. Student dashboard shows requirement progress; student applies inside the configured window.
3. Backend evaluates and snapshots evidence; missing requirements go `NEEDS_ACTION` (or `UNDER_REVIEW` if policy says exception review).
4. Assistant triages queue and approves routine eligible submissions **if** delegated. Head reviews exceptions or performs final approval **if** required by office policy.
5. Student sees decision and reasons; no renewal voucher is issued by default.

### Renewal
1. Student starts application for the correct semester and grade-set revision.
2. Server verifies all required completion criteria, including 60-hour gratis (subject to policy) and official-source verified grades.
3. Assistant verifies application evidence without re-encoding every record; records `ASSISTANT_VERIFIED` or requests action.
4. Head final-approves or rejects based on current authorized policy (proposed; confirm with office).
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
| `submitApplication(cycle)` | Authorized student + within window | Snapshot + status + missing items |
| `reviewApplication(application, decision, reason)` | Authorized reviewer + permitted transition | App review event, updated status |
| `finalizeRenewal(application)` | Head (if policy confirmed) + eligibility | Atomic approval + voucher issuance |
| `redeemVoucher(code)` | Authorized redemption user + nonredeemed code | Idempotent redemption event |

Apply Form Requests / Livewire validation, rate limiting, CSRF and authentication as appropriate to the existing app. Never expose a global student-ID route without owner/scope authorization. API paths and class namespaces are left open until repo discovery.

## 9. Auditing, privacy, and integrity

**Mandatory audit actions**: submitted/resubmitted grades, grade verified/revoked/corrected, rule published/changed, session assignment/revocation, attendance correction, devotion verification/correction, application submitted/reviewed/overridden/approved/rejected, voucher issued/redeemed/voided/reissued.

Audit record minimum: actor ID, action, subject IDs, timestamp, prior/new status or related revision, reason when needed, correlation/request ID. Avoid dumping full grade arrays, official document contents, QR payloads or private tokens into generic logs. Reserve grade detail for authorized grade tables and restricted history view. Define retention and access policy with scholarship office before production.

Use model policies **and** query scoping, protected exports, prepared/Eloquent queries, DB constraints, transactions, nonpublic storage if exceptions exist, and no arbitrary client-specified scanner role. Include a rollback plan, migration backups, and recovery test.

## 10. Hostinger / storage-conscious implementation

- **No routine file uploads.** Attendance, grades, devotion, decisions, vouchers and signatures-by-verifier are structured records.
- Grades are verified against an accepted real-world official source without requiring a file saved to the server. If an official-source workflow is impossible, leave record unverified and surface a blocker.
- Vouchers/reports render from data on demand. CSV exports can be streamed without permanently keeping files.
- If exceptions genuinely need uploads: disabled by default; explicitly allowlist type and MIME/content, validate actual file, enforce small size limits and per-user quotas, private path/authorized retrieval, retention and deletion policy. Never rely on filename or public URL alone.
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
| T-09 | Ineligible or unverified renewal cannot reach final approval unless an expressly permitted, audited exception exists | Blocker |
| T-10 | Concurrent renewal approvals generate at most one active voucher | Blocker |
| T-11 | Concurrent voucher redemption is idempotent; voided/expired voucher rejected | Blocker |
| T-12 | Audit shows actors/reasons for verification, changes, overrides and final decisions | Blocker |
| T-13 | Routine flow needs zero image/PDF uploads and works on mobile screen | Blocker |
| T-14 | Paged Assistant queue filters correctly for a representative-sized dataset | Required |
| T-15 | Staging deployment, backup, restore and rollback rehearsal successful | Blocker |

Use Laravel feature tests, policy tests, service/unit tests and database integration tests; test actual installed version and existing suite. Include negative tests, race-condition tests, and regression tests for the current gratis module.

## 12. Implementation phases / no big-bang rewrite

**Phase 0 — Discovery + baseline (must complete first)**  
Capture schema, permissions, scanner flow, host capabilities, tests and actual policy answers. No schema redesign until compatibility is proven.

**Phase 1 — Academic periods + requirement engine + adapter**  
Add versioned rule definitions, progress DTOs, `GratisProgressAdapter`, scoped student progress display. Do not alter existing scanner.

**Phase 2 — Grade submission and verification**  
Add subject-level semester grade revisions, official-source verification, Assistant queue, Head visibility, grade-driven eligibility invalidation, audit/tests. No routine uploads.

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

1. Exact updating progress criteria per Midterm and Finals; deadlines and exceptions.
2. Caregroup/fellowship session counts and no-show/excused/makeup treatment.
3. Devotion verification unit (per day, per week, batch count) and authority/substitute.
4. Acceptable official grade document and who may verify it; registrar access if any.
5. Grades scale, weighted average method, handling of INC/DRP/fails/retakes and minimum requirements.
6. Assistant vs Head permission to approve updating, renewal and overrides.
7. Student eligibility status and semester rollover/carryover rules.
8. Voucher fields, issuance trigger, expiration, amount (if applicable), redemption authority and reissue policy.
9. Data retention/privacy and institutional approval of upload-free source verification.
10. Hosting plan specifics and repository-defined stack limitations.
