# Superadmin Less-Clicking Workflow Design

**Date:** 2026-12-12  
**Status:** Draft (Pending Approval)  
**Scope:** Approach 2 — All 7 Review Queues + Top Operational Modules (*Gratis Duty*, *Vouchers*, *Departments*, *Fellowship*)

---

## 1. Intent & Why

Superadmin daily operations currently require excessive repetitive clicking for routine, non-destructive tasks:
- **Renewal document verification** (`RenewalApprovalQueue`) takes 3+ clicks per document (open modal → click `Verify` → click `Verify Document` in a confirmation modal), repeated for every document before `Approve` can be clicked.
- **Review queues** (`Updating`, `Renewal`, `Grade Slips`, `Devotion`, `Fellowship Attendance`, `Caregroup Attendance`, `Advance Duty`) either hide `Quick Approve` inside a `...` dropdown menu (2 clicks) or force opening a review modal for every single row.
- **Top operational modules** (*Gratis Duty*, *Vouchers*, *Departments*, *Fellowship*) bury frequent primary actions (`Approve Advance Duty`, `Verify Gratis Hour`, `Copy Code`, `Edit`, `Manage Terminal Access`) inside `...` menus.

The goal is to cut routine approval and verification workflows down to **1 click** (or **1 bulk action**), saving time without sacrificing audit trails, permission checks, or safety on destructive actions.

---

## 2. Goals, Non-Goals, and Anti-Goals

### Goals
1. **1-Click Row Actions across all 7 Review Queues** (`ReviewQueue` base class + subclasses):
   - Surface a direct 1-click primary action button (`Approve` / `Verify`, depending on queue terminology) directly in each pending table row, alongside `Review` (to inspect details/preview) and `Reject` (accessible without burying `Approve` in a `...` menu).
   - Lift `quickApprove(int $id)` into the shared `ReviewQueue` base class so all 7 queues support 1-click approval consistently through their existing `approve()` permission and service logic.
2. **Eliminate Per-Document Verify Friction in `RenewalApprovalQueue`**:
   - Remove the extra confirmation modal (`showConfirmVerifyDocModal`) when clicking `Verify` on an individual renewal document inside the Review modal — clicking `Verify` immediately verifies the document.
   - Add a **"Verify All & Approve"** action in the Review modal so a reviewer who has inspected the documents can verify all pending attached documents and approve the renewal in 1 click.
   - Support **auto-verifying `pending` `renewalDocuments`** during `quickApprove` and `bulkApprove` in `RenewalApprovalQueue` when the actor holds both `scholarship.documents.review` (enforced by `ScholarshipApplicationService::verifyRenewalDocument()`) and `renewal.requests.approve` permissions, calling `ScholarshipApplicationService::verifyRenewalDocument()` for each `pending` document so every verification is still individually audited. Previously `rejected` documents are never auto-overwritten and remain a blocker (`needs_attention`).
3. **Surface Hidden Primary Actions in Top Operational Modules**:
   - **Gratis Duty (`duty-schedules.blade.php`)**: Surface `Approve` (pending advance duty) / `Verify` (pending gratis hour) and `Add Shift` directly in the row action area instead of hiding them inside the `...` menu, while keeping `Edit`, `Track`, `View`, and `Cancel` cleanly accessible.
   - **Vouchers (`scholarship-vouchers.blade.php`)**: Surface a 1-click `Copy Code` button directly on each voucher row (with brief inline feedback) instead of inside `...`.
   - **Departments (`departments.blade.php`)**: Surface `Terminal Access` and `Edit` directly on each row, keeping `Delete` behind its confirmation modal.
   - **Fellowship (`fellowship-caregroup.blade.php`)**: Surface `Edit` directly on each caregroup row, keeping `Delete` behind its confirmation modal.

### Non-Goals
- **No removal of confirmations on destructive actions**: `Delete`, `Reject`, `Void`, `Cancel`, and `Bulk Reject` keep their confirmation modals / reason inputs.
- **No sidebar or Dashboard overhaul**: Global `Ctrl+K` command palette and Dashboard action-card redesigns are out of scope (deferred from Approach 3).
- **No changes to student/scholar-facing portals** or non-superadmin workflows unless they share the same `ReviewQueue` component.

### Anti-Goals
- **No silent/unaudited approvals**: Every auto-verified document and 1-click approval must still pass the exact same permission checks, `StudentComplianceService` / `ScholarshipReviewService` validation, and `SecurityAuditService` logging.
- **No broken readiness guards**: If a renewal request has blocking compliance issues *other* than unverified documents (e.g., failed attendance/devotion/grade requirements, wrong term, or missing permissions), `quickApprove` and `bulkApprove` must still fail closed with the existing error/skip reason.

---

## 3. Approaches Considered

| Approach | Summary | Trade-offs | Decision |
|---|---|---|---|
| **1. Queue-First Speedup** | Upgrade only the 7 Review Queues (1-click row approve, no doc-verify confirm modal, auto-verify on approve). | Fastest to ship, but leaves *Gratis Duty*, *Vouchers*, *Departments*, and *Fellowship* `...` menus untouched. | Rejected (too narrow) |
| **2. Queues + Top Operational Modules** | Approach 1 **plus** surfacing primary row actions in *Gratis Duty*, *Vouchers*, *Departments*, and *Fellowship*. | Covers ~80% of daily superadmin click friction without destabilizing navigation or layout. | **Selected** |
| **3. Full Superadmin Workflow Overhaul** | Approach 2 **plus** global `Ctrl+K` quick-switcher and unified Dashboard action hub across all 16 modules. | High scope and testing surface; unnecessary before fixing the daily queue/table bottlenecks. | Deferred |

---

## 4. Detailed Behavior & Architecture

### 4.1 Shared `ReviewQueue` Base & Subclasses
- **Affected files:**
  - `app/Livewire/ReviewQueues/ReviewQueue.php`
  - Subclasses: `UpdatingApprovalQueue.php`, `RenewalApprovalQueue.php`, `GradeSlipQueue.php`, `DevotionNotebookQueue.php`, `FellowshipAttendanceQueue.php`, `CaregroupAttendanceQueue.php`, `AdvanceDutyQueue.php`
  - Corresponding Blade views in `resources/views/livewire/review-queues/*.blade.php`
- **Behavior:**
  - `ReviewQueue::quickApprove(int $id)` checks `$this->approvePermissions()`, loads/opens the scoped pending item (`openReview($id)`), and executes `$this->approve()`, closing the review state cleanly and dispatching the standard toast.
  - Subclasses that already define `quickApprove` (`UpdatingApprovalQueue`, `DevotionNotebookQueue`) inherit or override only if they have custom pre-approval logic (`RenewalApprovalQueue`).
  - **Row action layout:** Each pending row shows a compact, accessible inline action group:
    - Primary 1-click `Approve` (or `Verify`) button when the user has `$this->canApprove()` and the item is approvable (with `wire:loading.attr="disabled"` and `wire:target="quickApprove({{ $item->id }})"` to prevent double-clicks).
    - `Review` button to open the detail/document preview modal.
    - `Reject` (or secondary `...` menu if needed for secondary actions) keeping destructive rejection gated by reason input.
  - **History / non-pending rows:** Do not show `Approve` on already-approved/rejected history rows.

### 4.2 `RenewalApprovalQueue` Document Verification & Auto-Verify
- **Affected files:**
  - `app/Livewire/ReviewQueues/RenewalApprovalQueue.php`
  - `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`
- **Behavior:**
  - **Individual document `Verify`:** Clicking `Verify` on a document row in the Review modal calls `verifyDocument({{ $document->id }})` directly — remove `showConfirmVerifyDocModal` and `pendingVerifyDocId`.
  - **Single-click `Verify All & Approve` (and `quickApprove`):**
    - Add a helper method (e.g., `verifyPendingDocumentsAndApprove(RenewalRequest $item)`) wrapped in a DB transaction before `approveRenewal()`:
      1. Ensure user has `approvePermissions()` (`renewal.requests.approve`), and when `pending` documents exist, also has `scholarship.documents.review` (the permission enforced by `ScholarshipApplicationService::verifyRenewalDocument()`).
      2. If any attached document has `status === 'rejected'`, fail closed (do not overwrite rejected documents).
      3. For each `$item->renewalDocuments` where `status === 'pending'`, call `ScholarshipApplicationService::verifyRenewalDocument($document, auth()->user(), 'verified')`.
      4. Call `ScholarshipReviewService::approveRenewal($item, auth()->user())`.
    - Wrap in `DB::transaction` so if `approveRenewal()` throws a `ValidationException` (e.g., another compliance requirement is not met), document verification and approval do not leave partial inconsistent state.
  - **`bulkApprove` & bulk selection in `RenewalApprovalQueue`:**
    - When `bulkApprove` evaluates readiness for a `RenewalRequest` in `awaiting_verification` where the only remaining blocker is `pending` renewal documents (and the actor has `scholarship.documents.review` + `renewal.requests.approve`), auto-verify those `pending` documents and proceed with `approveRenewal`; otherwise (including any `rejected` document or other compliance blocker), skip with the real blocking reason.
    - Override `readyIdsForCurrentPage()` (and allow `selectAllFiltered()` when `readinessFilter === 'awaiting_verification'` in `RenewalApprovalQueue` if the actor holds both permissions) so rows whose only blocker is `pending` renewal documents are bulk-selectable in 1 click.

### 4.3 Operational Modules (Surfacing Row Actions)
- **Gratis Duty (`resources/views/livewire/duty-schedules.blade.php`):**
  - Surface `Approve` (for `$firstPendingAdvance`) / `Verify` (for `$firstPendingRegular`) and `Add Shift` as direct compact buttons in the table row when the user has permission, keeping `Scholar Drawer`, `Track`, `Edit`, and `Cancel` in a clean secondary menu or drawer.
- **Vouchers (`resources/views/livewire/scholarship-vouchers.blade.php`):**
  - Surface a direct `Copy` icon/button on each voucher row using Alpine clipboard copy + brief `"Copied"` state, keeping `Open Renewal Queue` and `Void` accessible.
- **Departments (`resources/views/livewire/departments.blade.php`):**
  - Surface `Terminal Access` and `Edit` as direct row buttons; keep `Delete` (with confirmation modal) separate/danger-styled.
- **Fellowship (`resources/views/livewire/fellowship-caregroup.blade.php`):**
  - Surface `Edit` directly on each caregroup row; keep `Delete` behind `wire:confirm`.

---

## 5. Defaults & Decisions Made

- **Auto-verify on Approve:** Defaulted to **enabled** for `Verify All & Approve`, `quickApprove`, and `bulkApprove` in `RenewalApprovalQueue` (only for `pending` documents, never overwriting `rejected` documents, and only when the actor holds `scholarship.documents.review` + `renewal.requests.approve`), while keeping the `Review` modal and document preview intact for manual inspection.
- **Bulk selection in `RenewalApprovalQueue`:** `Select all on page` and `Select all filtered` include `awaiting_verification` rows whose only blocker is `pending` renewal documents when the actor has both permissions.
- **Confirmation modals:** Kept on all destructive actions (`Reject`, `Delete`, `Void`, `Cancel`); removed only on non-destructive `Verify` of individual renewal documents.

---

## 6. What's Left to the Builder (Implementation Plan)

- Exact Tailwind/Flux button sizing, spacing, and responsive wrapping in each Blade table cell so rows remain compact on narrow viewports.
- Exact readiness/transaction handling in `RenewalApprovalQueue::bulkApprove` when auto-verifying pending documents.
- Pest feature tests covering:
  - 1-click `quickApprove` across all 7 `ReviewQueue` subclasses (happy path + unauthorized user 403).
  - `RenewalApprovalQueue` direct `verifyDocument` (no modal) and `Verify All & Approve` / `quickApprove` auto-verifying pending documents + failing closed when other compliance checks fail.
  - Operational module row actions (`DutySchedules`, `ScholarshipVouchers`, `Departments`, `FellowshipCaregroup`) rendering and executing properly.
