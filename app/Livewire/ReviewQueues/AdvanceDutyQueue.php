<?php

namespace App\Livewire\ReviewQueues;

use App\Models\GratisHour;
use App\Services\ReviewQueueService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('Advance Duty Approval Queue')]
class AdvanceDutyQueue extends ReviewQueue
{
    public bool $embedded = false;

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        parent::mount();
    }

    protected function queueTitle(): string
    {
        return 'Advance Duty Requests';
    }

    protected function queueDescription(): string
    {
        return 'Review advance duty hour requests submitted by scholars.';
    }

    protected function accessPermissions(): array
    {
        return ['duty.advance.approve'];
    }

    protected function modelClass(): string
    {
        return GratisHour::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        return app(ReviewQueueService::class)->pendingAdvanceDutyApprovals($termId);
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

    public function reject(): void
    {
        $this->dispatch('toast', message: $this->rejectToastMessage(), type: 'warning');
        $this->closeReview();
    }

    protected function rejectReasonRequirement(): string
    {
        return 'not_applicable';
    }

    protected function statusField(): ?string
    {
        return null;
    }

    protected function hasStatusFilter(): bool
    {
        return false;
    }

    protected function approveToastMessage(): string
    {
        return 'Advance duty approved.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Advance duty rejected.';
    }
}
