# Superadmin Less-Clicking Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Cut routine Superadmin approval, verification, and table-row actions down to 1 click across all 7 Review Queues and the top 4 operational modules (*Gratis Duty*, *Vouchers*, *Departments*, *Fellowship*), without weakening permissions, audit logs, or destructive-action confirmations.

**Architecture:** Lift `quickApprove(int $id)` and extensible bulk-selection hooks into the shared `ReviewQueue` base class so all 7 queues inherit 1-click approval uniformly. In `RenewalApprovalQueue`, remove the per-document confirmation modal and add transaction-safe auto-verification of `pending` documents (`scholarship.documents.review` + `renewal.requests.approve`) for `Verify All & Approve`, `quickApprove`, and `bulkApprove`. Finally, surface primary row actions out of `<flux:menu>` dropdowns in all 7 queue views and the 4 operational Blade views.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI, Alpine.js, Tailwind CSS, Pest PHP.

**Spec:** `docs/superpowers/specs/2026-12-12-superadmin-less-clicking-design.md`

## Global Constraints

- Preserve all confirmation modals / reason inputs on destructive actions (`Reject`, `Delete`, `Void`, `Cancel`, `Bulk Reject`).
- Never bypass permission checks, `SecurityAuditService` audit logging, or `StudentComplianceService` readiness rules.
- Auto-verification in `RenewalApprovalQueue` applies **only** to `status === 'pending'` documents when the actor holds both `scholarship.documents.review` and `renewal.requests.approve`; previously `rejected` documents must fail closed.
- Use existing Flux UI (`<flux:button>`, `size="xs"`) and Tailwind conventions; keep table rows compact and double-click safe (`wire:loading.attr="disabled"`).

## Review Focus

- **Unauthorized `quickApprove`:** A user with `review` permission (e.g., `renewal.requests.review` or `scholarship.applications.review`) but without `approve` permission must get `403` when calling `quickApprove($id)`.
- **Rejected document guard:** A `RenewalRequest` with a `rejected` document must never be auto-verified or approved by `verifyAllAndApprove()`, `quickApprove()`, or `bulkApprove()`.
- **Transaction rollback on failed compliance:** If `verifyPendingDocumentsAndApprove()` verifies `pending` documents but `approveRenewal()` throws `ValidationException` (e.g., missing attendance/devotion/grade requirement), the database transaction rolls back so documents do not stay partially verified on a failed approval.
- **Missing `scholarship.documents.review`:** A user with `renewal.requests.approve` who lacks `scholarship.documents.review` must fail closed (`403`) when attempting `verifyAllAndApprove()`, `quickApprove()`, or `bulkApprove()` on a request with `pending` documents, while still succeeding if all documents are already `verified`.
- **History rows:** Already-approved or rejected rows in `history` mode must not render a 1-click `Approve` button or allow `quickApprove()`.

---

### Task 1: Shared `ReviewQueue::quickApprove()` & Bulk-Selection Hooks

**Files:**
- Modify: `app/Livewire/ReviewQueues/ReviewQueue.php:158-193,924-938`
- Modify: `app/Livewire/ReviewQueues/UpdatingApprovalQueue.php:25-31`
- Test: `tests/Feature/ReviewQueueQuickApproveTest.php`

**Interfaces:**
- Produces in `ReviewQueue`:
  - `public function quickApprove(int $id): void`
  - `protected function allowedBulkReadinessFilters(): array` (returns `['all', 'ready']` by default)
  - `protected function isRowBulkSelectable(array $readiness): bool` (returns `($readiness['state'] ?? null) === 'ready'` by default)

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/ReviewQueueQuickApproveTest.php` testing:
1. `quickApprove($id)` approves a pending item on `GradeSlipQueue`, `FellowshipAttendanceQueue`, `CaregroupAttendanceQueue`, `AdvanceDutyQueue`, and `UpdatingApprovalQueue` for an authorized user.
2. `quickApprove($id)` returns `403` when called by a user who lacks the queue's `approvePermissions()`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/ReviewQueueQuickApproveTest.php`
Expected: FAIL with `Method App\Livewire\ReviewQueues\GradeSlipQueue::quickApprove does not exist` (and same for Fellowship, Caregroup, AdvanceDuty).

- [ ] **Step 3: Implement `quickApprove()` and bulk-selection hooks in `ReviewQueue.php`**

In `app/Livewire/ReviewQueues/ReviewQueue.php`:
- Add `public function quickApprove(int $id): void` that calls `$this->ensureAnyPermissionAccess($this->approvePermissions())`, `$this->openReview($id)`, and `$this->approve()`.
- Extract `protected function allowedBulkReadinessFilters(): array` (default `['all', 'ready']`) and use it in `selectAllFiltered()`.
- Extract `protected function isRowBulkSelectable(array $readiness): bool` (default `($readiness['state'] ?? null) === 'ready'`) and use it in `readyIdsForCurrentPage()` (make `readyIdsForCurrentPage()` `protected`).
- Remove the now-redundant `quickApprove(int $id): void` from `UpdatingApprovalQueue.php` so it inherits `ReviewQueue::quickApprove()`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/ReviewQueueQuickApproveTest.php tests/Feature/StudentUpdatingTest.php tests/Feature/DevotionVerificationTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Livewire/ReviewQueues/ReviewQueue.php app/Livewire/ReviewQueues/UpdatingApprovalQueue.php tests/Feature/ReviewQueueQuickApproveTest.php
git commit -m "feat(queues): lift quickApprove and bulk-selection hooks to ReviewQueue base"
```

---

### Task 2: `RenewalApprovalQueue` Direct `Verify`, `Verify All & Approve`, and Auto-Verify on `quickApprove` / `bulkApprove`

**Files:**
- Modify: `app/Livewire/ReviewQueues/RenewalApprovalQueue.php:32-40,142-208`
- Modify: `app/Livewire/ReviewQueues/ReviewQueue.php` (allow `RenewalApprovalQueue` to override bulk readiness check cleanly if `bulkApprove()` checks `state !== 'ready'`)
- Modify: `resources/views/livewire/review-queues/renewal-approval-queue.blade.php:215-245,425-580`
- Test: `tests/Feature/RenewalApprovalQuickWorkflowTest.php`

**Interfaces:**
- Consumes: `ReviewQueue::allowedBulkReadinessFilters()`, `ReviewQueue::isRowBulkSelectable()`, `ScholarshipApplicationService::verifyRenewalDocument()`, `ScholarshipReviewService::approveRenewal()`
- Produces in `RenewalApprovalQueue`:
  - `public function verifyAllAndApprove(): void`
  - `public function quickApprove(int $id): void`

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/RenewalApprovalQuickWorkflowTest.php` covering all 5 Review Focus cases for Renewal:
1. `verifyAllAndApprove()` verifies all `pending` documents and approves the renewal in one call, recording audit logs for each verified document and the approval.
2. `quickApprove($id)` auto-verifies `pending` documents and approves the renewal in 1 click.
3. `quickApprove($id)` and `verifyAllAndApprove()` fail closed if any attached document has `status === 'rejected'` (document remains `rejected`, renewal remains `pending`).
4. `verifyAllAndApprove()` rolls back document verification if `approveRenewal()` throws `ValidationException` (e.g., unmet compliance requirement).
5. User with `renewal.requests.approve` but without `scholarship.documents.review` receives `403` when `pending` documents exist, and succeeds when all documents are already `verified`.
6. `selectPage` / `selectAllFiltered` + `bulkApprove()` selects and approves `awaiting_verification` renewals whose only blocker is `pending` documents (when actor has both permissions), while still skipping rows with `rejected` documents or other compliance blockers.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/RenewalApprovalQuickWorkflowTest.php`
Expected: FAIL (`verifyAllAndApprove` does not exist; `quickApprove` fails readiness; `selectAllFiltered` throws on `awaiting_verification`).

- [ ] **Step 3: Implement `RenewalApprovalQueue` backend & Blade updates**

In `app/Livewire/ReviewQueues/RenewalApprovalQueue.php`:
- Add `protected function verifyPendingDocumentsAndApprove(RenewalRequest $item): void` wrapped in `DB::transaction(...)`:
  - Check `$this->ensureAnyPermissionAccess($this->approvePermissions())`.
  - Load `renewalDocuments`. If any has `status === 'rejected'`, throw `ValidationException::withMessages(['document' => 'Rejected documents cannot be auto-verified.'])`.
  - Collect `$pendingDocs = $item->renewalDocuments->where('status', 'pending')`.
  - If `$pendingDocs->isNotEmpty()`, enforce `abort_unless(auth()->user()?->hasEffectivePermission('scholarship.documents.review'), 403)`.
  - Call `app(ScholarshipApplicationService::class)->verifyRenewalDocument($doc, auth()->user(), 'verified')` for each pending doc, then `app(ScholarshipReviewService::class)->approveRenewal($item, auth()->user())`.
- Implement `verifyAllAndApprove(): void` (uses `$this->reviewingItemForAction()`, calls `verifyPendingDocumentsAndApprove`, dispatches success toast, closes review).
- Override `quickApprove(int $id): void` to open review and call `verifyPendingDocumentsAndApprove` (guarding `viewMode !== 'history'`).
- Override `allowedBulkReadinessFilters()` and `isRowBulkSelectable()` + bulk item approval hook in `ReviewQueue`/`RenewalApprovalQueue` so `awaiting_verification` rows whose only blocker is pending documents (no `rejected` docs, no other blockers) are selectable and auto-verified during `bulkApprove()` when actor holds `scholarship.documents.review` + `renewal.requests.approve`.

In `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`:
- Remove `showConfirmVerifyDocModal` and `pendingVerifyDocId` Alpine state and modal markup; make the per-document `Verify` button call `wire:click="verifyDocument({{ $document->id }})"` directly.
- Add `Verify All & Approve` button in the Review modal footer when pending documents exist and user can verify + approve.
- Surface compact 1-click `Approve` (`wire:click="quickApprove({{ $item->id }})"`) and `Review` (`wire:click="openReview({{ $item->id }})"`) buttons directly in pending table rows (hidden in `history` mode).

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/RenewalApprovalQuickWorkflowTest.php tests/Feature/RenewalRoleMatrixTest.php tests/Feature/PrivateRenewalDocumentsTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Livewire/ReviewQueues/ReviewQueue.php app/Livewire/ReviewQueues/RenewalApprovalQueue.php resources/views/livewire/review-queues/renewal-approval-queue.blade.php tests/Feature/RenewalApprovalQuickWorkflowTest.php
git commit -m "feat(renewal): 1-click document verify, verify-all-and-approve, and bulk auto-verify"
```

---

### Task 3: Surface 1-Click Row Actions Across Remaining 6 Review Queue Views

**Files:**
- Modify: `resources/views/livewire/review-queues/updating-approval-queue.blade.php:160-180`
- Modify: `resources/views/livewire/review-queues/grade-slip-queue.blade.php:180-196`
- Modify: `resources/views/livewire/review-queues/devotion-notebook-queue.blade.php:120-140`
- Modify: `resources/views/livewire/review-queues/fellowship-attendance-queue.blade.php:168-184`
- Modify: `resources/views/livewire/review-queues/caregroup-attendance-queue.blade.php:164-180`
- Modify: `resources/views/livewire/review-queues/advance-duty-queue.blade.php:68-86`
- Test: `tests/Feature/ReviewQueueQuickApproveTest.php` (add view-rendering assertions for inline `quickApprove` and `openReview` buttons)

**Interfaces:**
- Consumes: `ReviewQueue::quickApprove(int $id)`, `ReviewQueue::openReview(int $id)`, `ReviewQueue::canApprove()`

- [ ] **Step 1: Write failing view assertions in `tests/Feature/ReviewQueueQuickApproveTest.php`**

Assert that each of the 6 queue components renders `wire:click="quickApprove(` and `wire:click="openReview(` as direct `<flux:button>` actions on pending rows when the user has approve permission, and omits `quickApprove` when the user lacks approve permission.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/ReviewQueueQuickApproveTest.php`
Expected: FAIL on the 4 queues without `quickApprove` in Blade (`grade-slip`, `fellowship-attendance`, `caregroup-attendance`, `advance-duty`).

- [ ] **Step 3: Update the 6 queue Blade views**

Replace the `<flux:dropdown>` / `<flux:menu>` wrapper on each row with a compact inline `<div class="flex items-center justify-end gap-1.5">` containing:
- Direct `Approve` (or `Verify`) `<flux:button size="xs" variant="primary" wire:click="quickApprove({{ $item->id }})" wire:loading.attr="disabled" wire:target="quickApprove({{ $item->id }})">` when `$this->canApprove()` (and `$item->status === 'pending'` where history rows can appear).
- Direct `Review` `<flux:button size="xs" variant="outline" wire:click="openReview({{ $item->id }})">` (keeping `x-on:click="showReviewModal = true"` where the view uses Alpine modal state).

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/ReviewQueueQuickApproveTest.php tests/Feature/StudentUpdatingTest.php tests/Feature/DevotionVerificationTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add resources/views/livewire/review-queues/ tests/Feature/ReviewQueueQuickApproveTest.php
git commit -m "feat(queues): surface 1-click approve and review buttons across all queue tables"
```

---

### Task 4: Surface Primary Row Actions in `Gratis Duty` (`duty-schedules.blade.php`)

**Files:**
- Modify: `resources/views/livewire/duty-schedules.blade.php:205-240`
- Test: `tests/Feature/DutySchedulesUiTest.php`

**Interfaces:**
- Consumes existing `DutySchedules` Livewire methods: `approveAdvanceDuty(int $id)`, `verifyGratisHour(int $id)`, `openCreateShiftForStudent(int $id)`, `openScholarDrawer(int $id)`, `openTrackModal(int $id)`, `openEditModal(int $id)`, `cancelSchedule(int $id)`.

- [ ] **Step 1: Write the failing test in `tests/Feature/DutySchedulesUiTest.php`**

Add a test asserting that when a scholar row has a pending advance duty or pending gratis hour, `duty-schedules` renders direct 1-click `Approve` (`wire:click="approveAdvanceDuty(`) / `Verify` (`wire:click="verifyGratisHour(`) and `Add Shift` (`wire:click="openCreateShiftForStudent(`) buttons outside the `...` menu, while keeping `Cancel` inside the secondary menu.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/DutySchedulesUiTest.php`
Expected: FAIL (buttons are currently `<flux:menu.item>` inside `<flux:menu>`).

- [ ] **Step 3: Update `resources/views/livewire/duty-schedules.blade.php`**

Surface `Approve` (when `$firstPendingAdvance` exists), `Verify` (when `$firstPendingRegular` exists), and `Add Shift` as compact `size="xs"` `<flux:button>` elements directly in the row action cell (with `wire:loading.attr="disabled"`), leaving `Scholar Drawer`, `Track`, `View`, `Edit`, and `Cancel` in the secondary `<flux:menu>`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/DutySchedulesUiTest.php tests/Feature/EmployeeDutySchedulingTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add resources/views/livewire/duty-schedules.blade.php tests/Feature/DutySchedulesUiTest.php
git commit -m "feat(gratis-duty): surface 1-click approve, verify, and add-shift row actions"
```

---

### Task 5: Surface Primary Row Actions in `Vouchers`, `Departments`, and `Fellowship Caregroups`

**Files:**
- Modify: `resources/views/livewire/scholarship-vouchers.blade.php:118-128`
- Modify: `resources/views/livewire/departments.blade.php:188-215`
- Modify: `resources/views/livewire/fellowship-caregroup.blade.php:108-118`
- Test: `tests/Feature/OperationalModulesQuickActionsTest.php`

**Interfaces:**
- Consumes existing component actions:
  - `Departments`: `openEditModal(int $id)`, `confirmDeleteDepartment(int $id)`, route `department-terminal-access`
  - `FellowshipCaregroup`: `openEditCaregroup(int $id)`, `deleteCaregroup(int $id)` (with `wire:confirm`)
  - `ScholarshipVouchers`: Alpine clipboard copy of `$voucher->code`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/OperationalModulesQuickActionsTest.php` asserting:
1. `ScholarshipVouchers` renders a direct `Copy` button on each voucher row (outside `<flux:menu>`).
2. `Departments` renders direct `Terminal Access` and `Edit` buttons on each row, keeping `Delete` gated by `confirmDeleteDepartment`.
3. `FellowshipCaregroup` renders a direct `Edit` button on each caregroup row, keeping `Delete` gated by `wire:confirm`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/OperationalModulesQuickActionsTest.php`
Expected: FAIL (actions are inside `<flux:menu>`).

- [ ] **Step 3: Update the 3 Blade views**

- `scholarship-vouchers.blade.php`: Replace the `...` menu with a compact inline `Copy` button (`x-data="{ copied: false }"` that copies `$voucher->code` and toggles `copied` for 1.5s) + `Renewal` link button where permitted.
- `departments.blade.php`: Surface `Terminal Access` and `Edit` as compact `size="xs"` `<flux:button>`s directly in the row, keeping `Delete` (`confirmDeleteDepartment`) as a danger-outlined `size="xs"` button.
- `fellowship-caregroup.blade.php`: Surface `Edit` (`openEditCaregroup`) as a compact `size="xs"` `<flux:button>` directly in the row, keeping `Delete` (`deleteCaregroup` + `wire:confirm`) as a danger-outlined `size="xs"` button.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/OperationalModulesQuickActionsTest.php tests/Feature/DepartmentsEditModalTest.php tests/Feature/FellowshipCaregroupOperationsTest.php tests/Feature/ScholarshipVoucherLifecycleTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add resources/views/livewire/scholarship-vouchers.blade.php resources/views/livewire/departments.blade.php resources/views/livewire/fellowship-caregroup.blade.php tests/Feature/OperationalModulesQuickActionsTest.php
git commit -m "feat(modules): surface 1-click row actions in vouchers, departments, and fellowship"
```
