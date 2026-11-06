<?php

namespace App\Livewire\ReviewQueues;

use App\Models\GradeSlipSubmission;
use App\Services\ReviewQueueService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('Grade Slip Verification Queue')]
class GradeSlipQueue extends ReviewQueue
{
    protected function queueTitle(): string
    {
        return 'Grade Slip Verification Queue';
    }

    protected function queueDescription(): string
    {
        return 'Review and verify grade slip submissions.';
    }

    protected function accessPermissions(): array
    {
        return ['grade.slips.verify'];
    }

    protected function modelClass(): string
    {
        return GradeSlipSubmission::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        return app(ReviewQueueService::class)->pendingGradeSlipSubmissions($termId);
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
            'academicTerm:id,academic_year_start,academic_year_end,semester',
        ];
    }

    protected function approveUpdateData($item): array
    {
        return [
            'status' => 'verified',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ];
    }

    protected function rejectUpdateData($item): array
    {
        return [
            'status' => 'rejected',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'notes' => $this->rejectionReason,
        ];
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
    }

    protected function approveToastMessage(): string
    {
        return 'Grade slip verified.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Grade slip rejected.';
    }
}
