<?php

namespace App\Livewire\ReviewQueues;

use App\Models\GratisHour;
use App\Notifications\StudentPortalNotification;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipAutomationService;
use App\Services\ScholarshipBulkApprovalDispatcher;
use App\Services\SecurityAuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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

    public function approve(): void
    {
        $item = $this->reviewingItem;
        parent::approve();

        if ($item instanceof GratisHour && $item->user !== null) {
            app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
                (int) $item->user_id,
                (int) $item->academic_term_id,
            );
            $item->user->notify(new StudentPortalNotification(
                'Advance Duty Approved',
                'Your advance duty request has been approved.',
                route('student.gratis-hours'),
                'check-circle',
            ));
        }
    }

    public function reject(): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());
        $item = $this->reviewingItemForAction();
        $this->validate(['rejectionReason' => 'required|string|min:3|max:500']);
        $reason = trim($this->rejectionReason);

        $student = $item instanceof GratisHour ? $item->user : null;

        DB::transaction(function () use ($item, $reason): void {
            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'advance_duty_rejected',
                auth()->user(),
                $item,
                ['reason' => $reason],
            );

            $item->delete();
        });

        $student?->notify(new StudentPortalNotification(
            'Advance Duty Rejected',
            "Your advance duty request was rejected: {$reason}",
            route('student.gratis-hours'),
            'exclamation-triangle',
        ));

        $this->dispatch('toast', message: $this->rejectToastMessage(), type: 'warning');
        $this->closeReview();
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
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
        return 'advance_duty';
    }

    protected function simpleBulkItemLabel(): string
    {
        return 'advance duty request(s)';
    }

    public function prepareApproveAllReady(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $count = $this->filteredPendingQuery($this->resolveTermId())
            ->whereNull('verified_at')
            ->count();

        if ($count === 0) {
            $this->addError('bulk', 'No pending advance duty requests match the current filters.');

            return;
        }

        $this->resetValidation('bulk');
        $this->bulkSelectionTotal = $count;
        $this->showBulkApprovalModal = true;
    }

    public function approveAllReady(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $ids = [];
        $this->filteredPendingQuery($this->resolveTermId())
            ->whereNull('verified_at')
            ->reorder('id')
            ->chunkById(200, function ($items) use (&$ids): void {
                foreach ($items as $item) {
                    $ids[] = (int) $item->id;
                }
            }, 'id');

        $this->showBulkApprovalModal = false;

        if ($ids === []) {
            $this->addError('bulk', 'No pending advance duty requests match the current filters.');

            return;
        }

        $dispatch = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
            workflow: 'gratis_hour',
            recordIds: $ids,
            actor: auth()->user(),
            termId: $this->resolveTermId(),
        );

        if ($dispatch['mode'] === 'queued' && $dispatch['bulk_run'] !== null) {
            $this->activeBulkRunId = (int) $dispatch['bulk_run']->id;
            $this->dispatch('toast', message: "Queued {$dispatch['requested']} advance duty request(s) for approval.", type: 'success');

            return;
        }

        $approved = count($dispatch['approved']);
        $this->clearBulkSelection();
        $this->dispatch('toast', message: "{$approved} advance duty request(s) approved.", type: 'success');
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
