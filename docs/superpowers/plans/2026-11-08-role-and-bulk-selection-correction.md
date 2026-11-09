# Role and Bulk Selection Correction Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Preserve the completed single-primary-role architecture and make “Select all ready in filters” bounded and resumable.

**Architecture:** Keep `admin` plus `scholarship_position` as the source of Scholarship Head/Assistant authority. Leave Teams and `department_head` intact after dependency inspection. Replace readiness-wide ID materialization with a Livewire cursor that fetches and evaluates at most 25 pending candidates per approval request; existing locked approval services remain authoritative.

**Tech Stack:** Laravel 13, Livewire 4, Spatie Permission, Pest 4, Flux/Blade, SQLite test database.

**Spec:** User request dated 2026-11-08 for role architecture and large filtered bulk selection.

## Global Constraints

- Every account assignment path must enforce exactly one primary system role.
- `admin` remains the Scholarship Head/Assistant primary role; position controls Head-only Renewal approval and voucher issuance.
- Do not delete Teams, team memberships, `department_head`, attendance, compliance, document, or voucher functionality.
- Final approval remains server-side, locked, auditable, idempotent, and processed in bounded 25-record chunks.
- Do not deploy or modify production data.

## Review Focus

- Large filtered result sets: selection must not load all readiness records in one request; cover with a 26-record cursor test.
- Incomplete/pending candidates: they must be skipped from “ready” selection without being approved; cover with mixed readiness data.
- Filter changes and authorization: selection state must clear on filter changes and Head-only Renewal bulk approval must remain enforced; retain existing tests.
- Retry/idempotence: continuing a cursor after approved records must not duplicate approvals or vouchers; retain existing bulk lifecycle tests.
- Legacy role infrastructure: Teams and `department_head` must remain reachable where their existing permissions and scoped attendance flows require them; cover with existing access tests.

### Task 1: Bounded filtered selection

**Files:**
- Modify: `app/Livewire/ReviewQueues/ReviewQueue.php`
- Modify: `resources/views/livewire/review-queues/updating-approval-queue.blade.php`
- Modify: `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`
- Test: `tests/Feature/ScholarshipBulkApprovalTest.php`

**Interfaces:**
- `selectAllFiltered()` stores the current filtered scope and a cursor without evaluating every application.
- `bulkApprove()` evaluates at most 25 candidates for filtered selection, then continues from the last ID.
- Existing manually selected IDs keep their current behavior.

- [x] Add a filtered-selection mode, cursor, and bounded candidate count to Livewire state.
- [x] Replace `selectAllFiltered()` readiness-wide loading with a database count and cursor initialization.
- [x] Process filtered candidates in bounded batches, evaluate readiness only for that batch, pass ready IDs to the existing review service, and preserve per-record skip/audit behavior for final revalidation conflicts.
- [x] Update both queue views to explain bounded selection and allow confirmation when filtered selection has no materialized IDs.
- [x] Add a regression test proving 26 filtered records are processed across two requests without storing 26 selected IDs, while retaining approval and retry assertions.
- [x] Run the focused bulk and role-access tests.

### Task 2: Documentation and verification

**Files:**
- Modify: `GOAL.md`
- Modify: `SDD.md`
- Modify: `HANDOFFS.md`

- [x] Record Teams/`department_head` dependency findings and the bounded selection behavior.
- [x] Run Pest, Pint, Composer validation/audit, Vite build, migration status, and diff checks.
- [x] Record actual results and environment limitations without claiming production readiness.
