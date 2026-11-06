<?php

namespace App\Livewire\ReviewQueues;

use App\Models\GratisHour;
use App\Services\ReviewQueueService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('Beadle Credit Approval Queue')]
class BeadleCreditQueue extends ReviewQueue
{
    protected function queueTitle(): string
    {
        return 'Beadle Credit Approval Queue';
    }

    protected function queueDescription(): string
    {
        return 'Approve pending beadle credits.';
    }

    protected function accessPermissions(): array
    {
        return ['beadle.credits.approve'];
    }

    protected function modelClass(): string
    {
        return GratisHour::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        return app(ReviewQueueService::class)->pendingBeadleCredits($termId);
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
        return 'Beadle credit approved.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Beadle credit rejected.';
    }
}
