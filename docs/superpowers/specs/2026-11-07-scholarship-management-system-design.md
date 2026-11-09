# Scholarship Management System Design

**Date:** 2026-11-07  
**Status:** Approved implementation direction; policy-dependent behavior remains safe and configurable  
**Scope:** Additive extension of the existing Laravel + Livewire + Flux scholarship attendance application

## Intent

Extend the existing semester-scoped scholarship attendance application into a paper-light Scholarship Management System without changing the working Gratis QR attendance behavior. Students should see one source of truth for progress and submissions; scholarship staff should review verified evidence, exceptions, and approvals from centralized queues.

The current default compliance policy remains authoritative for the initial published Renewal rules: 60 verified Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA less than or equal to 2.50. Devotion means covered months, not four arbitrary records. GWA keeps the existing numeric comparison and grading assumptions.

## Goals

- Preserve `AttendanceTerminalService`, its existing QR/user-code resolution, time-in/time-out transitions, and Gratis-hour calculations.
- Add semester-, purpose-, and version-scoped scholarship rules with immutable published versions.
- Capture rule and compliance snapshots on every submitted Updating and Renewal application.
- Reuse the existing student identity/QR across Gratis, Caregroup, and Fellowship sessions with authenticated, scoped scanners and duplicate prevention.
- Provide department-scoped employee duty scheduling where planned hours never create completed Gratis credit.
- Replace notebook-photo dependence with auditable Cell Leader Devotion verification while retaining compatibility with existing notebook records.
- Provide configurable Midterm/Finals Updating cycles and enrollment-linked Renewal cycles.
- Centralize Assistant/Scholar Head review with backend re-evaluation, safe pending-review states, and audit logging.
- Store Renewal Gradeslip and Old COR metadata privately through a Google Drive adapter; do not expose Drive links, folders, IDs, or tokens to students.
- Issue one unique voucher per finalized Renewal approval, with explicit lifecycle and audit history.

## Non-goals and safety boundaries

- No rewrite, rename, or deletion of the existing Gratis attendance tables or scanner service.
- No invented Updating thresholds, grade exceptions, late-submission policy, document authenticity policy, or voucher monetary/redemption policy. Missing policy configuration leaves an application pending or blocked from approval.
- No public Google Drive permissions, public fallback storage, or permanent Hostinger document storage.
- No automatic approval based only on a client-side badge or scheduled duty hours.
- No new dependency unless the existing installed packages cannot provide the required behavior.
- No destructive migration. Existing records receive compatibility defaults and remain queryable.

## Approaches considered

1. **Staged additive vertical slices — selected.** Keep existing tables and public service signatures, introduce narrow adapters and additive tables, and validate each dependency layer before the next. This is the only approach that satisfies the preservation requirement while policy and Drive credentials remain incomplete.
2. **Big-bang replacement.** Rejected because it would mix unresolved policy decisions with the attendance-critical path and make rollback difficult.
3. **Rules-only refactor.** Rejected as the final approach because it would not deliver the requested management system, although rules and regression coverage are the first slice.

## Repository facts and existing work to preserve

- Gratis scanning is implemented by `app/Services/AttendanceTerminalService.php` and `app/Livewire/AttendanceTerminal.php`, writing `attendance_logs` and resolving active academic terms.
- Existing compliance records are `gratis_hours`, `fellowship_schedules`/`fellowship_attendances`, `caregroup_attendances`, `devotion_notebooks`, and `grade_slip_submissions`.
- `AcademicTerm` is the existing semester boundary and `AuditLog`/`SecurityAuditService` are the existing audit path.
- The worktree already contains user changes, including a partial global `ScholarshipRuleSet`, renewal foreign-key snapshot, dashboard changes, document hardening, and tests. Those changes are integrated or preserved; they are not reset.
- Root `GOAL.md`, `SDD.md`, and `HANDOFFS.md` were deleted in the worktree while newer drafts exist under `scholarship_specs_v0.3/`. Root documents will be restored and reconciled with actual code and test evidence.
- The `packages/blaze` submodule has independent dirty changes and is outside this implementation write set.

## Architecture

### Rules and evaluation

`ScholarshipRuleSet` becomes an immutable published record scoped to `academic_term_id` and `purpose` (`updating_midterm`, `updating_finals`, or `renewal`). Each version stores the established numeric fields plus configuration state for policy-dependent progress rules, publisher, effective period, and audit metadata. A published row cannot be edited; administrators publish a new version instead.

`StudentComplianceService` keeps existing methods and optional rule arguments for compatibility, but resolves rules explicitly by term and purpose. A small evaluation result structure is serialized into the application snapshot: rule-set identity/version, threshold values, recorded values, verified values, status, and missing reasons. Historical applications read their snapshots for historical decisions; current dashboards may evaluate against the current published rules.

### Cycles and applications

Additive cycle records represent Midterm Updating, Finals Updating, and Renewal. Updating windows enforce a seven-calendar-day duration in Asia/Manila; Renewal accepts an administrator-configured enrollment window. Applications reference a cycle and rule set, store immutable rule/evaluation snapshots, and use explicit status transitions. A cycle with unresolved threshold policy is visible as pending configuration and cannot be auto-approved.

### Attendance and devotion

Existing QR identity resolution is reused. New session records and scanner assignments wrap the existing student identity; each session attendance has a database uniqueness key and a transaction/lock boundary. Existing Gratis scans remain on their original pipeline. Caregroup and Fellowship records stay semester-scoped and are counted only when verified according to the selected rules. Devotion verification records the scholar, covered month/period, Cell Leader, timestamp, correction reason, and source; a unique scholar/term/period key prevents duplicate credit.

### Documents and vouchers

Renewal document metadata is stored in MySQL, with provider/file identifiers encrypted and never rendered to students. A `PrivateDocumentStorage` contract has a local fake for tests and a Google Drive implementation for production configuration. Uploads remain pending until the Drive transfer and metadata transaction succeed; review is separate from upload. Protected Laravel endpoints enforce owner/reviewer scope and audit access.

Renewal finalization runs in one transaction with a row lock and database uniqueness on the application. It creates one voucher record only after the final approval transition. Voucher display is rendered from database data; redemption, voiding, expiration, and reissue are explicit audited transitions.

## Delivery order

1. Reconcile project documents and record current repository/worktree state.
2. Add regression tests for the five existing default compliance semantics, then make rule resolution term/purpose/version aware without changing those outcomes.
3. Add application cycles, immutable snapshots, and Updating/Renewal submission/review transitions.
4. Add grade metadata/review and private document storage boundary.
5. Add employee department schedules and monitoring.
6. Add Caregroup/Fellowship sessions, scanner assignments, mobile terminals, duplicate protection, and QR reuse.
7. Add Cell Leader Devotion verification and compatibility display.
8. Add centralized review queue, policy-pending states, and scoped authorization/audit coverage.
9. Add voucher lifecycle and dynamic printable view.
10. Run focused tests, Pint, visible asset rebuilds for UI slices, migration checks, and the full suite with the memory failure separately diagnosed.

Every slice must leave existing Gratis tests and focused scholarship tests passing before dependent work begins.

## Pending policy and integration decisions

- Exact Midterm/Finals progress thresholds and cutoff/late rules.
- Assistant versus Scholar Head approval authority and exceptions.
- Caregroup/Fellowship excused or makeup attendance rules and scanner scope details.
- Devotion verification unit beyond the confirmed month-based baseline.
- Official gradeslip source, grade-scale/INC/DRP/retake treatment, and authenticity procedure.
- Google Workspace/Drive ownership, OAuth consent, quota, retention, deletion, and backup policy.
- Voucher fields, value, expiry, redemption authority, and reissue policy.
- Hostinger cron/queue/storage limits.

Until confirmed, the implementation exposes configuration and leaves affected applications in pending review; it does not silently promote assumptions to eligibility.

## Verification baseline

- Focused current scholarship/attendance tests ran before implementation: 16 passed, 102 assertions.
- The full suite stopped with a PHP 128 MB memory exhaustion in `maennchen/zipstream-php`; this is tracked as an environment/test-path issue until reproduced with an isolated test and configuration evidence.

