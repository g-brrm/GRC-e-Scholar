<?php

namespace App\Livewire\ReviewQueues;

use App\Models\FellowshipAttendance;
use App\Services\ReviewQueueService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('Fellowship Attendance Verification')]
class FellowshipAttendanceQueue extends ReviewQueue
{
    protected function queueTitle(): string
    {
        return 'Fellowship Attendance Verification';
    }

    protected function queueDescription(): string
    {
        return 'Verify pending fellowship attendance records.';
    }

    protected function accessPermissions(): array
    {
        return [
            'requirements.verify.group',
            'requirements.verify.pastoral',
            'fellowship.attendance.manage',
        ];
    }

    protected function modelClass(): string
    {
        return FellowshipAttendance::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        return app(ReviewQueueService::class)->pendingFellowshipAttendances(auth()->user(), $termId);
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
            'fellowshipSchedule:id,title,scheduled_date,location',
        ];
    }

    protected function reviewWith(): array
    {
        return $this->queryWith();
    }

    protected function approveUpdateData($item): array
    {
        return [
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ];
    }

    protected function rejectUpdateData($item): array
    {
        return [
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ];
    }

    protected function rejectReasonRequirement(): string
    {
        return 'optional';
    }

    protected function statusField(): ?string
    {
        return null;
    }

    protected function hasStatusFilter(): bool
    {
        return false;
    }

    protected function supportsSimpleBulkActions(): bool
    {
        return true;
    }

    protected function simpleBulkAuditPrefix(): string
    {
        return 'fellowship_attendance';
    }

    protected function simpleBulkItemLabel(): string
    {
        return 'fellowship attendance record(s)';
    }

    protected function simpleBulkApproveVerb(): string
    {
        return 'verified';
    }

    protected function approveToastMessage(): string
    {
        return 'Fellowship attendance verified.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Fellowship attendance skipped.';
    }
}
