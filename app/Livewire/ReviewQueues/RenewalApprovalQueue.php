<?php

namespace App\Livewire\ReviewQueues;

use App\Models\RenewalRequest;
use App\Services\ReviewQueueService;
use App\Services\StudentComplianceService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('Renewal Approval Queue')]
class RenewalApprovalQueue extends ReviewQueue
{
    public array $studentChecklist = [];

    protected function queueTitle(): string
    {
        return 'Renewal Approval Queue';
    }

    protected function queueDescription(): string
    {
        return 'Review and approve scholarship renewal requests.';
    }

    protected function accessPermissions(): array
    {
        return ['renewal.requests.review', 'renewal.requests.approve'];
    }

    protected function approvePermissions(): array
    {
        return ['renewal.requests.approve'];
    }

    protected function rejectPermissions(): array
    {
        return ['renewal.requests.review'];
    }

    protected function modelClass(): string
    {
        return RenewalRequest::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        return app(ReviewQueueService::class)->pendingRenewalRequests($termId);
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
            'academicTerm:id,academic_year_start,academic_year_end,semester',
        ];
    }

    protected function reviewWith(): array
    {
        return $this->queryWith();
    }

    public function openReview(int $id): void
    {
        parent::openReview($id);

        $this->studentChecklist = app(StudentComplianceService::class)
            ->complianceChecklist(
                $this->reviewingItem->user,
                $this->reviewingItem->academic_term_id
            );
    }

    protected function approveUpdateData($item): array
    {
        return [
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'voucher' => $this->voucher,
            'control_number' => $this->controlNumber,
        ];
    }

    protected function rejectUpdateData($item): array
    {
        return [
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'notes' => $this->rejectionReason,
        ];
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
    }

    protected function extraFieldRules(): array
    {
        return [
            'voucher' => 'required|string|max:100',
            'controlNumber' => 'required|string|max:100',
        ];
    }

    protected function approveToastMessage(): string
    {
        return 'Renewal request approved. Voucher and control number generated.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Renewal request rejected.';
    }
}
