<?php

namespace App\Livewire\ReviewQueues;

use App\Models\DevotionNotebook;
use App\Services\ReviewQueueService;
use App\Services\StudentComplianceService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('Devotion Notebook Approval Queue')]
class DevotionNotebookQueue extends ReviewQueue
{
    public array $studentMonths = [];

    public bool $showMonthlyRequirementsModal = false;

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
        return app(ReviewQueueService::class)->pendingDevotionNotebooks(auth()->user(), $termId);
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
