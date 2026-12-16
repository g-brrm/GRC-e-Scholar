<?php

namespace App\Livewire\ReviewQueues;

use App\Models\RenewalRequest;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipReviewService;
use App\Services\StudentComplianceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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
        $this->bulkResult = [];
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

        if ($this->viewMode === 'history') {
            throw ValidationException::withMessages([
                'application' => 'Cannot approve a renewal request from history view.',
            ]);
        }

        $item = $this->reviewingItemForAction();
        $this->approveRenewalWithDocumentAutoVerify($item);

        $this->dispatch('toast', message: $this->approveToastMessage(), type: 'success');
        $this->closeReview();
    }

    public function approveAndNext(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());

        if ($this->viewMode === 'history') {
            throw ValidationException::withMessages([
                'application' => 'Cannot approve a renewal request from history view.',
            ]);
        }

        $item = $this->reviewingItemForAction();
        $this->approveRenewalWithDocumentAutoVerify($item);

        $nextId = $this->filteredPendingQuery($this->resolveTermId())
            ->whereKeyNot($item->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('id');

        if ($nextId !== null) {
            $this->openReview((int) $nextId);
            $this->dispatch('toast', message: 'Renewal approved. Loaded next pending request.', type: 'success');

            return;
        }

        $this->closeReview();
        $this->dispatch('toast', message: 'Renewal approved. No more pending requests in this view.', type: 'success');
    }

    public function quickApprove(int $id): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());

        if ($this->viewMode === 'history') {
            throw ValidationException::withMessages([
                'application' => 'Cannot approve a renewal request from history view.',
            ]);
        }

        $item = $this->queryPendingItems($this->resolveTermId())
            ->with($this->reviewWith())
            ->findOrFail($id);

        $this->approveRenewalWithDocumentAutoVerify($item);
        $this->dispatch('toast', message: $this->approveToastMessage(), type: 'success');
    }

    public function verifyAllAndApprove(): void
    {
        $this->approve();
    }

    protected function canAutoVerifyDocuments(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->hasEffectivePermission('renewal.requests.approve')
            && $user->hasEffectivePermission('scholarship.documents.review');
    }

    protected function approveRenewalWithDocumentAutoVerify(RenewalRequest $item): void
    {
        $actor = auth()->user();
        $item->loadMissing('renewalDocuments');

        $hasRejectedDocument = $item->renewalDocuments
            ->contains(fn ($document): bool => $document->status === 'rejected');

        if ($hasRejectedDocument) {
            throw ValidationException::withMessages([
                'application' => 'This renewal request has a rejected document and cannot be auto-approved.',
            ]);
        }

        $pendingDocuments = $item->renewalDocuments
            ->filter(fn ($document): bool => $document->status === 'pending');

        if ($pendingDocuments->isNotEmpty() && ! $actor?->hasEffectivePermission('scholarship.documents.review')) {
            abort(403);
        }

        DB::transaction(function () use ($item, $actor, $pendingDocuments): void {
            if ($pendingDocuments->isNotEmpty()) {
                $applicationService = app(ScholarshipApplicationService::class);
                foreach ($pendingDocuments as $document) {
                    $applicationService->verifyRenewalDocument($document, $actor, 'verified');
                }
            }

            app(ScholarshipReviewService::class)->approveRenewal(
                $item->fresh(),
                $actor,
            );
        });
    }

    protected function allowedBulkReadinessFilters(): array
    {
        return $this->canAutoVerifyDocuments()
            ? ['all', 'ready', 'awaiting_verification']
            : ['all', 'ready'];
    }

    public function isItemBulkReady(Model $item, array $readiness): bool
    {
        if (($readiness['state'] ?? null) === 'ready') {
            return true;
        }

        if (! $item instanceof RenewalRequest || ! $this->canAutoVerifyDocuments()) {
            return false;
        }

        return $this->isAwaitingOnlyPendingDocuments($item, $readiness);
    }

    /**
     * @param  array<string, mixed>  $readiness
     */
    private function isAwaitingOnlyPendingDocuments(RenewalRequest $item, array $readiness): bool
    {
        if (($readiness['state'] ?? null) !== 'awaiting_verification') {
            return false;
        }

        if (($readiness['snapshot_integrity'] ?? null) !== 'valid') {
            return false;
        }

        if (($readiness['current_snapshot']['policy_pending'] ?? true) === true) {
            return false;
        }

        $item->loadMissing('renewalDocuments');

        if ($item->renewalDocuments->contains(fn ($document): bool => $document->status === 'rejected')) {
            return false;
        }

        foreach ($readiness['requirements'] ?? [] as $requirement) {
            if ($requirement['isComplete'] ?? false) {
                continue;
            }

            $key = $requirement['key'] ?? '';
            if (! in_array($key, ['grade_slip', 'old_cor'], true)) {
                return false;
            }

            $docType = $key === 'old_cor' ? 'old_cor' : 'gradeslip';
            $hasPendingDoc = $item->renewalDocuments->contains(
                fn ($document): bool => $document->type === $docType && $document->status === 'pending',
            );

            if (! $hasPendingDoc) {
                return false;
            }
        }

        return true;
    }

    protected function runBulkApprovalBatch(array $readyIds): array
    {
        if (! $this->canAutoVerifyDocuments()) {
            return parent::runBulkApprovalBatch($readyIds);
        }

        $items = RenewalRequest::query()
            ->with(['user', 'renewalDocuments'])
            ->whereIn('id', $readyIds)
            ->get()
            ->keyBy('id');

        $approved = [];
        $skipped = [];

        foreach ($readyIds as $id) {
            $item = $items->get($id);
            $student = $item?->user?->name ?? "Record #{$id}";

            if ($item === null) {
                $reason = 'The selected record no longer exists.';
                $skipped[] = ['id' => $id, 'student' => $student, 'reason' => $reason];
                $this->recordBulkSkipAudit(null, $id, $reason);

                continue;
            }

            try {
                $this->approveRenewalWithDocumentAutoVerify($item);
                $approved[] = [
                    'id' => (int) $item->getKey(),
                    'student' => $student,
                ];
            } catch (ValidationException $exception) {
                $reason = (string) (collect($exception->errors())->flatten()->first()
                    ?? 'The record failed the final approval checks.');
                $skipped[] = [
                    'id' => $id,
                    'student' => $student,
                    'reason' => $reason,
                ];
                $this->recordBulkSkipAudit($item, $id, $reason);
            }
        }

        return [
            'requested' => count($readyIds),
            'approved' => $approved,
            'skipped' => $skipped,
        ];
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
        $this->ensureAnyPermissionAccess(['scholarship.documents.review', 'renewal.requests.review']);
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

    public function rejectDocument(int $documentId, string $reason): void
    {
        $this->ensureAnyPermissionAccess(['scholarship.documents.review', 'renewal.requests.review']);
        $reason = trim($reason);

        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['document' => 'Provide a short reason (at least 3 characters) to reject this document.']);
        }

        $item = $this->reviewingItemForAction();
        $document = $item->renewalDocuments()->whereKey($documentId)->first();

        if ($document === null) {
            throw ValidationException::withMessages(['document' => 'This document is not attached to the selected Renewal request.']);
        }

        app(ScholarshipApplicationService::class)->verifyRenewalDocument(
            $document,
            auth()->user(),
            'rejected',
            $reason,
        );

        $this->openReview($item->id);
        $this->dispatch('toast', message: 'Renewal document marked rejected.', type: 'warning');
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
