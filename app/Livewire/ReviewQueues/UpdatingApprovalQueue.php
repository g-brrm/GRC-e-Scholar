<?php

namespace App\Livewire\ReviewQueues;

use App\Models\UpdatingApplication;
use App\Notifications\StudentPortalNotification;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipApplicationReadinessService;
use App\Services\ScholarshipReviewMetrics;
use App\Services\ScholarshipReviewService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Title('Updating Approval Queue')]
class UpdatingApprovalQueue extends ReviewQueue
{
    #[Url(except: 'pending')]
    public string $applicationFilter = 'pending';

    public string $overdueFilter = 'all';

    public int $approveAllReadyCount = 0;

    public bool $showOverrideModal = false;

    public ?int $pendingOverrideApplicationId = null;

    public string $pendingOverrideAction = '';

    public string $overrideReason = '';

    public bool $showPeriodsModal = false;

    public function mount(bool $embedded = false): void
    {
        parent::mount($embedded);

        if (request()->query('panel') === 'periods') {
            $this->openPeriodsModal();
        }

        if (! in_array($this->applicationFilter, ['pending', 'auto_approved', 'approved', 'rejected', 'reversed'], true)) {
            $this->applicationFilter = 'pending';
        }
    }

    public function openPeriodsModal(): void
    {
        abort_unless(auth()->user()?->hasEffectivePermission('renewal.window.manage'), 403);
        $this->showPeriodsModal = true;
    }

    public function updatedApplicationFilter(): void
    {
        if (! in_array($this->applicationFilter, ['pending', 'auto_approved', 'approved', 'rejected', 'reversed'], true)) {
            $this->applicationFilter = 'pending';
        }

        if ($this->applicationFilter !== 'pending') {
            $this->readinessFilter = 'all';
            $this->overdueFilter = 'all';
            $this->statusFilter = 'all';
        }

        $this->resetPage();
        $this->clearBulkSelection();
        $this->approveAllReadyCount = 0;
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->applicationFilter = 'pending';
        $this->statusFilter = 'all';
        $this->readinessFilter = 'all';
        $this->overdueFilter = 'all';
        $this->resetPage();
        $this->clearBulkSelection();
        $this->approveAllReadyCount = 0;
    }

    public function setTriageChip(string $chip): void
    {
        if ($chip === 'auto_approved') {
            $this->applicationFilter = 'auto_approved';
            $this->readinessFilter = 'all';
            $this->overdueFilter = 'all';
        } else {
            $this->applicationFilter = 'pending';
            $this->overdueFilter = $chip === 'overdue' ? 'overdue' : 'all';
            $this->readinessFilter = match ($chip) {
                'ready' => 'ready',
                'incomplete' => 'incomplete',
                'needs_attention' => 'needs_attention',
                default => 'all',
            };
        }

        $this->statusFilter = 'all';
        $this->resetPage();
        $this->clearBulkSelection();
        $this->approveAllReadyCount = 0;
    }

    public function nudgeIncompleteSelected(): void
    {
        $this->ensureAnyPermissionAccess($this->accessPermissions());

        $ids = collect($this->selectedItemIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            $this->addError('bulk', 'Select at least one incomplete application to nudge.');

            return;
        }

        $readinessService = app(ScholarshipApplicationReadinessService::class);
        $nudged = 0;

        UpdatingApplication::query()
            ->whereIn('id', $ids->all())
            ->whereIn('status', ['submitted', 'pending_review'])
            ->with($this->queryWith())
            ->chunkById(50, function ($items) use ($readinessService, &$nudged): void {
                foreach ($items as $item) {
                    $readiness = $readinessService->evaluate($item);
                    if (($readiness['is_ready'] ?? false) === true || $item->user === null) {
                        continue;
                    }

                    $missing = (string) ($readiness['blocking_reasons'][0] ?? 'Complete your pending scholarship requirements.');
                    $item->user->notify(new StudentPortalNotification(
                        title: 'Action needed: Updating requirements incomplete',
                        message: "Please complete your remaining Updating requirements: {$missing}",
                        url: route('scholar.dashboard'),
                        icon: 'bell-alert',
                    ));
                    $nudged++;
                }
            }, 'id');

        $this->clearBulkSelection();
        $this->dispatch(
            'toast',
            message: $nudged > 0
                ? "Sent reminder to {$nudged} incomplete scholar(s)."
                : 'No incomplete scholars found in the selection.',
            type: $nudged > 0 ? 'success' : 'warning',
        );
    }

    public function updatedOverdueFilter(): void
    {
        if (! in_array($this->overdueFilter, ['all', 'overdue'], true)) {
            $this->overdueFilter = 'all';
        }

        $this->resetPage();
        $this->clearBulkSelection();
    }

    public function updatedReadinessFilter(): void
    {
        if ($this->applicationFilter !== 'pending') {
            $this->readinessFilter = 'all';

            return;
        }

        parent::updatedReadinessFilter();
    }

    public function canBulkApprove(): bool
    {
        return $this->applicationFilter === 'pending' && parent::canBulkApprove();
    }

    public function prepareApproveAllReady(): void
    {
        if (! $this->canBulkApprove()) {
            abort_unless($this->applicationFilter === 'pending', 403);
            $this->ensureAnyPermissionAccess($this->approvePermissions());
            throw ValidationException::withMessages(['bulk' => 'Bulk approval is not available for this role.']);
        }

        $readiness = app(ScholarshipApplicationReadinessService::class);
        $readyIds = [];

        $this->filteredPendingQuery($this->resolveTermId())
            ->reorder('updating_applications.id')
            ->chunkById(25, function ($items) use ($readiness, &$readyIds): void {
                foreach ($items as $item) {
                    $result = $readiness->evaluate($item);
                    $state = $result['state'] ?? null;
                    $matchesReadiness = $this->readinessFilter === 'all'
                        || $state === $this->readinessFilter;

                    if ($matchesReadiness && ($result['is_ready'] ?? false)) {
                        $readyIds[] = (int) $item->getKey();
                    }
                }
            }, 'id');

        $this->selectedItemIds = $readyIds;
        $this->approveAllReadyCount = count($readyIds);
        $this->bulkSelectionMode = 'manual';
        $this->bulkPendingIds = [];
        $this->bulkResult = [];
        $this->resetValidation('bulk');

        if ($this->approveAllReadyCount === 0) {
            $this->addError('bulk', 'No ready applications match the current filters.');

            return;
        }

        $this->showBulkApprovalModal = true;
    }

    public function prepareBulkApproval(): void
    {
        $this->approveAllReadyCount = 0;
        parent::prepareBulkApproval();
    }

    public function clearBulkSelection(): void
    {
        parent::clearBulkSelection();
        $this->approveAllReadyCount = 0;
    }

    public function setRejectionReasonPreset(string $preset): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());

        $presets = [
            'missing_requirements' => 'One or more scholarship requirements are incomplete. Please review the checklist and resubmit.',
            'incorrect_information' => 'Some submitted information needs correction. Please review the details and resubmit.',
            'policy_review' => 'This application needs further review under the published scholarship policy.',
        ];

        if (! array_key_exists($preset, $presets)) {
            throw ValidationException::withMessages(['rejectionReason' => 'Choose a valid rejection reason preset.']);
        }

        $this->rejectionReason = $presets[$preset];
        $this->action = 'reject';
        $this->resetValidation('rejectionReason');
    }

    public function requestUpdatingOverride(int $applicationId, string $action): void
    {
        abort_unless($this->canOverrideDecision(), 403);

        if (! in_array($action, ['reopen', 'reverse'], true)) {
            throw ValidationException::withMessages(['action' => 'Choose a valid Updating decision override.']);
        }

        $application = UpdatingApplication::query()->findOrFail($applicationId);
        $expectedStatus = $action === 'reopen' ? 'rejected' : 'approved';

        if ($application->status !== $expectedStatus) {
            throw ValidationException::withMessages(['application' => 'This application is no longer eligible for that decision override.']);
        }

        $this->pendingOverrideApplicationId = $applicationId;
        $this->pendingOverrideAction = $action;
        $this->overrideReason = '';
        $this->resetValidation('overrideReason');
        $this->showOverrideModal = true;
    }

    public function cancelUpdatingOverride(): void
    {
        $this->showOverrideModal = false;
        $this->pendingOverrideApplicationId = null;
        $this->pendingOverrideAction = '';
        $this->overrideReason = '';
        $this->resetValidation('overrideReason');
    }

    public function confirmUpdatingOverride(): void
    {
        abort_unless($this->canOverrideDecision(), 403);
        $validated = $this->validate([
            'pendingOverrideApplicationId' => ['required', 'integer', 'min:1'],
            'pendingOverrideAction' => ['required', 'in:reopen,reverse'],
            'overrideReason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        $application = UpdatingApplication::query()->findOrFail($validated['pendingOverrideApplicationId']);

        app(ScholarshipReviewService::class)->overrideUpdatingDecision(
            $application,
            auth()->user(),
            $validated['pendingOverrideAction'],
            $validated['overrideReason'],
        );

        $label = $validated['pendingOverrideAction'] === 'reopen' ? 'reopened' : 'reversed';
        $this->cancelUpdatingOverride();

        if ($label === 'reopened') {
            $this->applicationFilter = 'pending';
            $this->updatedApplicationFilter();
        }

        $this->dispatch('toast', message: "Updating application {$label}.", type: 'success');
    }

    public function canOverrideDecision(): bool
    {
        $actor = auth()->user();

        return $actor !== null && ($actor->isSuperAdmin() || $actor->isScholarshipOperator());
    }

    public function waitingDays(UpdatingApplication $application): int
    {
        $since = $application->submitted_at ?? $application->created_at;

        return $since?->diffInDays(now()) ?? 0;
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
        if ($this->applicationFilter !== 'pending') {
            $query = UpdatingApplication::query()->whereIn('status', match ($this->applicationFilter) {
                'auto_approved', 'approved' => ['approved'],
                'rejected' => ['rejected'],
                'reversed' => ['reversed'],
                default => ['submitted', 'pending_review'],
            });

            if ($this->applicationFilter === 'auto_approved') {
                $query->where('approval_source', 'system_auto');
            }

            if ($termId) {
                $query->where('academic_term_id', $termId);
            }

            return $query->latest('created_at');
        }

        return app(ReviewQueueService::class)->pendingUpdatingApplications($termId);
    }

    protected function filteredPendingQuery(?int $termId): Builder
    {
        $query = parent::filteredPendingQuery($termId);

        if ($this->applicationFilter === 'pending' && $this->overdueFilter === 'overdue') {
            app(ScholarshipReviewMetrics::class)->overdue($query, now()->subDays(3));
        }

        return $query;
    }

    /** @return array<string, string|int|bool|null> */
    protected function readinessCacheContext(): array
    {
        return [
            'application_filter' => $this->applicationFilter,
            'overdue_filter' => $this->overdueFilter,
        ];
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
            'academicTerm:id,academic_year_start,academic_year_end,semester',
            'scholarshipCycle:id,purpose,opens_at,closes_at',
            'scholarshipRuleSet',
            'aiReviews:id,reviewable_type,reviewable_id,status,recommendation,confidence,summary,reviewed_at',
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

    public function approveAndNext(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $item = $this->reviewingItemForAction();

        app(ScholarshipReviewService::class)->approveUpdating($item, auth()->user());

        $nextId = $this->filteredPendingQuery($this->resolveTermId())
            ->whereKeyNot($item->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('id');

        if ($nextId !== null) {
            $this->openReview((int) $nextId);
            $this->dispatch('toast', message: 'Updating application approved. Loaded next pending application.', type: 'success');

            return;
        }

        $this->closeReview();
        $this->dispatch('toast', message: 'Updating application approved. No more pending applications in this view.', type: 'success');
    }

    public function quickApprove(int $id): void
    {
        abort_unless($this->applicationFilter === 'pending', 403);
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $application = $this->queryPendingItems($this->resolveTermId())->findOrFail($id);
        $readiness = app(ScholarshipApplicationReadinessService::class)->evaluate($application);

        if (! ($readiness['is_ready'] ?? false)) {
            throw ValidationException::withMessages([
                'application' => (string) ($readiness['blocking_reasons'][0] ?? 'This application is not ready for approval.'),
            ]);
        }

        parent::quickApprove($id);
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
