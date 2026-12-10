<?php

namespace App\Livewire\ReviewQueues;

use App\Models\UpdatingApplication;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipReviewService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('Updating Approval Queue')]
class UpdatingApprovalQueue extends ReviewQueue
{
    public bool $showPeriodsModal = false;

    public function mount(bool $embedded = false): void
    {
        parent::mount($embedded);

        if (request()->query('panel') === 'periods') {
            $this->openPeriodsModal();
        }
    }

    public function quickApprove(int $id): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $this->openReview($id);
        $this->approve();
    }

    public function openPeriodsModal(): void
    {
        abort_unless(auth()->user()?->hasEffectivePermission('renewal.window.manage'), 403);
        $this->showPeriodsModal = true;
    }

    protected function queueTitle(): string
    {
        return 'Updating Approval Queue';
    }

    protected function queueDescription(): string
    {
        return 'Review Midterm and Finals Updating applications.';
    }

    protected function accessPermissions(): array
    {
        return ['scholarship.applications.review', 'scholarship.applications.approve'];
    }

    protected function approvePermissions(): array
    {
        return ['scholarship.applications.approve'];
    }

    protected function rejectPermissions(): array
    {
        return ['scholarship.applications.review'];
    }

    protected function modelClass(): string
    {
        return UpdatingApplication::class;
    }

    protected function supportsReadiness(): bool
    {
        return true;
    }

    protected function bulkApprovalType(): ?string
    {
        return 'updating';
    }

    protected function queryPendingItems($termId): Builder
    {
        return app(ReviewQueueService::class)->pendingUpdatingApplications($termId);
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
            'academicTerm:id,academic_year_start,academic_year_end,semester',
            'scholarshipCycle:id,purpose,opens_at,closes_at',
            'scholarshipRuleSet',
        ];
    }

    public function approve(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());

        app(ScholarshipReviewService::class)->approveUpdating(
            $this->reviewingItemForAction(),
            auth()->user(),
        );

        $this->dispatch('toast', message: 'Updating application approved.', type: 'success');
        $this->closeReview();
    }

    public function reject(): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());
        $this->reviewingItemForAction();
        $this->validate(['rejectionReason' => 'required|string|max:1000']);

        app(ScholarshipReviewService::class)->reject(
            $this->reviewingItem,
            auth()->user(),
            $this->rejectionReason,
        );

        $this->dispatch('toast', message: 'Updating application rejected.', type: 'warning');
        $this->closeReview();
    }

    protected function approveUpdateData($item): array
    {
        return [];
    }

    protected function rejectUpdateData($item): array
    {
        return ['review_notes' => $this->rejectionReason];
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
    }
}
