<?php

namespace App\Livewire\ReviewQueues;

use App\Models\CaregroupAttendance;
use App\Services\ReviewQueueService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('Caregroup Attendance Verification')]
class CaregroupAttendanceQueue extends ReviewQueue
{
    protected function queueTitle(): string
    {
        return 'Caregroup Attendance Verification';
    }

    protected function queueDescription(): string
    {
        return 'Verify pending caregroup attendance records.';
    }

    protected function accessPermissions(): array
    {
        return ['caregroup.attendance.verify'];
    }

    protected function modelClass(): string
    {
        return CaregroupAttendance::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        return app(ReviewQueueService::class)->pendingCaregroupAttendances(auth()->user(), $termId);
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
        ];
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
        return 'caregroup_attendance';
    }

    protected function simpleBulkItemLabel(): string
    {
        return 'caregroup attendance record(s)';
    }

    protected function simpleBulkApproveVerb(): string
    {
        return 'verified';
    }

    protected function approveToastMessage(): string
    {
        return 'Caregroup attendance verified.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Caregroup attendance skipped.';
    }
}
