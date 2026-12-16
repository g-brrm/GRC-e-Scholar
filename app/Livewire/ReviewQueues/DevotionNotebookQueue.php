<?php

namespace App\Livewire\ReviewQueues;

use App\Models\DevotionNotebook;
use App\Services\ReviewQueueService;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;

#[Title('Devotion Notebook Approval Queue')]
class DevotionNotebookQueue extends ReviewQueue
{
    public array $studentMonths = [];

    public bool $showMonthlyRequirementsModal = false;

    public bool $showBulkRejectModal = false;

    public bool $showBulkApproveModal = false;

    public string $bulkRejectionReason = '';

    public function approveSubmission(int $submissionId): void
    {
        $this->reviewingItemId = $submissionId;
        $this->approve();
    }

    public function prepareRejectionForSubmission(int $submissionId): void
    {
        $this->reviewingItemId = $submissionId;
        $this->prepareRejection();
    }

    public function openBulkApproveModal(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        if ($this->selectedItemIds === []) {
            $this->addError('bulk', 'Select at least one pending devotion submission.');

            return;
        }

        $this->showBulkApproveModal = true;
    }

    public function cancelBulkApprove(): void
    {
        $this->showBulkApproveModal = false;
    }

    public function confirmBulkApprove(): void
    {
        $this->showBulkApproveModal = false;
        $this->bulkApproveSelected();
    }

    public function updatedSelectPage(bool $selected): void
    {
        if (! $selected) {
            $this->selectedItemIds = [];

            return;
        }

        $this->selectedItemIds = $this->filteredPendingQuery($this->resolveTermId())
            ->paginate($this->perPage)
            ->getCollection()
            ->where('status', 'pending')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function bulkApproveSelected(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $ids = collect($this->selectedItemIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one pending devotion submission.');

            return;
        }

        $items = $this->queryPendingItems($this->resolveTermId())
            ->whereIn('id', $ids)
            ->where('status', 'pending')
            ->get();

        if ($items->isEmpty()) {
            $this->addError('bulk', 'No pending devotion submissions matched your selection.');

            return;
        }

        DB::transaction(function () use ($items): void {
            foreach ($items as $item) {
                $item->update($this->approveUpdateData($item));
                app(SecurityAuditService::class)->record(
                    'review_queue',
                    'devotion_notebook_bulk_approved',
                    auth()->user(),
                    $item,
                );
            }
        });

        $count = $items->count();
        $this->clearBulkSelection();
        $this->resetValidation('bulk');
        $this->dispatch('toast', message: "{$count} devotion submission(s) approved.", type: 'success');
    }

    public function confirmBulkReject(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $ids = collect($this->selectedItemIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one pending devotion submission.');

            return;
        }

        $this->bulkRejectionReason = '';
        $this->resetValidation(['bulk', 'bulkRejectionReason']);
        $this->showBulkRejectModal = true;
    }

    public function cancelBulkReject(): void
    {
        $this->showBulkRejectModal = false;
        $this->bulkRejectionReason = '';
        $this->resetValidation('bulkRejectionReason');
    }

    public function proceedBulkReject(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $validated = $this->validate([
            'bulkRejectionReason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $ids = collect($this->selectedItemIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $items = $this->queryPendingItems($this->resolveTermId())
            ->whereIn('id', $ids)
            ->where('status', 'pending')
            ->get();

        if ($items->isEmpty()) {
            $this->cancelBulkReject();
            $this->addError('bulk', 'No pending devotion submissions matched your selection.');

            return;
        }

        DB::transaction(function () use ($items, $validated): void {
            foreach ($items as $item) {
                $item->update([
                    'status' => 'rejected',
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                    'rejection_reason' => trim($validated['bulkRejectionReason']),
                ]);
                app(SecurityAuditService::class)->record(
                    'review_queue',
                    'devotion_notebook_bulk_rejected',
                    auth()->user(),
                    $item,
                    ['reason' => trim($validated['bulkRejectionReason'])],
                );
            }
        });

        $count = $items->count();
        $this->cancelBulkReject();
        $this->clearBulkSelection();
        $this->dispatch('toast', message: "{$count} devotion submission(s) rejected.", type: 'success');
    }

    public function openMonthlyRequirements(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
        $this->showMonthlyRequirementsModal = true;
    }

    public function closeMonthlyRequirements(): void
    {
        $this->showMonthlyRequirementsModal = false;
    }

    protected function queueTitle(): string
    {
        return 'Devotion Notebook Approval Queue';
    }

    protected function queueDescription(): string
    {
        return 'Review submitted devotion notebooks.';
    }

    protected function accessPermissions(): array
    {
        return ['devotion.notebooks.review'];
    }

    protected function modelClass(): string
    {
        return DevotionNotebook::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        $status = in_array($this->statusFilter, ['pending', 'approved', 'rejected'], true)
            ? $this->statusFilter
            : null;

        return app(ReviewQueueService::class)->pendingDevotionNotebooks(auth()->user(), $termId, $status);
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
        ];
    }

    protected function reviewWith(): array
    {
        return $this->queryWith();
    }

    public function openReview(int $id): void
    {
        parent::openReview($id);

        $this->studentMonths = app(StudentComplianceService::class)
            ->devotionMonthlyStatus(
                $this->reviewingItem->user,
                $this->reviewingItem->academic_term_id
            );
    }

    public function quickApprove(int $id): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
        $this->openReview($id);
        $this->approve();
    }

    protected function approveUpdateData($item): array
    {
        return [
            'status' => 'approved',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ];
    }

    protected function rejectUpdateData($item): array
    {
        return [
            'status' => 'rejected',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => $this->rejectionReason,
        ];
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
    }

    protected function approveToastMessage(): string
    {
        return 'Devotion notebook month approved.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Devotion notebook month rejected.';
    }
}
