# Scholarship Management System Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Extend the existing Laravel scholarship attendance app into a semester-aware, reviewable Updating/Renewal system without changing the working Gratis scanner.

**Architecture:** Keep `AttendanceTerminalService` and existing attendance tables as compatibility boundaries. Add narrow term/purpose/version rule resolution, cycle/application snapshots, private-document and voucher services, and session/schedule records beside the existing models. Existing screens call the new services only where their behavior is being upgraded.

**Tech Stack:** Laravel 13, PHP 8.4, Eloquent/MySQL/SQLite tests, Livewire 4, Flux 2, Alpine, Tailwind 4, Pest 4, Spatie Permission.

**Spec:** `docs/superpowers/specs/2026-11-07-scholarship-management-system-design.md`

## Global Constraints

- Preserve `app/Services/AttendanceTerminalService.php`, its lookup, time-in/time-out transitions, duplicate guard, authorization, and Gratis-hour calculations.
- Preserve the exact default compliance semantics: 60 verified Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified devotion months, and GWA `<= 2.50`.
- No destructive migration, dependency change, public Drive URL, public file fallback, or automatic approval for an unresolved policy.
- Existing dirty worktree changes and the dirty `packages/blaze` submodule are user-owned; do not reset, checkout, clean, or commit unrelated changes.
- Published rule rows and submitted application snapshots are immutable; changing policy means publishing a new row.
- Updating windows are exactly seven inclusive Asia/Manila calendar dates; Renewal windows are arbitrary dates linked to an academic term/enrollment cycle.
- Use existing Livewire/Flux patterns. UI/modal changes require `x-show`+`x-cloak`, entangled booleans, Alpine plus Livewire open/close actions, and `composer run visible`.
- After PHP edits run `vendor/bin/pint --dirty --format agent`; every slice runs its focused Pest tests.
- No live Google Drive credentials are available in this workspace; the adapter must be fakeable and live transfer verification remains documented.

## Review Focus

- Legacy Gratis behavior must not change: pin service outputs and scan parity in Task 1.
- A rule from another term/purpose must never be selected: pin scoped lookup and submitted snapshots in Task 1/2.
- Unverified attendance and devotion/document evidence must not become completed requirements: pin evaluation and pending states in Task 2/6.
- Cross-student private document access must fail closed, including unknown provider IDs: pin policy/controller behavior in Task 3.
- Concurrent approval/redeem must produce one voucher and one terminal state: pin row locks/unique constraints in Task 8.

## File Map

- `app/Enums/ScholarshipApplicationPurpose.php`: canonical Updating Midterm, Updating Finals, and Renewal values.
- `app/Models/ScholarshipRuleSet.php`, `app/Services/StudentComplianceService.php`: scoped rules and compatibility evaluation.
- `app/Models/ScholarshipCycle.php`, `app/Models/UpdatingApplication.php`, `app/Models/RenewalRequest.php`, `app/Services/ScholarshipApplicationService.php`: cycle gating, immutable snapshots, and submission.
- `app/Contracts/PrivateDocumentStorage.php`, `app/Services/GoogleDrivePrivateDocumentStorage.php`, `app/Services/FilesystemPrivateDocumentStorage.php`, `app/Models/RenewalDocument.php`: private evidence boundary.
- `app/Models/DepartmentEmployeeAssignment.php`, `app/Models/EmployeeDutySchedule.php`, `app/Services/DutyScheduleService.php`: department-scoped scheduling with no automatic Gratis credit.
- `app/Models/ScholarshipAttendanceSession.php`, `app/Models/ScholarshipSessionAttendance.php`, `app/Services/ScholarshipAttendanceService.php`: contextual Caregroup/Fellowship QR scanning.
- `app/Models/DevotionVerification.php`, `app/Services/DevotionVerificationService.php`: month-based Cell Leader verification.
- `app/Models/ScholarshipVoucher.php`, `app/Services/ScholarshipVoucherService.php`: issue/redeem/void lifecycle.
- Existing Livewire review/student/admin components are modified only to delegate to these services; existing Gratis components remain untouched.

### Task 1: Regression baseline and semester/purpose rule resolution

**Files:**
- Create: `tests/Feature/StudentComplianceRegressionTest.php`
- Create: `app/Enums/ScholarshipApplicationPurpose.php`
- Create: `database/migrations/2026_11_07_*.php` for rule scope/publish metadata
- Modify: `app/Models/ScholarshipRuleSet.php`, `database/factories/ScholarshipRuleSetFactory.php`, `app/Services/StudentComplianceService.php`
- Test: `tests/Feature/ScholarshipRulesTest.php`

**Interfaces:**
- `ScholarshipRuleSet::forTermAndPurpose(int $termId, string $purpose): ?self`
- `ScholarshipRuleSet::resolveFor(int $termId, string $purpose): self`
- `ScholarshipRuleSet::createPublished(int $termId, string $purpose, array $values, ?int $createdBy = null): self`
- `ScholarshipRuleSet::snapshot(): array`
- Existing `current()`, `createVersion()`, and compliance method signatures remain callable for dirty-worktree callers.

- [ ] Write tests for the five legacy defaults and exact outcomes using verified/unverified records, plus scoped lookup where a Renewal rule cannot satisfy an Updating lookup.
- [ ] Run the focused tests and record the red failures for new scoped APIs; if legacy regression assertions already pass, record that they pin existing behavior.
- [ ] Add nullable compatibility scope columns, publish metadata, configuration JSON, and indexes. Backfill existing rows from `effective_from`; do not delete or rewrite existing rule IDs.
- [ ] Implement canonical purpose values, scoped published lookup, immutable guard, and compatibility fallback only for legacy rows.
- [ ] Pass an explicit rule set through the compliance evaluator and preserve the exact default thresholds and month/GWA semantics.
- [ ] Run Pint and the focused rules/compliance tests; verify existing scholarship tests remain green.

### Task 2: Updating/Renewal cycles, snapshots, and centralized submission

**Files:**
- Create: migrations for `scholarship_cycles` and `updating_applications`
- Create: `app/Models/ScholarshipCycle.php`, `app/Models/UpdatingApplication.php`, `app/Services/ScholarshipApplicationService.php`
- Modify: `app/Models/RenewalRequest.php`, its migration/factory, `app/Services/StudentComplianceService.php`
- Test: `tests/Feature/ScholarshipApplicationWorkflowTest.php`

**Interfaces:**
- `ScholarshipCycle::isOpen(CarbonInterface $at): bool`
- `ScholarshipApplicationService::createCycle(array $attributes, User $actor): ScholarshipCycle`
- `ScholarshipApplicationService::submitUpdating(User $student, ScholarshipCycle $cycle): UpdatingApplication`
- `ScholarshipApplicationService::submitRenewal(User $student, ScholarshipCycle $cycle, ?string $selectedDate = null): RenewalRequest`
- `StudentComplianceService::evaluationSnapshot(User $user, int $termId, string $purpose, ?ScholarshipRuleSet $rules = null): array`

- [ ] Test exact seven-inclusive-day Updating validation, arbitrary Renewal dates, purpose/term matching, duplicate submissions, and stored rule/evaluation snapshots.
- [ ] Run the new workflow test red.
- [ ] Add cycles and applications without removing `renewal_windows` or existing Renewal columns; make old rows readable and map their rule ID into snapshots.
- [ ] Implement server-side open-window checks, duplicate locks, immutable JSON snapshots, and policy-pending statuses. Do not approve on client badges.
- [ ] Run focused application tests, Pint, and existing Renewal tests.

### Task 3: Private Renewal documents and grades/COR review boundary

**Files:**
- Create: `app/Contracts/PrivateDocumentStorage.php`, `app/Support/StoredPrivateDocument.php`, local/Google Drive adapters, `app/Models/RenewalDocument.php`, migration, policy/service tests
- Modify: `app/Http/Controllers/ScholarshipDocumentController.php`, `app/Providers/AppServiceProvider.php`, `config/services.php`, Renewal/student document components
- Test: `tests/Feature/PrivateRenewalDocumentsTest.php`

**Interfaces:**
- `PrivateDocumentStorage::put(UploadedFile $file, string $objectName): StoredPrivateDocument`
- `PrivateDocumentStorage::download(string $providerKey): Response`
- `PrivateDocumentStorage::delete(string $providerKey): void`
- `ScholarshipApplicationService::attachRenewalDocument(RenewalRequest $request, string $type, UploadedFile $file, User $actor): RenewalDocument`

- [ ] Test owner/reviewer access, cross-student IDOR, MIME/size validation, replacement, audit events, and unavailable Drive behavior.
- [ ] Run red tests.
- [ ] Add encrypted provider metadata and a filesystem fake for tests. The Google adapter uses restricted Drive API calls/configured folder ID and never returns a Drive URL as authorization.
- [ ] Route protected Laravel download/review calls through the adapter; retain legacy grade/devotion document handling without public fallback.
- [ ] Run focused document/security tests, Pint, and `composer run visible` for any changed UI.

### Task 4: Department employee assignments and duty scheduling

**Files:**
- Create: migrations/models/factories for `department_employee_assignments` and `employee_duty_schedules`
- Create: `app/Services/DutyScheduleService.php`, focused Livewire component/view if needed
- Modify: existing employee/department navigation only where the new screen is exposed
- Test: `tests/Feature/EmployeeDutySchedulingTest.php`

**Interfaces:**
- `DutyScheduleService::assignEmployee(User $employee, Department $department, User $actor): DepartmentEmployeeAssignment`
- `DutyScheduleService::create(User $employee, User $student, array $schedule, User $actor): EmployeeDutySchedule`
- `DutyScheduleService::cancel(EmployeeDutySchedule $schedule, User $actor): void`

- [ ] Test department scope, overlap/invalid time validation, student/employee roles, authorization, and assertion that schedules never create `GratisHour` rows.
- [ ] Run red tests, implement additive records and service, then run focused tests and Pint.
- [ ] Run visible workflow if a Livewire screen is added.

### Task 5: Contextual Caregroup/Fellowship QR attendance

**Files:**
- Create: migrations/models/factories for sessions, session scanner assignments, and session attendance
- Create: `app/Services/ScholarshipAttendanceService.php`, focused scanner Livewire component/view
- Modify: permission seeder and navigation/routes
- Test: `tests/Feature/ScholarshipSessionAttendanceTest.php`

**Interfaces:**
- `ScholarshipAttendanceService::record(string $qrPayload, ScholarshipAttendanceSession $session, User $scanner): ScholarshipSessionAttendance`
- `ScholarshipAttendanceService::assignScanner(...): ScholarshipSessionScanner`

- [ ] Test existing UserQrCodeService JSON and raw-code payloads, assignment/session scope, duplicate scans, inactive students, and unmodified Gratis parity.
- [ ] Run red tests.
- [ ] Implement QR resolution through `AttendanceTerminalService::lookupUser`; never call `recordByEntry` for Caregroup/Fellowship and never write Gratis hours.
- [ ] Add mobile terminal states and scoped routes; run focused tests, Pint, and visible build.

### Task 6: Cell Leader month-based Devotion verification

**Files:**
- Create: migration/model/factory `devotion_verifications`, `app/Services/DevotionVerificationService.php`
- Modify: `StudentComplianceService.php`, devotion review queue/dashboard where needed
- Test: `tests/Feature/DevotionVerificationTest.php`

**Interfaces:**
- `DevotionVerificationService::verify(User $student, AcademicTerm $term, int $month, User $cellLeader, ?string $note = null): DevotionVerification`
- `DevotionVerificationService::revoke(...): void`

- [ ] Test one verified record per student/term/month, Cell Leader scope, no photo requirement, and compliance month semantics.
- [ ] Run red tests, implement service/unique constraint, then run focused tests and Pint.
- [ ] Ensure legacy notebook approvals remain readable and do not count arbitrary records as completed months.

### Task 7: Centralized Assistant/Head review and pending policy states

**Files:**
- Create: `app/Services/ScholarshipReviewService.php`, policies/tests
- Modify: `ReviewQueueService.php`, Renewal/queue Livewire components, permission seeder, routes/navigation
- Test: `tests/Feature/ScholarshipReviewWorkflowTest.php`

**Interfaces:**
- `ScholarshipReviewService::approveUpdating(UpdatingApplication $application, User $actor): UpdatingApplication`
- `ScholarshipReviewService::approveRenewal(RenewalRequest $request, User $actor): RenewalRequest`
- `ScholarshipReviewService::reject(Model $application, User $actor, string $reason): Model`

- [ ] Test Assistant/Head permission boundaries, stale submissions, re-evaluation from stored rule version, and unresolved policy staying pending.
- [ ] Run red tests.
- [ ] Implement one service path used by review components, audit every decision, and keep role/permission checks explicit. Existing routes remain available.
- [ ] Run focused review/security tests, Pint, and visible build for changed views.

### Task 8: Unique voucher lifecycle

**Files:**
- Create: migration/model/factory `scholarship_vouchers`, `app/Services/ScholarshipVoucherService.php`, controller/routes if redemption is exposed
- Modify: Renewal approval queue/request components and `RenewalRequest`
- Test: `tests/Feature/ScholarshipVoucherLifecycleTest.php`

**Interfaces:**
- `ScholarshipVoucherService::issueFor(RenewalRequest $request, User $actor): ScholarshipVoucher`
- `ScholarshipVoucherService::redeem(string $code, User $actor): ScholarshipVoucher`
- `ScholarshipVoucherService::void(ScholarshipVoucher $voucher, User $actor, string $reason): ScholarshipVoucher`

- [ ] Test issuance only after final approval, one voucher under repeated/concurrent calls, redemption/void terminal states, and audit records.
- [ ] Run red tests.
- [ ] Implement unique database code, row locks, explicit lifecycle, nullable expiry until policy is confirmed, and automatic issuance from final Renewal approval.
- [ ] Run focused voucher/review tests, Pint, and visible build.

### Task 9: Regression hardening, memory diagnosis, and documentation

**Files:**
- Modify: `GOAL.md`, `SDD.md`, `HANDOFFS.md`, `phpunit.xml` only if evidence requires test-only configuration
- Add/update: focused tests only when diagnosis proves a missing regression

- [ ] Isolate the full-suite `zipstream-php` failure by test group and stack/config inspection; do not raise production memory limits.
- [ ] Run migration status, focused suites for every slice, Pint, visible build, and the full suite with the exact outcome recorded.
- [ ] Update all three root documents with actual files, tests, policy-pending items, live Drive verification gap, and memory finding.
- [ ] Perform a fresh whole-branch review against the design/spec and fix only Critical/Important findings with their own red/green tests.

No commit or cleanup step is included: this repository is intentionally dirty with user-owned changes and the user requested preservation rather than branch integration.
