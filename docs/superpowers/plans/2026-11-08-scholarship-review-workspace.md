# Scholarship Application Review Workspace Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Improve the existing Updating and Renewal approval modals into a consistent, evidence-oriented review workspace without changing scholarship behavior.

**Architecture:** Extend the existing abstract `ReviewQueue` component with a read-only review evidence payload built from the selected application’s scoped rule set and existing `StudentComplianceService`. Render that payload in the existing Updating and Renewal Flux/Blade modals with accessible Alpine tabs. Keep every approval, rejection, document verification, route, permission, and queue filter unchanged.

**Tech Stack:** Laravel 13, Livewire 4, Flux UI free components, Tailwind CSS 4, Alpine bundled with Livewire, Pest 4, Browser Control.

**Spec:** `docs/superpowers/specs/2026-11-08-scholarship-review-workspace-design.md`

## Global Constraints

- Preserve all existing dirty work and the dirty `packages/blaze` submodule.
- Do not add routes, migrations, permissions, dependencies, or duplicate review modules.
- Never replace an application’s immutable submitted snapshots with current recalculated values.
- Preserve protected document URLs and existing server-side authorization.
- Use existing Flux/Livewire/Tailwind conventions; run Pint after PHP changes and `composer run visible` after UI edits.

## Review Focus

- A selected application with a missing or malformed snapshot still renders safely and cannot become approvable through the UI.
- A new rule version must not change the displayed submitted rule version for an older application.
- Renewal document links and verification actions remain owner/reviewer scoped.
- Assistant and Head action visibility remains permission-gated in both queues.
- Tabs and evidence grids remain usable at narrow viewport sizes without horizontal page overflow.

### Task 1: Shared review evidence context

**Files:**
- Modify: `app/Livewire/ReviewQueues/ReviewQueue.php`
- Modify: `app/Livewire/ReviewQueues/UpdatingApprovalQueue.php` only if a purpose-specific hook is required
- Modify: `app/Livewire/ReviewQueues/RenewalApprovalQueue.php` only if a purpose-specific hook is required
- Test: `tests/Feature/ScholarshipReviewWorkspaceTest.php`

**Interfaces:**
- `ReviewQueue` exposes a public `reviewEvidence` array reset with the selected review item.
- Opening a pending Updating or Renewal record populates read-only evidence from the selected record’s user, term, and scoped `ScholarshipRuleSet`; stored snapshot fields remain untouched.

- [x] Write failing Livewire tests proving selected Updating and Renewal records expose identity, scoped rule version, snapshot state, current evidence, and Renewal document statuses.
- [x] Run the focused test file and confirm it fails for the missing review context.
- [x] Implement the smallest typed helper/hooks in the existing queue components using existing compliance service methods and eager-loaded relations.
- [x] Run the focused tests and Pint.

### Task 2: Updating and Renewal review modal workspace

**Files:**
- Modify: `resources/views/livewire/review-queues/updating-approval-queue.blade.php`
- Modify: `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`
- Modify: `tests/Feature/ScholarshipReviewWorkspaceTest.php`

**Interfaces:**
- The views consume `reviewEvidence` and existing `reviewingItem`, `studentChecklist`, `showReviewModal`, `action`, and Livewire methods.

- [x] Add failing presentation assertions for tab labels, submitted snapshot vs current evidence labels, identity/term context, protected document links, and return-to-queue behavior.
- [x] Add accessible Summary, Compliance, Evidence/Documents, and Decision tabs using existing Alpine entanglement and Flux buttons/fields where appropriate.
- [x] Keep decision controls and rejection validation unchanged; add loading/disabled feedback only to existing actions.
- [x] Run focused review/presentation/security tests and `composer run visible`.

### Task 3: Final verification and handoff

**Files:**
- Modify: `GOAL.md`
- Modify: `SDD.md`
- Modify: `HANDOFFS.md`
- Test: focused review suite and full Pest suite

- [x] Run Pint, visible cache/build command, frontend build, focused tests, full Pest under PHP 8.4.27 with test-only 256 MB, and `git diff --check`.
- [x] Browser-check an authorized available role or the current authenticated session; record any role/device/credential limits without bypassing authorization.
- [x] Update the three handoff documents with exact files, test results, browser evidence, and remaining staging blockers.
