# Renewal Review Modal Distilled Workspace Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign the renewal review modal into a lower-clutter two-column workspace without changing approval behavior.

**Architecture:** Keep the existing `RenewalApprovalQueue` Livewire component and its data/actions. Change only the modal presentation in the Blade view and add a scoped modal layout rule in the existing CSS layer; semantic `data-*` hooks make the new layout testable without coupling tests to utility-class strings.

**Tech Stack:** Laravel Blade, Livewire, Alpine.js, Flux UI, Tailwind CSS, Pest.

**Spec:** `docs/superpowers/specs/2026-12-12-renewal-review-modal-design.md`

## Global Constraints

- Preserve existing renewal approval, rejection, voucher, document-preview, and permission behavior.
- Keep the submitted snapshot available through progressive disclosure.
- Support dark/light themes and responsive mobile stacking.
- Do not add dependencies or touch unrelated modules.

## Review Focus

- Blocked readiness: reasons remain discoverable and Approve stays disabled.
- Ready readiness: the compact success state does not hide the current evidence.
- No documents: preview area still communicates the empty state.
- Rejection mode: the reason field and validation remain visible in the decision footer.
- Short/mobile viewport: body scrolls while header/footer remain usable.

### Task 1: Lock the modal presentation contract

**Files:**
- Modify: `tests/Feature/RenewalApprovalQuickWorkflowTest.php:512-534`

**Interfaces:**
- Consumes: the rendered `RenewalApprovalQueue` review modal.
- Produces: assertions for the modal's semantic layout regions and readiness copy.

- [ ] **Step 1: Add failing render assertions**

Extend the existing modal presentation test to require `data-renewal-review-modal`,
`data-renewal-readiness`, `data-renewal-current-evidence`,
`data-renewal-document-preview`, `data-renewal-decision`, and the compact
`Ready for approval` copy for its complete-compliance fixture.

- [ ] **Step 2: Run the focused test and verify RED**

Run: `php artisan test --compact tests/Feature/RenewalApprovalQuickWorkflowTest.php --filter="review renewal modal renders compact zero-scroll"`

Expected: FAIL because the new semantic hooks and readiness copy do not yet
exist in the current modal.

### Task 2: Implement the distilled review workspace

**Files:**
- Modify: `resources/views/livewire/review-queues/renewal-approval-queue.blade.php:303-609`
- Modify: `resources/css/app.css:1107-1185`

**Interfaces:**
- Consumes: existing `$reviewEvidence`, `$reviewingItem`, `$canApprove`,
  `$canReject`, `$alreadyReviewed`, `$action`, and document preview Alpine state.
- Produces: the same Livewire/Alpine actions with a scoped, responsive modal
  layout and semantic region hooks.

- [ ] **Step 1: Replace the readiness block with a compact status strip**

Render `Ready for approval` when the readiness state is complete. When blocked,
render `Approval blocked` with the blocker count and a disclosure containing the
existing blocking reasons. Do not alter readiness data or action guards.

- [ ] **Step 2: Flatten the evidence and snapshot surfaces**

Keep every current requirement row and all submitted snapshot details, but use a
quiet surface, reduced border contrast, and consistent row spacing. Keep the
snapshot collapsed by default.

- [ ] **Step 3: Refine the document preview panel and decision footer**

Keep document selector buttons, protected document URLs, image/iframe preview,
empty state, rejection textarea, error messages, and existing button actions.
Reduce toolbar/filler emphasis and keep the footer as the single action area.

- [ ] **Step 4: Add scoped responsive modal sizing**

Add `.grc-renewal-review-modal` rules in `resources/css/app.css` for a stable
wide desktop frame, hidden overflow on the shell, and a one-column compact
mobile layout. Do not modify generic modal rules.

- [ ] **Step 5: Run the focused test and verify GREEN**

Run: `php artisan test --compact tests/Feature/RenewalApprovalQuickWorkflowTest.php --filter="review renewal modal renders compact zero-scroll"`

Expected: PASS.

### Task 3: Verify the workflow and visual quality floor

**Files:**
- Read/verify: `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`, `resources/css/app.css`

- [ ] **Step 1: Run renewal workflow coverage**

Run: `php artisan test --compact tests/Feature/RenewalApprovalQuickWorkflowTest.php tests/Feature/ScholarshipReviewWorkspaceTest.php`

Expected: PASS for the focused renewal review and evidence workflows.

- [ ] **Step 2: Compile Blade and check whitespace**

Run: `php artisan view:cache && git diff --check`

Expected: Blade templates cache successfully and no whitespace errors.

- [ ] **Step 3: Run the Impeccable detector on changed UI files**

Run: `/home/trinity/.codex/skills/impeccable/scripts/impeccable detect --json --changed`

Expected: review findings for the changed modal/CSS only; fix any critical
accessibility, responsive, or hierarchy findings before handoff.
