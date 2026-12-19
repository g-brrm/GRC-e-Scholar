# Implementation Plan: Reference-Style GRC-e-Scholar Bulk Actions

**Branch**: `002-review-queue-bulk-actions` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/002-review-queue-bulk-actions/spec.md`

## Summary

Adapt the reference project’s clearest bulk-review interaction to every Scholar
module that already has a row-level bulk action: keep selection visible, show
one compact Bulk action dropdown only after two or more records are selected,
make filtered review selection easy to understand, show explicit progress and
partial results, and ensure the active readiness filter scopes review batches.

The implementation will reuse the existing class-based `ReviewQueue` state,
`ScholarshipReviewService`, audit behavior, permissions, and 25-record bounded
processing already present in Scholar. The reference project’s durable
`BulkActionRun`/job/history architecture is not copied because this project’s
documented operating constraint is no new migration or queue-worker
requirement.

## Technical Context

**Language/Version**: PHP 8.3+, Laravel 13

**Primary Dependencies**: Livewire 4.1, Flux UI 2.13, Spatie Laravel Permission 7.4, Vite/Tailwind 4

**Storage**: Existing relational database and existing scholarship tables; no schema change

**Testing**: Pest 4 feature tests, Livewire component tests, Laravel view compilation, Pint

**Target Platform**: Existing Laravel web application for desktop and responsive browser layouts

**Project Type**: Server-rendered Laravel/Livewire web application

**Performance Goals**: Keep each Livewire request bounded to the existing 25-record batch; do not add an unbounded browser selection or job dependency

**Constraints**: Preserve existing permissions, audits, readiness rules, notifications, voucher issuance, routes, database structure, and synchronous processing decision

**Scale/Scope**: Existing bulk-action surfaces across review, administration,
scholarship, voucher, user, term, team, and attendance modules; modules with
assignment-only selection retain their current behavior

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **Correctness and evidence**: Pass. The reference bulk queue, current
  `ReviewQueue`, Updating/Renewal views, services, tests, and project design
  constraints were inspected before planning.
- **Task-first UX**: Pass. The design makes selection scope, one primary batch
  action path, loading feedback, partial results, and reset behavior visible.
- **Small scoped changes**: Pass. No dependency, migration, job, queue worker,
  route, or second approval architecture is planned.
- **Verification**: Pass with focused Pest, view compilation, Pint, build, and
  diff checks listed in `quickstart.md`.
- **Safe data and authorization**: Pass. The existing scoped query,
  permissions, readiness gates, locking, audits, notifications, and voucher
  behavior remain authoritative.

## Project Structure

### Documentation (this feature)

```text
specs/002-review-queue-bulk-actions/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/requirements.md
└── tasks.md
```

### Source Code (repository root)

```text
app/Livewire/ReviewQueues/ReviewQueue.php
resources/views/components/bulk-action-menu.blade.php
resources/views/livewire/review-queues/*.blade.php
resources/views/livewire/{academic-year-semester,administrators,departments,permissions,roles,scholarship-scholars,scholarship-vouchers,teams,user-access}.blade.php
resources/views/livewire/user-management/managed-role-users.blade.php
resources/views/livewire/attendance-logs.blade.php
tests/Feature/ScholarshipBulkApprovalTest.php
tests/Feature/RenewalApprovalQuickWorkflowTest.php
```

**Structure Decision**: Keep each existing Livewire component as the behavior
boundary and use one shared Blade presentation component for the common
0/1/2+ dropdown pattern. Do not introduce a new Livewire component, persistent
bulk-run entity, job, route, or dependency.

## Complexity Tracking

No constitution violations identified. No complexity exception is required.
