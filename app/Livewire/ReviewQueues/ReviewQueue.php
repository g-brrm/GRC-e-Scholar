<?php

namespace App\Livewire\ReviewQueues;

use App\Events\RenewalRejected;
use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\ScholarshipBulkRun;
use App\Models\StudentDutyAssignment;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ScholarshipApplicationReadinessService;
use App\Services\ScholarshipBulkApprovalDispatcher;
use App\Services\ScholarshipReviewService;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

abstract class ReviewQueue extends Component
{
    private const BULK_APPROVAL_CHUNK_SIZE = 25;

    use EnsuresSuperAdminAccess, HandlesFilterDropdowns, WithPagination;

    /** Rendered inside a parent module: hide the standalone breadcrumb and title. */
    public bool $embedded = false;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $readinessFilter = 'all';

    public string $termFilter = 'current';

    public int $perPage = 15;

    public bool $showReviewModal = false;

    public bool $showBulkApprovalModal = false;

    public bool $showSimpleBulkApproveModal = false;

    public bool $showBulkRejectModal = false;

    public string $bulkRejectionReason = '';

    public bool $selectPage = false;

    /** @var array<int, int|string> */
    public array $selectedItemIds = [];

    /** @var array{requested?: int, processed?: int, pending?: int, approved?: array<int, array<string, mixed>>, skipped?: array<int, array<string, mixed>>} */
    public array $bulkResult = [];

    public bool $bulkApprovalInProgress = false;

    /** @var array<int, int> */
    public array $bulkPendingIds = [];

    public string $bulkSelectionMode = 'manual';

    public ?int $bulkSelectionCursor = null;

    public int $bulkSelectionTotal = 0;

    public ?int $activeBulkRunId = null;

    public ?int $reviewingItemId = null;

    public mixed $reviewingItem = null;

    /**
     * Read-only context for the selected Updating or Renewal application.
     *
     * @var array<string, mixed>
     */
    public array $reviewEvidence = [];

    public string $action = '';

    public string $rejectionReason = '';

    public string $voucher = '';

    public string $controlNumber = '';

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->ensureAnyPermissionAccess($this->accessPermissions());

        $termFilter = request()->query('termFilter');

        if (in_array($termFilter, ['current', 'all', 'none'], true)) {
            $this->termFilter = $termFilter;
        } elseif (is_string($termFilter) && ctype_digit($termFilter)
            && AcademicTerm::query()->whereKey((int) $termFilter)->exists()) {
            $this->termFilter = $termFilter;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->resetBulkScopeAfterFilterChange();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
        $this->resetBulkScopeAfterFilterChange();
    }

    public function updatedReadinessFilter(): void
    {
        $this->resetPage();
        $this->resetBulkScopeAfterFilterChange();
    }

    public function updatedTermFilter(): void
    {
        $this->resetPage();
        $this->resetBulkScopeAfterFilterChange();
    }

    public function updatedSelectPage(bool $selected): void
    {
        $this->bulkSelectionMode = 'manual';
        $this->bulkSelectionCursor = null;
        $this->bulkSelectionTotal = 0;

        if (! $selected) {
            $this->selectedItemIds = [];

            return;
        }

        if ($this->supportsSimpleBulkActions()) {
            $pageItems = $this->filteredPendingQuery($this->resolveTermId())
                ->paginate($this->perPage)
                ->getCollection();

            $statusField = $this->statusField();
            if ($statusField !== null) {
                $pageItems = $pageItems->where($statusField, 'pending');
            }

            $this->selectedItemIds = $pageItems
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            return;
        }

        if (! $this->canBulkApprove()) {
            $this->selectedItemIds = [];

            return;
        }

        $this->selectedItemIds = $this->readyIdsForCurrentPage();
    }

    public function updatedSelectedItemIds(): void
    {
        if ($this->bulkSelectionMode !== 'filtered') {
            return;
        }

        $this->bulkSelectionMode = 'manual';
        $this->bulkSelectionCursor = null;
        $this->bulkSelectionTotal = 0;
    }

    private function filteredBulkSelectionCount(): int
    {
        if ($this->readinessFilter === 'all') {
            return $this->filteredPendingQuery($this->resolveTermId())->count();
        }

        return $this->scopedReadiness()[0]->count();
    }

    public function selectAllFiltered(): void
    {
        if (! $this->canBulkApprove()) {
            $this->ensureAnyPermissionAccess($this->approvePermissions());
            throw ValidationException::withMessages([
                'bulk' => 'Bulk approval is not available for this workflow or role.',
            ]);
        }

        if (! in_array($this->readinessFilter, $this->allowedBulkReadinessFilters(), true)) {
            throw ValidationException::withMessages([
                'bulk' => 'Choose All readiness or Ready before selecting applications for approval.',
            ]);
        }

        $total = $this->filteredBulkSelectionCount();

        if ($total === 0) {
            $this->selectedItemIds = [];
            $this->bulkSelectionMode = 'manual';
            $this->bulkSelectionCursor = null;
            $this->bulkSelectionTotal = 0;
            $this->addError('bulk', 'No pending applications match the current filters.');

            return;
        }

        $this->selectedItemIds = [];
        $this->bulkPendingIds = [];
        $this->bulkResult = [];
        $this->bulkSelectionMode = 'filtered';
        $this->bulkSelectionCursor = null;
        $this->bulkSelectionTotal = $total;
        $this->selectPage = false;
        $this->resetValidation('bulk');
    }

    public function prepareBulkApproval(): void
    {
        if (! $this->canBulkApprove()) {
            $this->ensureAnyPermissionAccess($this->approvePermissions());
            throw ValidationException::withMessages([
                'bulk' => 'Bulk approval is not available for this workflow or role.',
            ]);
        }

        if ($this->selectedItemIds === [] && $this->bulkSelectionMode !== 'filtered') {
            $this->addError('bulk', 'Select at least one ready application.');

            return;
        }

        $this->bulkApprovalInProgress = false;
        $this->bulkPendingIds = [];
        $this->bulkResult = [];
        $this->resetValidation('bulk');
        $this->showBulkApprovalModal = true;
    }

    public function cancelBulkApproval(): void
    {
        $this->showBulkApprovalModal = false;
        $this->resetValidation('bulk');
    }

    public function confirmBulkReject(): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());

        if ($this->selectedItemIds === []) {
            $this->addError('bulk', 'Select at least one pending application to reject.');

            return;
        }

        $this->bulkRejectionReason = '';
        $this->resetValidation(['bulk', 'bulkRejectionReason']);
        $this->showBulkRejectModal = true;
    }

    public function cancelBulkReject(): void
    {
        $this->showBulkRejectModal = false;
        $this->bulkRejectionReason = '';
        $this->resetValidation('bulkRejectionReason');
    }

    public function proceedBulkReject(): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());

        $validated = $this->validate([
            'bulkRejectionReason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $ids = collect($this->selectedItemIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            $this->cancelBulkReject();
            $this->addError('bulk', 'Select at least one pending application to reject.');

            return;
        }

        $items = $this->filteredPendingQuery($this->resolveTermId())
            ->whereKey($ids->all())
            ->with($this->queryWith())
            ->get();

        if ($items->isEmpty()) {
            $this->cancelBulkReject();
            $this->addError('bulk', 'No pending applications matched your selection.');

            return;
        }

        $this->rejectionReason = trim($validated['bulkRejectionReason']);
        $reviewService = app(ScholarshipReviewService::class);
        $actor = auth()->user();

        $rejectedCount = 0;
        foreach ($items as $item) {
            if ($item instanceof UpdatingApplication || $item instanceof RenewalRequest) {
                $reviewService->reject($item, $actor, $this->rejectionReason);
            } else {
                DB::transaction(function () use ($item): void {
                    $data = $this->rejectUpdateData($item);
                    $this->updatePendingItem($item, $data);
                    app(SecurityAuditService::class)->recordRequired(
                        'scholarship',
                        'requirement_rejected',
                        auth()->user(),
                        $item,
                        ['reason' => $this->rejectionReason, 'bulk' => true],
                    );
                });
            }
            $rejectedCount++;
        }

        $this->rejectionReason = '';
        $this->cancelBulkReject();
        $this->clearBulkSelection();
        $this->dispatch('toast', message: "{$rejectedCount} application(s) rejected.", type: 'success');
    }

    public function clearBulkSelection(): void
    {
        $this->selectPage = false;
        $this->selectedItemIds = [];
        $this->bulkPendingIds = [];
        $this->bulkApprovalInProgress = false;
        $this->bulkSelectionMode = 'manual';
        $this->bulkSelectionCursor = null;
        $this->bulkSelectionTotal = 0;
    }

    private function resetBulkScopeAfterFilterChange(): void
    {
        $this->clearBulkSelection();
        $this->bulkResult = [];
    }

    public function bulkApprove(): void
    {
        if (! $this->canBulkApprove()) {
            $this->ensureAnyPermissionAccess($this->approvePermissions());
            throw ValidationException::withMessages([
                'bulk' => 'Bulk approval is not available for this workflow or role.',
            ]);
        }

        if ($this->bulkSelectionMode === 'filtered') {
            $this->bulkApproveFiltered();

            return;
        }

        if (! $this->bulkApprovalInProgress) {
            $this->validate([
                'selectedItemIds' => ['array'],
                'selectedItemIds.*' => ['integer', 'min:1'],
            ]);

            $selectedIds = collect($this->selectedItemIds)
                ->map(fn (int|string $id): int => (int) $id)
                ->unique()
                ->values();

            if ($selectedIds->isEmpty()) {
                $this->addError('bulk', 'Select at least one ready application.');

                return;
            }

            if ($selectedIds->count() > (int) config('scholarship.bulk.sync_threshold', 50)) {
                $dispatch = $this->dispatchBulkApproval($selectedIds->all());

                if ($dispatch['mode'] === 'queued' && $dispatch['bulk_run'] !== null) {
                    $this->activeBulkRunId = (int) $dispatch['bulk_run']->id;
                    $this->showBulkApprovalModal = false;
                    $this->clearBulkSelection();
                    $this->dispatch('toast', message: "Queued {$dispatch['requested']} records for background approval.", type: 'success');

                    return;
                }

                $this->bulkResult = [
                    'requested' => $dispatch['requested'],
                    'processed' => count($dispatch['approved']) + count($dispatch['skipped']),
                    'pending' => 0,
                    'approved' => $dispatch['approved'],
                    'skipped' => $dispatch['skipped'],
                ];
                $this->clearBulkSelection();
                $this->dispatch(
                    'toast',
                    message: count($dispatch['approved']).' approved, '.count($dispatch['skipped']).' skipped.',
                    type: $dispatch['skipped'] !== [] ? 'warning' : 'success',
                );

                return;
            }

            $this->bulkPendingIds = $selectedIds->all();
            $this->bulkResult = [
                'requested' => $selectedIds->count(),
                'processed' => 0,
                'pending' => $selectedIds->count(),
                'approved' => [],
                'skipped' => [],
            ];
            $this->bulkApprovalInProgress = true;
        }

        $selectedIds = collect($this->bulkPendingIds);
        $chunkIds = $selectedIds->take(self::BULK_APPROVAL_CHUNK_SIZE)->values();
        $this->bulkPendingIds = $selectedIds->slice($chunkIds->count())->values()->all();
        [$scopedItems, $readinessById] = $this->scopedReadinessForIds($chunkIds);
        $readyIds = [];
        $skipped = [];

        foreach ($chunkIds as $id) {
            $item = $scopedItems->firstWhere('id', $id);

            if ($item === null) {
                $reason = 'The selected record is outside the current filtered result set.';
                $skipped[] = ['id' => $id, 'student' => "Record #{$id}", 'reason' => $reason];
                $this->recordBulkSkipAudit(null, $id, $reason);

                continue;
            }

            $readiness = $readinessById[$id] ?? [];

            if (! $this->isItemBulkReady($item, $readiness)) {
                $reason = (string) ($readiness['blocking_reasons'][0] ?? 'The application is not ready for approval.');
                $skipped[] = [
                    'id' => $id,
                    'student' => $item->user?->name ?? "Record #{$id}",
                    'reason' => $reason,
                ];
                $this->recordBulkSkipAudit($item, $id, $reason);

                continue;
            }

            $readyIds[] = $id;
        }

        if ($readyIds !== []) {
            $result = $this->runBulkApprovalBatch($readyIds);
            $approved = $result['approved'];
            $skipped = [...$skipped, ...$result['skipped']];
        } else {
            $approved = [];
        }

        $this->bulkResult['approved'] = [
            ...($this->bulkResult['approved'] ?? []),
            ...$approved,
        ];
        $this->bulkResult['skipped'] = [
            ...($this->bulkResult['skipped'] ?? []),
            ...$skipped,
        ];
        $this->bulkResult['processed'] = (int) ($this->bulkResult['requested'] ?? 0)
            - count($this->bulkPendingIds);
        $this->bulkResult['pending'] = count($this->bulkPendingIds);
        $this->showBulkApprovalModal = false;

        if ($this->bulkPendingIds !== []) {
            $this->dispatch(
                'toast',
                message: $this->bulkResult['processed'].' of '.$this->bulkResult['requested'].' processed. Continue when ready.',
                type: 'success',
            );

            return;
        }

        $approvedCount = count($this->bulkResult['approved'] ?? []);
        $skippedCount = count($this->bulkResult['skipped'] ?? []);
        $this->bulkApprovalInProgress = false;
        $this->clearBulkSelection();
        $this->dispatch(
            'toast',
            message: $approvedCount.' approved, '.$skippedCount.' skipped.',
            type: $skippedCount > 0 ? 'warning' : 'success',
        );
    }

    private function bulkApproveFiltered(): void
    {
        $syncThreshold = max(1, (int) config('scholarship.bulk.sync_threshold', 50));

        if (! $this->bulkApprovalInProgress && $this->bulkSelectionTotal > $syncThreshold) {
            $readyIds = $this->readyIdsForFilteredScope();

            if ($readyIds === []) {
                $this->clearBulkSelection();
                $this->addError('bulk', 'No ready applications match the current filters.');

                return;
            }

            $dispatch = $this->dispatchBulkApproval($readyIds, forceAsync: true);

            if ($dispatch['mode'] === 'queued' && $dispatch['bulk_run'] !== null) {
                $this->activeBulkRunId = (int) $dispatch['bulk_run']->id;
                $this->showBulkApprovalModal = false;
                $this->clearBulkSelection();
                $this->dispatch(
                    'toast',
                    message: "Queued {$dispatch['requested']} ready records for background approval.",
                    type: 'success',
                );

                return;
            }
        }

        $modelClass = $this->modelClass();
        $table = (new $modelClass)->getTable();

        if (! $this->bulkApprovalInProgress) {
            $this->bulkPendingIds = [];
            $this->bulkResult = [
                'requested' => $this->bulkSelectionTotal,
                'processed' => 0,
                'pending' => $this->bulkSelectionTotal,
                'approved' => [],
                'skipped' => [],
            ];
            $this->bulkApprovalInProgress = true;
        }

        if ($this->readinessFilter === 'all') {
            $items = $this->filteredPendingQuery($this->resolveTermId())
                ->when(
                    $this->bulkSelectionCursor !== null,
                    fn (Builder $query): Builder => $query->where(
                        $table.'.id',
                        '>',
                        $this->bulkSelectionCursor,
                    ),
                )
                ->with($this->queryWith())
                ->reorder($table.'.id')
                ->limit(self::BULK_APPROVAL_CHUNK_SIZE)
                ->get();
        } else {
            [$filteredItems] = $this->scopedReadiness();
            $items = $filteredItems
                ->filter(fn (Model $item): bool => $this->bulkSelectionCursor === null
                    || (int) $item->getKey() > $this->bulkSelectionCursor)
                ->sortBy(fn (Model $item): int => (int) $item->getKey())
                ->take(self::BULK_APPROVAL_CHUNK_SIZE)
                ->values();
        }

        if ($items->isEmpty()) {
            $this->finishFilteredBulkApproval();

            return;
        }

        $this->bulkSelectionCursor = (int) $items->last()->getKey();
        $readinessService = app(ScholarshipApplicationReadinessService::class);
        $readyIds = $items
            ->filter(fn (Model $item): bool => $this->isItemBulkReady($item, $readinessService->evaluate($item)))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        if ($readyIds !== []) {
            $result = $this->runBulkApprovalBatch($readyIds);

            $this->bulkResult['approved'] = [
                ...($this->bulkResult['approved'] ?? []),
                ...$result['approved'],
            ];
            $this->bulkResult['skipped'] = [
                ...($this->bulkResult['skipped'] ?? []),
                ...$result['skipped'],
            ];
        }

        $this->bulkResult['processed'] = (int) ($this->bulkResult['processed'] ?? 0) + $items->count();
        $remaining = $this->readinessFilter === 'all'
            ? $this->filteredPendingQuery($this->resolveTermId())
                ->where(
                    $table.'.id',
                    '>',
                    $this->bulkSelectionCursor,
                )
                ->count()
            : $this->scopedReadiness()[0]
                ->filter(fn (Model $item): bool => (int) $item->getKey() > (int) $this->bulkSelectionCursor)
                ->count();
        $this->bulkResult['pending'] = $remaining;

        if ($remaining > 0) {
            $this->showBulkApprovalModal = false;
            $this->dispatch(
                'toast',
                message: $this->bulkResult['processed'].' of '.$this->bulkResult['requested'].' filtered records scanned. Continue when ready.',
                type: 'success',
            );

            return;
        }

        $this->finishFilteredBulkApproval();
    }

    private function finishFilteredBulkApproval(): void
    {
        $approvedCount = count($this->bulkResult['approved'] ?? []);
        $skippedCount = count($this->bulkResult['skipped'] ?? []);
        $this->bulkApprovalInProgress = false;
        $this->showBulkApprovalModal = false;
        $this->clearBulkSelection();

        if ($approvedCount === 0 && $skippedCount === 0) {
            $this->addError('bulk', 'No ready applications match the current filters.');

            return;
        }

        $this->dispatch(
            'toast',
            message: $approvedCount.' approved, '.$skippedCount.' skipped.',
            type: $skippedCount > 0 ? 'warning' : 'success',
        );
    }

    public function render(): View
    {
        $this->ensureAnyPermissionAccess($this->accessPermissions());

        $termId = $this->resolveTermId();
        $query = $this->filteredPendingQuery($termId);
        $readinessService = $this->supportsReadiness()
            ? app(ScholarshipApplicationReadinessService::class)
            : null;

        if (! $this->supportsReadiness() || $this->readinessFilter === 'all') {
            $items = $query->orderByDesc('created_at')->paginate($this->perPage);
            $readinessById = $readinessService === null
                ? []
                : $items->getCollection()
                    ->mapWithKeys(fn (Model $item): array => [
                        (int) $item->getKey() => $readinessService->evaluate($item),
                    ])
                    ->all();
        } else {
            [$filteredItems, $readinessById] = $this->scopedReadiness();
            $items = new LengthAwarePaginator(
                $filteredItems->forPage($this->getPage(), $this->perPage)->values(),
                $filteredItems->count(),
                $this->perPage,
                $this->getPage(),
                ['path' => request()->url()],
            );
        }

        $readyCount = collect($readinessById)->where('state', 'ready')->count();
        $attentionCount = collect($readinessById)->where('state', '!=', 'ready')->count();
        $activeBulkRun = $this->resolveActiveBulkRun();

        return view($this->queueView(), [
            'items' => $items,
            'activeBulkRun' => $activeBulkRun,
            'queueStats' => [
                'total' => $items->total(),
                'ready' => $readyCount,
                'attention' => $attentionCount,
            ],
            'currentTerm' => AcademicTerm::find($termId),
            'maximumGwa' => app(StudentComplianceService::class)->maximumGwa(),
            'readinessById' => $readinessById,
            'readinessOptions' => [
                'all' => 'All readiness',
                'ready' => 'Ready',
                'needs_attention' => 'Needs attention',
                'awaiting_verification' => 'Awaiting verification',
                'incomplete' => 'Incomplete',
            ],
        ]);
    }

    protected function resolveActiveBulkRun(): ?ScholarshipBulkRun
    {
        if ($this->activeBulkRunId !== null) {
            return ScholarshipBulkRun::query()->find($this->activeBulkRunId);
        }

        $workflow = $this->bulkApprovalType();
        if ($workflow === null) {
            return null;
        }

        return ScholarshipBulkRun::query()
            ->where('workflow', $workflow)
            ->whereIn('status', ['queued', 'processing'])
            ->latest('id')
            ->first();
    }

    public function openReview(int $id): void
    {
        $this->ensureAnyPermissionAccess($this->accessPermissions());

        $this->reviewingItem = $this->queryPendingItems($this->resolveTermId())
            ->with($this->reviewWith())
            ->findOrFail($id);
        $this->reviewingItemId = $id;
        $this->reviewEvidence = $this->buildReviewEvidence($this->reviewingItem);
        if ($this->supportsReadiness()) {
            $this->reviewEvidence['readiness'] = app(ScholarshipApplicationReadinessService::class)
                ->evaluate($this->reviewingItem);
        }
        $this->showReviewModal = true;
    }

    public function closeReview(): void
    {
        $this->reset([
            'showReviewModal',
            'reviewingItemId',
            'reviewingItem',
            'reviewEvidence',
            'action',
            'rejectionReason',
            'voucher',
            'controlNumber',
        ]);
        $this->resetValidation();
    }

    public function quickApprove(int $id): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $this->openReview($id);
        $this->approve();
    }

    public function approve(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $item = $this->reviewingItemForAction();

        if ($extraRules = $this->extraFieldRules()) {
            $this->validate($extraRules);
        }

        if ($item instanceof RenewalRequest) {
            $item->loadMissing(['user', 'scholarshipRuleSet']);

            if (! app(StudentComplianceService::class)->renewalRequirementsComplete(
                $item->user,
                $item->academic_term_id,
                $item->scholarshipRuleSet,
            )) {
                throw ValidationException::withMessages([
                    'reviewingItemId' => 'Renewal requirements are no longer complete.',
                ]);
            }
        }

        DB::transaction(function () use ($item): void {
            if ($item instanceof GratisHour) {
                $this->ensureGratisHourMatchesAssignment($item);
            }

            $this->updatePendingItem($item, $this->approveUpdateData($item));
            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $item instanceof RenewalRequest ? 'renewal_approved' : 'requirement_approved',
                auth()->user(),
                $item,
            );
        });
        $this->dispatch('toast', message: $this->approveToastMessage(), type: 'success');
        $this->closeReview();
    }

    public function prepareRejection(): void
    {
        $this->action = 'reject';
    }

    public function cancelAction(): void
    {
        $this->reset(['action', 'rejectionReason']);
    }

    public function reject(): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());
        $item = $this->reviewingItemForAction();
        $requirement = $this->rejectReasonRequirement();
        if ($requirement === 'required') {
            $this->validate(['rejectionReason' => 'required|string|max:1000']);
        }
        $data = $this->rejectUpdateData($item);
        DB::transaction(function () use ($item, $data): void {
            $this->updatePendingItem($item, $data);
            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $item instanceof RenewalRequest ? 'renewal_rejected' : 'requirement_rejected',
                auth()->user(),
                $item,
                ['reason' => $this->rejectionReason],
            );
        });

        if ($item instanceof RenewalRequest) {
            $item->loadMissing('user');
            event(new RenewalRejected($item, $item->user, $this->rejectionReason));
        }

        $this->dispatch('toast', message: $this->rejectToastMessage(), type: 'warning');
        $this->closeReview();
    }

    protected function reviewingItemForAction(): Model
    {
        if ($this->reviewingItemId === null) {
            throw ValidationException::withMessages([
                'reviewingItemId' => 'Select a pending record before taking action.',
            ]);
        }

        $item = $this->queryPendingItems($this->resolveTermId())->find($this->reviewingItemId);

        if (! $item instanceof Model) {
            throw ValidationException::withMessages([
                'reviewingItemId' => 'This record is no longer pending or is outside your access scope.',
            ]);
        }

        $this->reviewingItem = $item;

        return $item;
    }

    /**
     * Apply a review decision only while the record remains pending.
     *
     * @param  array<string, mixed>  $data
     */
    protected function updatePendingItem(Model $item, array $data): void
    {
        $updated = $this->queryPendingItems($this->resolveTermId())
            ->whereKey($item->getKey())
            ->update($data);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'reviewingItemId' => 'This record has already been finalized.',
            ]);
        }
    }

    private function ensureGratisHourMatchesAssignment(GratisHour $entry): void
    {
        $assignment = StudentDutyAssignment::query()
            ->where('student_id', $entry->user_id)
            ->where('academic_term_id', $entry->academic_term_id)
            ->lockForUpdate()
            ->first();

        if ($assignment === null
            || (int) $entry->student_duty_assignment_id !== (int) $assignment->id
            || $entry->duty_type !== $assignment->hourEntryType()) {
            throw ValidationException::withMessages([
                'reviewingItemId' => 'This record does not match the student’s assigned duty track and cannot be approved.',
            ]);
        }
    }

    protected function resolveTermId(): ?int
    {
        if ($this->termFilter === 'none') {
            return -1;
        }
        if ($this->termFilter === 'current') {
            return AcademicTerm::activeId();
        }
        if ($this->termFilter === 'all') {
            return null;
        }

        return (int) $this->termFilter;
    }

    // ---- HOOKS (overridable by subclasses) ----

    abstract protected function queueTitle(): string;

    abstract protected function accessPermissions(): array;

    abstract protected function queryPendingItems(?int $termId): Builder;

    abstract protected function modelClass(): string;

    abstract protected function approveUpdateData($item): array;

    protected function supportsReadiness(): bool
    {
        return false;
    }

    protected function bulkApprovalType(): ?string
    {
        return null;
    }

    public function canApprove(): bool
    {
        return $this->canAccessAnyPermission($this->approvePermissions());
    }

    public function canBulkApprove(): bool
    {
        if (! $this->supportsReadiness() || $this->bulkApprovalType() === null) {
            return false;
        }

        if (! $this->canAccessAnyPermission($this->approvePermissions())) {
            return false;
        }

        return true;
    }

    // ---- Default hooks ----

    protected function queueDescription(): string
    {
        return '';
    }

    protected function queueView(): string
    {
        return 'livewire.review-queues.'.Str::kebab(class_basename(static::class));
    }

    /**
     * @return array<int, string>
     */
    protected function filterDropdownProperties(): array
    {
        return ['statusFilter', 'readinessFilter', 'termFilter'];
    }

    protected function filteredPendingQuery(?int $termId): Builder
    {
        $query = $this->queryPendingItems($termId);
        $query->with($this->queryWith());

        if ($this->search) {
            $query->whereHas('user', function (Builder $q): void {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('user_code', 'like', "%{$this->search}%");
            });
        }

        if ($this->hasStatusFilter() && $this->statusFilter !== 'all') {
            $query->where($this->statusField(), $this->statusFilter);
        }

        return $query;
    }

    /**
     * @return array{0: Collection<int, Model>, 1: array<int, array<string, mixed>>}
     */
    private function scopedReadiness(): array
    {
        $query = $this->filteredPendingQuery($this->resolveTermId())->orderByDesc('created_at');

        if ($this->readinessFilter === 'all') {
            $items = $query->paginate($this->perPage)->getCollection();
            $readinessService = app(ScholarshipApplicationReadinessService::class);
            $readinessById = $items
                ->mapWithKeys(fn (Model $item): array => [
                    (int) $item->getKey() => $readinessService->evaluate($item),
                ])
                ->all();

            return [$items, $readinessById];
        }

        $items = $query->with($this->queryWith())->get();
        $itemSignature = $items
            ->map(fn (Model $item): array => [
                (int) $item->getKey(),
                $item->updated_at?->getTimestamp(),
                (string) $item->getAttribute($this->statusField() ?? 'status'),
            ])
            ->values()
            ->all();
        $cacheKey = 'scholarship-review-readiness:'.hash('sha256', json_encode([
            static::class,
            auth()->id(),
            $this->resolveTermId(),
            $this->statusFilter,
            $this->readinessFilter,
            $this->search,
            $this->readinessCacheContext(),
            $itemSignature,
        ], JSON_THROW_ON_ERROR));
        $readinessById = Cache::remember($cacheKey, now()->addSeconds(10), function () use ($items): array {
            $readinessService = app(ScholarshipApplicationReadinessService::class);

            return $items
                ->mapWithKeys(fn (Model $item): array => [
                    (int) $item->getKey() => $readinessService->evaluate($item),
                ])
                ->all();
        });

        if ($this->readinessFilter !== 'all') {
            $items = $items->filter(
                fn (Model $item): bool => ($readinessById[$item->getKey()]['state'] ?? null) === $this->readinessFilter,
            )->values();
        }

        return [$items, $readinessById];
    }

    /** @return array<string, string|int|bool|null> */
    protected function readinessCacheContext(): array
    {
        return [];
    }

    /**
     * Evaluate only the current approval chunk. Final approval is revalidated
     * again by ScholarshipReviewService inside its record lock.
     *
     * @param  Collection<int, int>  $ids
     * @return array{0: Collection<int, Model>, 1: array<int, array<string, mixed>>}
     */
    private function scopedReadinessForIds(Collection $ids): array
    {
        $items = $this->filteredPendingQuery($this->resolveTermId())
            ->whereKey($ids->all())
            ->with($this->queryWith())
            ->get();
        $readinessService = app(ScholarshipApplicationReadinessService::class);
        $readinessById = $items
            ->mapWithKeys(fn (Model $item): array => [
                (int) $item->getKey() => $readinessService->evaluate($item),
            ])
            ->all();

        if ($this->readinessFilter !== 'all') {
            $items = $items->filter(
                fn (Model $item): bool => ($readinessById[$item->getKey()]['state'] ?? null) === $this->readinessFilter,
            )->values();
        }

        return [$items, $readinessById];
    }

    /**
     * @return array<int, string>
     */
    protected function allowedBulkReadinessFilters(): array
    {
        return ['all', 'ready'];
    }

    /**
     * @param  array<string, mixed>  $readiness
     */
    protected function isRowBulkSelectable(array $readiness): bool
    {
        return ($readiness['state'] ?? null) === 'ready';
    }

    /**
     * @param  array<string, mixed>  $readiness
     */
    protected function isItemBulkReady(Model $item, array $readiness): bool
    {
        return $this->isRowBulkSelectable($readiness);
    }

    /**
     * @param  array<int, int>  $readyIds
     * @return array{requested: int, approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    protected function runBulkApprovalBatch(array $readyIds): array
    {
        $service = app(ScholarshipReviewService::class);
        $actor = auth()->user();

        if (! $actor instanceof User) {
            abort(403);
        }

        return $this->bulkApprovalType() === 'renewal'
            ? $service->bulkApproveRenewal(
                $readyIds,
                $actor,
                $actor->hasEffectivePermission('scholarship.documents.review'),
            )
            : $service->bulkApproveUpdating($readyIds, $actor);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array{
     *     mode: 'sync'|'queued',
     *     bulk_run: ScholarshipBulkRun|null,
     *     requested: int,
     *     approved: array<int, array{id: int, student: string}>,
     *     skipped: array<int, array{id: int, student: string, reason: string}>
     * }
     */
    private function dispatchBulkApproval(array $ids, bool $forceAsync = false): array
    {
        $workflow = $this->bulkApprovalType();
        $actor = auth()->user();

        if ($workflow === null || ! $actor instanceof User) {
            abort(403);
        }

        return app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
            workflow: $workflow,
            recordIds: $ids,
            actor: $actor,
            termId: $this->resolveTermId(),
            context: [
                'auto_verify_pending_docs' => $workflow === 'renewal'
                    && $actor->hasEffectivePermission('scholarship.documents.review'),
            ],
            forceAsync: $forceAsync,
        );
    }

    /**
     * Resolve the current filtered approval scope without loading the whole
     * result set into a Livewire property at once.
     *
     * @return array<int, int>
     */
    private function readyIdsForFilteredScope(): array
    {
        $modelClass = $this->modelClass();
        $table = (new $modelClass)->getTable();
        $readinessService = app(ScholarshipApplicationReadinessService::class);
        $chunkSize = max(50, (int) config('scholarship.bulk.readiness_chunk_size', 200));
        $readyIds = [];

        $this->filteredPendingQuery($this->resolveTermId())
            ->with($this->queryWith())
            ->reorder($table.'.id')
            ->chunkById($chunkSize, function ($items) use ($readinessService, &$readyIds): void {
                foreach ($items as $item) {
                    $readiness = $readinessService->evaluate($item);

                    if (($this->readinessFilter !== 'all'
                            && ($readiness['state'] ?? null) !== $this->readinessFilter)
                        || ! $this->isItemBulkReady($item, $readiness)) {
                        continue;
                    }

                    $readyIds[] = (int) $item->getKey();
                }
            }, 'id');

        return $readyIds;
    }

    /**
     * @return array<int, int>
     */
    protected function readyIdsForCurrentPage(): array
    {
        [$items, $readinessById] = $this->scopedReadiness();

        $pageItems = $this->readinessFilter === 'all'
            ? $items
            : $items->forPage($this->getPage(), $this->perPage);

        return $pageItems
            ->filter(fn (Model $item): bool => $this->isItemBulkReady($item, $readinessById[$item->getKey()] ?? []))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    protected function recordBulkSkipAudit(?Model $item, int $id, string $reason): void
    {
        app(SecurityAuditService::class)->recordRequired(
            'scholarship',
            'scholarship_bulk_approval_skipped',
            auth()->user(),
            $item,
            [
                'workflow' => $this->bulkApprovalType(),
                'requested_id' => $id,
                'reason' => $reason,
            ],
        );
    }

    protected function queryWith(): array
    {
        return ['user:id,name,user_code'];
    }

    protected function reviewWith(): array
    {
        return $this->queryWith();
    }

    /**
     * Build read-only review context without changing the submitted snapshot.
     *
     * @return array<string, mixed>
     */
    protected function buildReviewEvidence(Model $item): array
    {
        if (! $item instanceof UpdatingApplication && ! $item instanceof RenewalRequest) {
            return [];
        }

        $user = $item->user;
        $rules = $item->scholarshipRuleSet;
        $snapshot = $item instanceof RenewalRequest
            ? $item->compliance_snapshot
            : $item->evaluation_snapshot;

        if ($user === null || $rules === null) {
            return [
                'application' => [
                    'snapshot_status' => 'Snapshot unavailable',
                ],
                'current_requirements' => [],
                'documents' => [],
            ];
        }

        $service = app(StudentComplianceService::class);
        $termId = (int) $item->academic_term_id;
        $fellowship = $service->deriveFellowshipStatus($user, $termId, $rules);
        $caregroup = $service->deriveCaregroupStatus($user, $termId, $rules);
        $devotion = $service->devotionMonthlyStatus($user, $termId, $rules);
        $gratis = $service->deriveGratisStatus($user, $termId, $rules);
        $devotionStatus = $service->devotionNotebookStatusWithDescription($user, $termId, $rules);
        $documents = $item instanceof RenewalRequest
            ? $item->renewalDocuments
                ->map(fn (Model $document): array => [
                    'id' => $document->getKey(),
                    'type' => $document->type,
                    'label' => $document->type === 'old_cor' ? 'Old COR' : 'Gradeslip',
                    'status' => $document->status,
                    'original_name' => $document->original_name,
                ])
                ->values()
                ->all()
            : [];

        $currentRequirements = [
            'gratis_hours' => [
                'label' => 'Gratis hours',
                'completed' => $service->totalGratisHours($user, $termId),
                'required' => $service->requiredGratisHours($rules),
                'unit' => 'hours',
                'status' => $gratis['status'],
                'is_complete' => $gratis['status'] === 'complete',
            ],
            'fellowship' => [
                'label' => 'Fellowship attendance',
                'completed' => $fellowship['attended'],
                'required' => $service->requiredFellowshipCount($rules),
                'unit' => 'attendances',
                'status' => $fellowship['status'],
                'is_complete' => $fellowship['status'] === 'complete',
            ],
            'caregroup' => [
                'label' => 'Caregroup attendance',
                'completed' => $caregroup['attended'],
                'required' => $service->requiredCaregroupCount($rules),
                'unit' => 'attendances',
                'status' => $caregroup['status'],
                'is_complete' => $caregroup['status'] === 'complete',
            ],
            'devotion' => [
                'label' => 'Devotion verification',
                'completed' => collect($devotion)->where('status', 'approved')->count(),
                'required' => $service->devotionRequiredMonths($rules),
                'unit' => 'months',
                'status' => $devotionStatus['status'],
                'is_complete' => $devotionStatus['status'] === 'complete',
            ],
        ];

        if ($item instanceof RenewalRequest) {
            $renewalGradeslipStatus = $item->renewalDocuments
                ->firstWhere('type', 'gradeslip')?->status;
            $academicStatus = match ($renewalGradeslipStatus) {
                'verified' => 'complete',
                'pending' => 'pending_verification',
                'rejected' => 'rejected',
                default => 'not_started',
            };

            $currentRequirements['academic'] = [
                'label' => 'Renewal gradeslip evidence',
                'completed' => $academicStatus === 'complete' ? 1 : 0,
                'required' => 1,
                'unit' => 'verified document',
                'status' => $academicStatus,
                'is_complete' => $academicStatus === 'complete',
            ];
        }

        $snapshotIntegrity = ! is_array($snapshot) || $snapshot === []
            ? 'missing'
            : (! filled(data_get($snapshot, 'evaluated_at'))
                || ! is_array(data_get($snapshot, 'requirements'))
                || ! array_key_exists('requirements_complete', $snapshot)
                ? 'malformed'
                : 'valid');
        $snapshotRequirements = $snapshotIntegrity === 'valid'
            ? data_get($snapshot, 'requirements', [])
            : [];
        $snapshotComplete = $snapshotIntegrity === 'valid'
            && (bool) data_get($snapshot, 'requirements_complete', false);
        $policyPending = $snapshotIntegrity === 'valid'
            && (bool) data_get($snapshot, 'policy_pending', true);
        $snapshotStatus = match ($snapshotIntegrity) {
            'missing' => 'Submitted snapshot unavailable',
            'malformed' => 'Submitted snapshot incomplete',
            default => $policyPending
                ? 'Policy pending at submission'
                : ($snapshotComplete ? 'Eligible at submission' : 'Incomplete at submission'),
        };

        return [
            'application' => [
                'student_name' => $user->name,
                'user_code' => $user->user_code,
                'department' => $user->department?->name,
                'term' => $item->academicTerm?->label,
                'purpose' => str($item instanceof RenewalRequest ? 'Renewal' : ($item->scholarshipCycle?->purpose ?? 'Updating'))
                    ->replace('_', ' ')
                    ->title()
                    ->toString(),
                'status' => $item->status,
                'submitted_at' => $item->submitted_at?->format('M d, Y h:i A'),
                'rule_version' => data_get($item->rule_snapshot, 'version', $rules->version),
                'evaluated_at' => data_get($snapshot, 'evaluated_at'),
                'snapshot_integrity' => $snapshotIntegrity,
                'snapshot_status' => $snapshotStatus,
            ],
            'snapshot' => [
                'integrity_status' => $snapshotIntegrity,
                'requirements_complete' => $snapshotComplete,
                'policy_pending' => $policyPending,
                'requirements' => $snapshotRequirements,
            ],
            'current_requirements' => $currentRequirements,
            'documents' => $documents,
        ];
    }

    protected function approvePermissions(): array
    {
        return $this->accessPermissions();
    }

    protected function rejectPermissions(): array
    {
        return $this->accessPermissions();
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
    }

    protected function rejectUpdateData($item): array
    {
        return ['status' => 'rejected'];
    }

    protected function statusField(): ?string
    {
        return 'status';
    }

    protected function hasStatusFilter(): bool
    {
        return true;
    }

    protected function approveExtraFields(): array
    {
        return [];
    }

    protected function extraFieldRules(): array
    {
        return [];
    }

    public function openSimpleBulkApproveModal(): void
    {
        abort_unless($this->supportsSimpleBulkActions(), 404);
        $this->ensureAnyPermissionAccess($this->approvePermissions());

        if ($this->selectedItemIds === []) {
            $this->addError('bulk', 'Select at least one pending item.');

            return;
        }

        $this->resetValidation('bulk');
        $this->showSimpleBulkApproveModal = true;
    }

    public function cancelSimpleBulkApprove(): void
    {
        $this->showSimpleBulkApproveModal = false;
    }

    public function confirmSimpleBulkApprove(): void
    {
        abort_unless($this->supportsSimpleBulkActions(), 404);
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $this->showSimpleBulkApproveModal = false;

        $ids = collect($this->selectedItemIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            $this->addError('bulk', 'Select at least one pending item.');

            return;
        }

        $query = $this->queryPendingItems($this->resolveTermId())->whereIn('id', $ids);
        $statusField = $this->statusField();
        if ($statusField !== null) {
            $query->where($statusField, 'pending');
        }

        $items = $query->get();

        if ($items->isEmpty()) {
            $this->clearBulkSelection();
            $this->addError('bulk', 'No pending items matched your selection.');

            return;
        }

        $auditAction = $this->simpleBulkAuditPrefix().'_bulk_approved';

        DB::transaction(function () use ($items, $auditAction): void {
            foreach ($items as $item) {
                $item->update($this->approveUpdateData($item));
                app(SecurityAuditService::class)->record(
                    'review_queue',
                    $auditAction,
                    auth()->user(),
                    $item,
                );
            }
        });

        $count = $items->count();
        $skipped = count($ids) - $count;
        $this->clearBulkSelection();
        $this->resetValidation('bulk');
        $suffix = $skipped > 0 ? " ({$skipped} ineligible skipped)" : '';
        $this->dispatch('toast', message: "{$count} {$this->simpleBulkItemLabel()} {$this->simpleBulkApproveVerb()}{$suffix}.", type: 'success');
    }

    public function openSimpleBulkRejectModal(): void
    {
        abort_unless($this->supportsSimpleBulkActions() && $this->supportsSimpleBulkReject(), 404);
        $this->ensureAnyPermissionAccess($this->rejectPermissions());

        if ($this->selectedItemIds === []) {
            $this->addError('bulk', 'Select at least one pending item.');

            return;
        }

        $this->bulkRejectionReason = '';
        $this->resetValidation(['bulk', 'bulkRejectionReason']);
        $this->showBulkRejectModal = true;
    }

    public function cancelSimpleBulkReject(): void
    {
        $this->showBulkRejectModal = false;
        $this->bulkRejectionReason = '';
        $this->resetValidation('bulkRejectionReason');
    }

    public function proceedSimpleBulkReject(): void
    {
        abort_unless($this->supportsSimpleBulkActions() && $this->supportsSimpleBulkReject(), 404);
        $this->ensureAnyPermissionAccess($this->rejectPermissions());

        $validated = $this->validate([
            'bulkRejectionReason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $ids = collect($this->selectedItemIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $query = $this->queryPendingItems($this->resolveTermId())->whereIn('id', $ids);
        $statusField = $this->statusField();
        if ($statusField !== null) {
            $query->where($statusField, 'pending');
        }

        $items = $query->get();

        if ($items->isEmpty()) {
            $this->cancelSimpleBulkReject();
            $this->clearBulkSelection();
            $this->addError('bulk', 'No pending items matched your selection.');

            return;
        }

        $reason = trim($validated['bulkRejectionReason']);
        $previousReason = $this->rejectionReason;
        $this->rejectionReason = $reason;
        $auditAction = $this->simpleBulkAuditPrefix().'_bulk_rejected';

        try {
            DB::transaction(function () use ($items, $auditAction, $reason): void {
                foreach ($items as $item) {
                    $item->update($this->rejectUpdateData($item));
                    app(SecurityAuditService::class)->record(
                        'review_queue',
                        $auditAction,
                        auth()->user(),
                        $item,
                        ['reason' => $reason],
                    );
                }
            });
        } finally {
            $this->rejectionReason = $previousReason;
        }

        $count = $items->count();
        $skipped = count($ids) - $count;
        $this->cancelSimpleBulkReject();
        $this->clearBulkSelection();
        $suffix = $skipped > 0 ? " ({$skipped} ineligible skipped)" : '';
        $this->dispatch('toast', message: "{$count} {$this->simpleBulkItemLabel()} rejected{$suffix}.", type: 'success');
    }

    protected function supportsSimpleBulkActions(): bool
    {
        return false;
    }

    protected function supportsSimpleBulkReject(): bool
    {
        return false;
    }

    protected function simpleBulkAuditPrefix(): string
    {
        return 'review_queue_item';
    }

    protected function simpleBulkItemLabel(): string
    {
        return 'item(s)';
    }

    protected function simpleBulkApproveVerb(): string
    {
        return 'approved';
    }

    protected function approveToastMessage(): string
    {
        return 'Item approved successfully.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Item rejected.';
    }
}
