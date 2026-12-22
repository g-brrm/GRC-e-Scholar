# Implementation Plan: Updating Review Modal Alignment

**Branch**: `001-updating-review-modal` | **Date**: 2026-12-12 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/001-updating-review-modal/spec.md`

**Note**: This template is filled in by the `/speckit.plan` command; its definition describes the execution workflow.

## Summary

Make the Updating application review modal use the Renewal review modal's
compact visual hierarchy without changing Updating approval, rejection,
readiness, authorization, or evidence behavior. Reuse the existing Renewal
workspace structure and shared modal shell sizing; adapt only the Updating
content so the right workspace area presents application context instead of
Renewal-only document controls. Add focused view assertions for the shared
layout markers and keep the existing workflow tests as regression coverage.

## Technical Context

<!--
  ACTION REQUIRED: Replace the content in this section with the technical details
  for the project. The structure here is presented in advisory capacity to guide
  the iteration process.
-->

**Language/Version**: PHP 8.3+; Laravel 13; Blade templates

**Primary Dependencies**: Livewire 4.1, Flux UI 2.13, Tailwind/Vite asset pipeline

**Storage**: Existing Eloquent models and read-only review evidence; no storage change

**Testing**: Pest 4 feature tests with Livewire component rendering assertions;
Laravel view cache and Pint checks

**Target Platform**: Authenticated responsive web application

**Project Type**: Laravel Livewire web application

**Performance Goals**: Preserve the current review query/evidence behavior; the
presentation change MUST NOT add a new request or query path when opening the modal

**Constraints**: Keep existing Livewire state and action methods; no Renewal
document relationship or controls on Updating; modal must fit the viewport and
retain inner scrolling only where needed

**Scale/Scope**: One shared review-queue layout pattern, two Blade views, one
shared stylesheet section, and existing review workspace feature coverage

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

* **I. Correctness and Evidence**: PASS — current Updating and Renewal views,
  component behavior, and tests were inspected before planning.
* **II. Task-First UX and Consistency**: PASS — the implementation reuses the
  existing Renewal review workspace and keeps accessible dialog/action patterns.
* **III. Small, Scoped Changes**: PASS — no backend, route, database, or
  unrelated module changes are planned.
* **IV. Verification Before Completion**: PASS — focused Pest assertions,
  relevant regression tests, view compilation, formatting, and asset build are
  planned.
* **V. Safe Data and Authorization**: PASS — no data mutation or permission
  change; existing Livewire action boundaries remain untouched.

## Project Structure

### Documentation (this feature)

```text
specs/001-updating-review-modal/
├── plan.md              # This file (/speckit.plan command output)
├── research.md          # Phase 0 output (/speckit.plan command)
├── data-model.md        # Phase 1 output (/speckit.plan command)
├── quickstart.md        # Phase 1 output (/speckit.plan command)
├── contracts/           # Phase 1 output (/speckit.plan command)
└── tasks.md             # Phase 2 output (/speckit.tasks command - NOT created by /speckit.plan)
```

### Source Code (repository root)
<!--
  ACTION REQUIRED: Replace the placeholder tree below with the concrete layout
  for this feature. Delete unused options and expand the chosen structure with
  real paths (e.g., apps/admin, packages/something). The delivered plan must
  not include Option labels.
-->

```text
app/Livewire/ReviewQueues/
├── ReviewQueue.php
├── UpdatingApprovalQueue.php
└── RenewalApprovalQueue.php
resources/views/livewire/review-queues/
├── updating-approval-queue.blade.php
└── renewal-approval-queue.blade.php
resources/css/app.css
tests/Feature/
└── ScholarshipReviewWorkspaceTest.php
```

**Structure Decision**: Keep the existing class-based Livewire review queue
structure. The change is presentation-only in the Updating Blade view and the
shared modal-shell CSS, with Livewire/Pest coverage in the existing scholarship
review workspace test. No new component or data layer is warranted because the
Renewal view already establishes the intended pattern.

## Post-Design Constitution Check

* **I. Correctness and Evidence**: PASS — the plan maps to the inspected
  `ReviewQueue` evidence shape and existing Renewal layout rather than inventing
  Updating document data.
* **II. Task-First UX and Consistency**: PASS — both modals share the same shell
  contract and review hierarchy while preserving workflow-specific content.
* **III. Small, Scoped Changes**: PASS — only the two review views, shared CSS,
  and the existing workspace test are implementation touch-points.
* **IV. Verification Before Completion**: PASS — focused tests, Blade cache,
  targeted Pint, asset build, and diff checks are listed; browser verification is
  explicitly tracked as pending when unavailable.
* **V. Safe Data and Authorization**: PASS — no persisted data, permission,
  service, or action boundary changes are part of the design.

## Complexity Tracking

> **Fill ONLY if Constitution Check has violations that must be justified**

| Violation | Why Needed | Simpler Alternative Rejected Because |
|-----------|------------|-------------------------------------|
| None | N/A | The plan stays within the existing view, stylesheet, and feature-test boundaries. |
