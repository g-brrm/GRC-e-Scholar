<?php

namespace App\Livewire\ReviewQueues;

use App\Contracts\PrivateDocumentStorage;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipApplicationReadinessService;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipReviewService;
use App\Services\StudentComplianceService;
use App\Support\ReviewPresets;
use Illuminate\Contracts\Encryption\DecryptException;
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

    public bool $overdueOnly = false;

    public bool $showApproveAllReadyModal = false;

    public int $approveAllReadyCount = 0;

    public bool $showRenewalReversalModal = false;

    public ?int $renewalReversalRequestId = null;

    public string $renewalReversalReason = '';

    /** @var array<int, array{id: int, type: string, label: string, status: string, url: string, is_image: bool, available: bool, unavailable_reason: ?string, review_notes: ?string, original_name: ?string}> */
    public array $latestDocuments = [];

    /** @var array<int, array{id: int, type: string, label: string, status: string, url: string, original_name: ?string, created_at: ?string, available: bool}> */
    public array $olderDocuments = [];

    public ?int $activeDocumentId = null;

    public function updatedOverdueOnly(): void
    {
        $this->resetPage();
        $this->clearBulkSelection();
        $this->bulkResult = [];
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['pending', 'history'], true) ? $mode : 'pending';
        $this->clearBulkSelection();
        $this->bulkResult = [];
        $this->resetPage();
    }

    public function setTriageChip(string $chip): void
    {
        if ($this->viewMode === 'history') {
            $this->viewMode = 'pending';
        }

        $this->overdueOnly = $chip === 'overdue';
        $this->readinessFilter = match ($chip) {
            'ready' => 'ready',
            'awaiting_verification' => 'awaiting_verification',
            'incomplete' => 'incomplete',
            default => 'all',
        };
        $this->clearBulkSelection();
        $this->bulkResult = [];
        $this->resetPage();
    }

    public function bulkVerifyDocuments(string $type): void
    {
        $this->ensureAnyPermissionAccess(['scholarship.documents.review', 'renewal.requests.review']);

        if (! in_array($type, ['old_cor', 'gradeslip'], true)) {
            throw ValidationException::withMessages(['bulk' => 'Choose a valid document type to verify.']);
        }

        $ids = collect($this->selectedItemIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            $this->addError('bulk', 'Select at least one Renewal request first.');

            return;
        }

        $actor = auth()->user();
        $appService = app(ScholarshipApplicationService::class);
        $verified = 0;

        RenewalRequest::query()
            ->whereIn('id', $ids->all())
            ->with(['renewalDocuments' => fn ($q) => $q->where('type', $type)->where('status', 'pending')])
            ->chunkById(50, function ($requests) use ($appService, $actor, &$verified): void {
                foreach ($requests as $request) {
                    foreach ($request->renewalDocuments as $doc) {
                        $appService->verifyRenewalDocument($doc, $actor, 'verified');
                        $verified++;
                    }
                }
            }, 'id');

        $label = $this->documentTypeLabel($type);
        $this->clearBulkSelection();
        $this->dispatch(
            'toast',
            message: $verified > 0
                ? "Verified {$verified} pending {$label} document(s)."
                : "No pending {$label} documents found on the selected requests.",
            type: $verified > 0 ? 'success' : 'warning',
        );
    }

    public function canBulkApprove(): bool
    {
        if ($this->viewMode === 'history') {
            return false;
        }

        return parent::canBulkApprove();
    }

    public function prepareRenewalReversal(int $requestId): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->canOverrideScholarshipDecisions(), 403);

        $request = RenewalRequest::query()->findOrFail($requestId);
        if ($request->status !== 'approved') {
            throw ValidationException::withMessages([
                'renewal' => 'Only an approved Renewal request can be reversed.',
            ]);
        }

        $this->resetValidation(['renewalReversalReason', 'renewal']);
        $this->renewalReversalRequestId = $request->id;
        $this->renewalReversalReason = '';
        $this->showRenewalReversalModal = true;
    }

    public function cancelRenewalReversal(): void
    {
        $this->showRenewalReversalModal = false;
        $this->renewalReversalRequestId = null;
        $this->renewalReversalReason = '';
        $this->resetValidation(['renewalReversalReason', 'renewal']);
    }

    public function confirmRenewalReversal(): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->canOverrideScholarshipDecisions(), 403);

        $validated = $this->validate([
            'renewalReversalReason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        abort_if($this->renewalReversalRequestId === null, 404);
        $request = RenewalRequest::query()->findOrFail($this->renewalReversalRequestId);
        $reversed = app(ScholarshipReviewService::class)->reverseRenewal(
            $request,
            $actor,
            $validated['renewalReversalReason'],
        );

        $this->cancelRenewalReversal();
        if ($this->reviewingItemId === $reversed->id) {
            $this->closeReview();
        }
        $this->dispatch('toast', message: 'Renewal approval reversed and recorded.', type: 'success');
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
        $query = $this->viewMode === 'history'
            ? RenewalRequest::query()
                ->whereIn('status', ['approved', 'rejected', 'reversed'])
                ->when($termId, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
                ->latest('reviewed_at')
            : app(ReviewQueueService::class)->pendingRenewalRequests($termId);

        if ($this->overdueOnly && $this->viewMode !== 'history') {
            $cutoff = now()->subDays(ReviewPresets::OVERDUE_DAYS_THRESHOLD);
            $query->where(function (Builder $q) use ($cutoff): void {
                $q->where('submitted_at', '<=', $cutoff)
                    ->orWhere(function (Builder $fallback) use ($cutoff): void {
                        $fallback->whereNull('submitted_at')->where('created_at', '<=', $cutoff);
                    });
            });
        }

        return $query;
    }

    /** @return array<string, string|int|bool|null> */
    protected function readinessCacheContext(): array
    {
        return [
            'view_mode' => $this->viewMode,
            'overdue_only' => $this->overdueOnly,
        ];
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
            'renewalDocuments.versions.studentDocument',
            'overrideDecisions.approver:id,name',
            'aiReviews:id,reviewable_type,reviewable_id,status,recommendation,confidence,summary,reviewed_at',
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
        $this->latestDocuments = [];
        $this->olderDocuments = [];
        $this->activeDocumentId = null;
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
                $this->reviewingItem,
            );

        $this->buildDocumentTabs($this->reviewingItem);
    }

    public function selectDocument(int $documentId): void
    {
        if (collect($this->latestDocuments)->contains('id', $documentId)) {
            $this->activeDocumentId = $documentId;
        }
    }

    public function requestDocumentReupload(int $documentId): void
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
            'rejected',
            ReviewPresets::UNAVAILABLE_FILE_REUPLOAD_REASON,
        );

        $this->closeReview();
        $this->dispatch('toast', message: 'Re-upload requested and student notified.', type: 'warning');
    }

    public function overrideApproveDocument(int $documentId, string $reason): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->canOverrideScholarshipDecisions(), 403);

        $item = $this->reviewingItemForAction();
        $document = $item->renewalDocuments()->whereKey($documentId)->first();

        if ($document === null) {
            throw ValidationException::withMessages(['document' => 'This document is not attached to the selected Renewal request.']);
        }

        app(ScholarshipReviewService::class)->overrideRenewalDocument($document, $actor, $reason);

        $this->openReview($item->id);
        $this->dispatch('toast', message: 'Document verified via override.', type: 'success');
    }

    public function cancelApproveAllReady(): void
    {
        $this->showApproveAllReadyModal = false;
        $this->approveAllReadyCount = 0;
    }

    public function prepareApproveAllReady(): void
    {
        if (! $this->canBulkApprove()) {
            $this->ensureAnyPermissionAccess($this->approvePermissions());
            throw ValidationException::withMessages([
                'bulk' => 'Bulk approval is not available for this workflow or role.',
            ]);
        }

        $readyIds = $this->allReadyFilteredIds();

        if ($readyIds === []) {
            $this->addError('bulk', 'No ready Renewal requests match the current filters.');

            return;
        }

        $this->resetValidation('bulk');
        $this->approveAllReadyCount = count($readyIds);
        $this->showApproveAllReadyModal = $this->approveAllReadyCount > 0;
    }

    public function approveAllReady(): void
    {
        if (! $this->canBulkApprove()) {
            $this->ensureAnyPermissionAccess($this->approvePermissions());
            throw ValidationException::withMessages([
                'bulk' => 'Bulk approval is not available for this workflow or role.',
            ]);
        }

        $readyIds = $this->allReadyFilteredIds();

        if ($readyIds === []) {
            $this->cancelApproveAllReady();
            $this->addError('bulk', 'No ready Renewal requests match the current filters.');

            return;
        }

        $this->selectedItemIds = $readyIds;
        $this->bulkSelectionMode = 'manual';
        $this->showApproveAllReadyModal = false;
        $this->bulkApprove();
    }

    /** @return array<int, int> */
    private function allReadyFilteredIds(): array
    {
        $readinessService = app(ScholarshipApplicationReadinessService::class);
        $chunkSize = max(50, (int) config('scholarship.bulk.readiness_chunk_size', 200));
        $readyIds = [];

        $this->filteredPendingQuery($this->resolveTermId())
            ->with($this->queryWith())
            ->reorder('renewal_requests.id')
            ->chunkById($chunkSize, function ($items) use ($readinessService, &$readyIds): void {
                foreach ($items as $item) {
                    if ($this->isItemBulkReady($item, $readinessService->evaluate($item))) {
                        $readyIds[] = (int) $item->id;
                    }
                }
            }, 'id');

        return $readyIds;
    }

    private function buildDocumentTabs(RenewalRequest $item): void
    {
        $storage = null;
        $storageError = null;

        try {
            $storage = app(PrivateDocumentStorage::class);
        } catch (\Throwable $exception) {
            $storageError = $exception->getMessage();
        }

        $grouped = $item->renewalDocuments
            ->sortByDesc('id')
            ->groupBy('type');

        $latest = [];
        $older = [];

        foreach ($grouped as $type => $docs) {
            $label = $this->documentTypeLabel((string) $type);
            foreach ($docs->values() as $index => $doc) {
                $url = route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $doc->id]);

                if ($index === 0) {
                    [$available, $unavailableReason] = $this->diagnoseDocumentFile($doc, $storage, $storageError);
                    $latest[] = [
                        'id' => (int) $doc->id,
                        'type' => (string) $doc->type,
                        'label' => $label,
                        'status' => (string) $doc->status,
                        'url' => $url,
                        'is_image' => str_starts_with((string) $doc->mime_type, 'image/'),
                        'available' => $available,
                        'unavailable_reason' => $unavailableReason,
                        'review_notes' => $doc->review_notes,
                        'original_name' => $doc->original_name,
                    ];

                    foreach ($doc->versions->sortByDesc('version_number') as $version) {
                        $studentDocument = $version->studentDocument;
                        $available = false;

                        if ($studentDocument !== null && $storage !== null) {
                            try {
                                $available = filled($studentDocument->provider_key)
                                    && $storage->exists($studentDocument->provider_key);
                            } catch (DecryptException) {
                                $available = false;
                            }
                        }

                        $older[] = [
                            'id' => (int) $version->id,
                            'type' => (string) $doc->type,
                            'label' => $label.' · version '.$version->version_number,
                            'status' => (string) $version->status,
                            'url' => $studentDocument === null
                                ? ''
                                : route('scholarship.documents.file', [
                                    'type' => 'student-document',
                                    'document' => $studentDocument->id,
                                ]),
                            'original_name' => $studentDocument?->original_name,
                            'created_at' => $version->created_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A'),
                            'available' => $available,
                        ];
                    }
                } else {
                    $older[] = [
                        'id' => (int) $doc->id,
                        'type' => (string) $doc->type,
                        'label' => $label,
                        'status' => (string) $doc->status,
                        'url' => $url,
                        'original_name' => $doc->original_name,
                        'created_at' => $doc->created_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A'),
                        'available' => true,
                    ];
                }
            }
        }

        $this->latestDocuments = $latest;
        $this->olderDocuments = $older;

        $firstPending = collect($latest)->firstWhere('status', 'pending');
        $this->activeDocumentId = $firstPending['id'] ?? ($latest[0]['id'] ?? null);
    }

    /**
     * @return array{0: bool, 1: ?string}
     */
    private function diagnoseDocumentFile(
        RenewalDocument $document,
        ?PrivateDocumentStorage $storage,
        ?string $storageError,
    ): array {
        try {
            $providerKey = $document->provider_key;
        } catch (DecryptException) {
            return [false, 'Document preview unavailable (file key mismatch or corrupted record).'];
        }

        if (blank($providerKey)) {
            return [false, 'No file key is recorded for this document.'];
        }

        if ($storage === null) {
            return [false, $storageError ?: 'Private document storage is not configured.'];
        }

        try {
            if (! $storage->exists((string) $providerKey)) {
                return [false, 'The stored document file could not be found in private storage.'];
            }
        } catch (\Throwable $exception) {
            return [false, 'Unable to verify private document: '.$exception->getMessage()];
        }

        return [true, null];
    }

    private function documentTypeLabel(string $type): string
    {
        return match ($type) {
            'old_cor' => 'Old COR',
            'gradeslip' => 'Gradeslip',
            'id_photo' => 'ID Photo',
            default => (string) str($type)->replace('_', ' ')->title(),
        };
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

        $this->closeReview();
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
