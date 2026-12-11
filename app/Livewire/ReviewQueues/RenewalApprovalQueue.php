<?php

namespace App\Livewire\ReviewQueues;

use App\Models\RenewalRequest;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipReviewService;
use App\Services\StudentComplianceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;

#[Title('Renewal Approval Queue')]
class RenewalApprovalQueue extends ReviewQueue
{
    public array $studentChecklist = [];

    public bool $showSupportingModuleModal = false;

    public string $activeSupportingModule = '';

    public string $viewMode = 'pending';

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['pending', 'history'], true) ? $mode : 'pending';
        $this->clearBulkSelection();
        $this->resetPage();
    }

    public function canBulkApprove(): bool
    {
        if ($this->viewMode === 'history') {
            return false;
        }

        return parent::canBulkApprove();
    }

    public function mount(bool $embedded = false): void
    {
        parent::mount($embedded);

        $panel = request()->query('panel');
        if (in_array($panel, ['periods', 'grade-slips', 'history'], true)) {
            $this->openSupportingModule($panel);
        }
    }

    public function openSupportingModule(string $module): void
    {
        abort_unless(in_array($module, ['periods', 'grade-slips', 'history'], true), 404);

        $permissionGroups = [
            'periods' => ['renewal.window.manage'],
            'grade-slips' => ['grade.slips.verify'],
            'history' => ['renewal.requests.review', 'renewal.requests.approve'],
        ];
        $user = auth()->user();
        abort_unless(collect($permissionGroups[$module])->contains(fn (string $permission): bool => $user?->hasEffectivePermission($permission)), 403);

        $this->activeSupportingModule = $module;
        $this->showSupportingModuleModal = true;
    }

    public function closeSupportingModule(): void
    {
        $this->showSupportingModuleModal = false;
        $this->activeSupportingModule = '';
    }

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

    protected function supportsReadiness(): bool
    {
        return true;
    }

    protected function bulkApprovalType(): ?string
    {
        return 'renewal';
    }

    protected function queryPendingItems($termId): Builder
    {
        if ($this->viewMode === 'history') {
            return RenewalRequest::query()
                ->whereIn('status', ['approved', 'rejected'])
                ->when($termId, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
                ->latest('reviewed_at');
        }

        return app(ReviewQueueService::class)->pendingRenewalRequests($termId);
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
            'academicTerm:id,academic_year_start,academic_year_end,semester',
            'scholarshipRuleSet',
            'scholarshipVoucher',
            'renewalDocuments',
        ];
    }

    protected function reviewWith(): array
    {
        return $this->queryWith();
    }

    public function approve(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $item = $this->reviewingItemForAction();

        app(ScholarshipReviewService::class)->approveRenewal(
            $item,
            auth()->user(),
        );

        $this->dispatch('toast', message: $this->approveToastMessage(), type: 'success');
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

        $this->dispatch('toast', message: $this->rejectToastMessage(), type: 'warning');
        $this->closeReview();
    }

    public function closeReview(): void
    {
        parent::closeReview();
    }

    public function openReview(int $id): void
    {
        parent::openReview($id);

        $this->studentChecklist = app(StudentComplianceService::class)
            ->renewalChecklist(
                $this->reviewingItem->user,
                $this->reviewingItem->academic_term_id,
                $this->reviewingItem->scholarshipRuleSet,
            );
    }

    public function verifyDocument(int $documentId): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());
        $item = $this->reviewingItemForAction();
        $document = $item->renewalDocuments()->whereKey($documentId)->first();

        if ($document === null) {
            throw ValidationException::withMessages(['document' => 'This document is not attached to the selected Renewal request.']);
        }

        app(ScholarshipApplicationService::class)->verifyRenewalDocument(
            $document,
            auth()->user(),
            'verified',
        );

        $this->openReview($item->id);
        $this->dispatch('toast', message: 'Renewal document verified.', type: 'success');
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

    protected function approveToastMessage(): string
    {
        return 'Renewal request approved and voucher issued.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Renewal request rejected.';
    }
}
