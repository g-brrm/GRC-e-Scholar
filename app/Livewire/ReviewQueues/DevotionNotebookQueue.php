<?php

namespace App\Livewire\ReviewQueues;

use App\Models\DevotionNotebook;
use App\Models\ScholarshipOverrideDecision;
use App\Notifications\StudentPortalNotification;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipAutomationService;
use App\Services\ScholarshipBulkApprovalDispatcher;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use App\Support\ReviewPresets;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;

#[Title('Devotion Notebook Approval Queue')]
class DevotionNotebookQueue extends ReviewQueue
{
    public array $studentMonths = [];

    public bool $showMonthlyRequirementsModal = false;

    public bool $showBulkRejectModal = false;

    public bool $showBulkApproveModal = false;

    public bool $showApproveAllReadyModal = false;

    public int $approveAllReadyCount = 0;

    public bool $overdueOnly = false;

    public string $bulkRejectionReason = '';

    public function updatedOverdueOnly(): void
    {
        $this->resetPage();
        $this->clearBulkSelection();
    }

    public function cancelApproveAllReady(): void
    {
        $this->showApproveAllReadyModal = false;
        $this->approveAllReadyCount = 0;
    }

    public function prepareApproveAllReady(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $count = $this->filteredPendingQuery($this->resolveTermId())
            ->where('status', 'pending')
            ->count();

        if ($count === 0) {
            $this->addError('bulk', 'No pending devotion submissions match the current filters.');

            return;
        }

        $this->resetValidation('bulk');
        $this->approveAllReadyCount = $count;
        $this->showApproveAllReadyModal = true;
    }

    public function approveAllReady(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $ids = [];
        $this->filteredPendingQuery($this->resolveTermId())
            ->where('status', 'pending')
            ->reorder('id')
            ->chunkById(200, function ($items) use (&$ids): void {
                foreach ($items as $item) {
                    $ids[] = (int) $item->id;
                }
            }, 'id');

        $this->showApproveAllReadyModal = false;

        if ($ids === []) {
            $this->addError('bulk', 'No pending devotion submissions match the current filters.');

            return;
        }

        if (count($ids) > (int) config('scholarship.bulk.sync_threshold', 50)) {
            $dispatch = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
                workflow: 'devotion_notebook',
                recordIds: $ids,
                actor: auth()->user(),
                termId: $this->resolveTermId(),
            );
            $this->activeBulkRunId = $dispatch['bulk_run']?->id;
            $this->approveAllReadyCount = 0;
            $this->dispatch('toast', message: "Queued {$dispatch['requested']} devotion submission(s) for approval.", type: 'success');

            return;
        }

        foreach (array_chunk($ids, 25) as $chunk) {
            $this->selectedItemIds = $chunk;
            $this->bulkApproveSelected();
        }

        $this->approveAllReadyCount = 0;
    }

    public function selectAllFiltered(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $ids = $this->filteredPendingQuery($this->resolveTermId())
            ->where('status', 'pending')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($ids === []) {
            $this->addError('bulk', 'No pending devotion submissions match the current filters.');

            return;
        }

        $this->selectedItemIds = $ids;
        $this->bulkSelectionMode = 'filtered';
        $this->bulkSelectionTotal = count($ids);
        $this->selectPage = false;
        $this->resetValidation('bulk');
    }

    public function approveAndNext(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
        $item = $this->reviewingItemForAction();

        DB::transaction(function () use ($item): void {
            $this->updatePendingItem($item, $this->approveUpdateData($item));
            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'requirement_approved',
                auth()->user(),
                $item,
            );
        });

        if ($item instanceof DevotionNotebook && $item->user !== null) {
            app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
                (int) $item->user_id,
                (int) $item->academic_term_id,
            );
            $item->user->notify(new StudentPortalNotification(
                'Devotion Notebook Approved',
                "Your Month {$item->month_number} devotion notebook has been approved.",
                route('student.devotion-notebook'),
                'check-circle',
            ));
        }

        $nextId = $this->filteredPendingQuery($this->resolveTermId())
            ->where('status', 'pending')
            ->whereKeyNot($item->id)
            ->orderByDesc('submission_date')
            ->orderByDesc('id')
            ->value('id');

        if ($nextId !== null) {
            $this->openReview((int) $nextId);
            $this->dispatch('toast', message: 'Devotion month approved. Loaded next pending submission.', type: 'success');

            return;
        }

        $this->closeReview();
        $this->dispatch('toast', message: 'Devotion month approved. No more pending submissions.', type: 'success');
    }

    public function closeReview(): void
    {
        parent::closeReview();
        \Flux\Flux::modal('devotion-notebook-review')->close();
    }

    public function requestSubmissionReupload(int $submissionId): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
        $this->reviewingItemId = $submissionId;
        $this->rejectionReason = ReviewPresets::UNAVAILABLE_FILE_REUPLOAD_REASON;
        $this->reject();
    }

    public function overrideApproveSubmission(?int $submissionId, string $reason): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->canOverrideScholarshipDecisions(), 403);

        $reason = trim($reason);

        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages([
                'overrideReason' => 'A written reason (at least 3 characters) is required for an override.',
            ]);
        }

        $submission = $submissionId !== null
            ? DevotionNotebook::query()->with('user')->findOrFail($submissionId)
            : $this->reviewingItemForAction();

        DB::transaction(function () use ($submission, $actor, $reason): void {
            $previousState = [
                'status' => $submission->status,
                'verified_by' => $submission->verified_by,
                'verified_at' => $submission->verified_at?->toIso8601String(),
            ];

            $submission->forceFill([
                'status' => 'approved',
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ])->save();

            ScholarshipOverrideDecision::query()->create([
                'user_id' => $submission->user_id,
                'academic_term_id' => $submission->academic_term_id,
                'decision_type' => 'devotion_notebook_override',
                'requirement_key' => 'devotion_month_'.$submission->month_number,
                'reason' => $reason,
                'previous_state' => $previousState,
                'new_state' => ['status' => 'approved', 'verified_by' => $actor->id],
                'approved_by' => $actor->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'devotion_notebook_overridden',
                $actor,
                $submission,
                ['month' => $submission->month_number, 'reason' => $reason, 'previous_state' => $previousState],
            );
        });

        app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
            (int) $submission->user_id,
            (int) $submission->academic_term_id,
        );

        $submission->user?->notify(new StudentPortalNotification(
            'Devotion Notebook Approved',
            "Your Month {$submission->month_number} devotion notebook was approved by the Scholarship Office.",
            route('student.devotion-notebook'),
            'check-circle',
        ));

        $this->dispatch('toast', message: 'Devotion month approved via override.', type: 'success');
        $this->closeReview();
    }

    public function fileAvailable(?string $filePath): bool
    {
        return filled($filePath) && Storage::disk('local')->exists((string) $filePath);
    }

    public function approveSubmission(int $submissionId): void
    {
        $this->reviewingItemId = $submissionId;
        $this->approve();
    }

    public function prepareRejectionForSubmission(int $submissionId): void
    {
        $this->reviewingItemId = $submissionId;
        $this->prepareRejection();
    }

    public function openBulkApproveModal(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        if ($this->selectedItemIds === []) {
            $this->addError('bulk', 'Select at least one pending devotion submission.');

            return;
        }

        $this->showBulkApproveModal = true;
    }

    public function cancelBulkApprove(): void
    {
        $this->showBulkApproveModal = false;
    }

    public function confirmBulkApprove(): void
    {
        $this->showBulkApproveModal = false;
        $this->bulkApproveSelected();
    }

    public function updatedSelectPage(bool $selected): void
    {
        if (! $selected) {
            $this->selectedItemIds = [];

            return;
        }

        $this->selectedItemIds = $this->filteredPendingQuery($this->resolveTermId())
            ->paginate($this->perPage)
            ->getCollection()
            ->where('status', 'pending')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function bulkApproveSelected(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $ids = collect($this->selectedItemIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one pending devotion submission.');

            return;
        }

        $items = $this->queryPendingItems($this->resolveTermId())
            ->whereIn('id', $ids)
            ->where('status', 'pending')
            ->get();

        if ($items->isEmpty()) {
            $this->addError('bulk', 'No pending devotion submissions matched your selection.');

            return;
        }

        $items->loadMissing('user');

        DB::transaction(function () use ($items): void {
            foreach ($items as $item) {
                $item->update($this->approveUpdateData($item));
                app(SecurityAuditService::class)->record(
                    'review_queue',
                    'devotion_notebook_bulk_approved',
                    auth()->user(),
                    $item,
                );
            }
        });

        $automation = app(ScholarshipAutomationService::class);
        foreach ($items as $item) {
            $automation->tryAutoApprovePendingUpdatingFor(
                (int) $item->user_id,
                (int) $item->academic_term_id,
            );
            $item->user?->notify(new StudentPortalNotification(
                'Devotion Notebook Approved',
                "Your Month {$item->month_number} devotion notebook has been approved.",
                route('student.devotion-notebook'),
                'check-circle',
            ));
        }

        $count = $items->count();
        $this->clearBulkSelection();
        $this->resetValidation('bulk');
        $this->dispatch('toast', message: "{$count} devotion submission(s) approved.", type: 'success');
    }

    public function confirmBulkReject(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $ids = collect($this->selectedItemIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one pending devotion submission.');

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
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $validated = $this->validate([
            'bulkRejectionReason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $ids = collect($this->selectedItemIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $items = $this->queryPendingItems($this->resolveTermId())
            ->whereIn('id', $ids)
            ->where('status', 'pending')
            ->get();

        if ($items->isEmpty()) {
            $this->cancelBulkReject();
            $this->addError('bulk', 'No pending devotion submissions matched your selection.');

            return;
        }

        $items->loadMissing('user');

        DB::transaction(function () use ($items, $validated): void {
            foreach ($items as $item) {
                $item->update([
                    'status' => 'rejected',
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                    'rejection_reason' => trim($validated['bulkRejectionReason']),
                ]);
                app(SecurityAuditService::class)->record(
                    'review_queue',
                    'devotion_notebook_bulk_rejected',
                    auth()->user(),
                    $item,
                    ['reason' => trim($validated['bulkRejectionReason'])],
                );
            }
        });

        foreach ($items as $item) {
            $item->user?->notify(new StudentPortalNotification(
                'Devotion Notebook Rejected',
                "Your Month {$item->month_number} devotion notebook was rejected: ".trim($validated['bulkRejectionReason']),
                route('student.devotion-notebook'),
                'exclamation-triangle',
            ));
        }

        $count = $items->count();
        $this->cancelBulkReject();
        $this->clearBulkSelection();
        $this->dispatch('toast', message: "{$count} devotion submission(s) rejected.", type: 'success');
    }

    public function openMonthlyRequirements(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
        $this->showMonthlyRequirementsModal = true;
    }

    public function closeMonthlyRequirements(): void
    {
        $this->showMonthlyRequirementsModal = false;
    }

    protected function queueTitle(): string
    {
        return 'Devotion Notebook Approval Queue';
    }

    protected function queueDescription(): string
    {
        return 'Review submitted devotion notebooks.';
    }

    protected function accessPermissions(): array
    {
        return ['devotion.notebooks.review'];
    }

    protected function modelClass(): string
    {
        return DevotionNotebook::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        $status = in_array($this->statusFilter, ['pending', 'approved', 'rejected'], true)
            ? $this->statusFilter
            : null;

        $query = app(ReviewQueueService::class)->pendingDevotionNotebooks(auth()->user(), $termId, $status);

        if ($this->overdueOnly) {
            $cutoff = now()->subDays(ReviewPresets::OVERDUE_DAYS_THRESHOLD);
            $query->where(function (Builder $q) use ($cutoff): void {
                $q->where('submission_date', '<=', $cutoff->toDateString())
                    ->orWhere('created_at', '<=', $cutoff);
            });
        }

        return $query;
    }

    public function approve(): void
    {
        $item = $this->reviewingItem;
        parent::approve();

        if ($item instanceof DevotionNotebook && $item->user !== null) {
            app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
                (int) $item->user_id,
                (int) $item->academic_term_id,
            );
            $item->user->notify(new StudentPortalNotification(
                'Devotion Notebook Approved',
                "Your Month {$item->month_number} devotion notebook has been approved.",
                route('student.devotion-notebook'),
                'check-circle',
            ));
        }
    }

    public function reject(): void
    {
        $item = $this->reviewingItem;
        $reason = $this->rejectionReason;
        parent::reject();

        if ($item instanceof DevotionNotebook && $item->user !== null) {
            $item->user->notify(new StudentPortalNotification(
                'Devotion Notebook Rejected',
                "Your Month {$item->month_number} devotion notebook was rejected: {$reason}",
                route('student.devotion-notebook'),
                'exclamation-triangle',
            ));
        }
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
        ];
    }

    protected function reviewWith(): array
    {
        return $this->queryWith();
    }

    public function openReview(int $id): void
    {
        parent::openReview($id);

        $this->studentMonths = app(StudentComplianceService::class)
            ->devotionMonthlyStatus(
                $this->reviewingItem->user,
                $this->reviewingItem->academic_term_id
            );
    }

    public function quickApprove(int $id): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
        $this->openReview($id);
        $this->approve();
    }

    protected function approveUpdateData($item): array
    {
        return [
            'status' => 'approved',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ];
    }

    protected function rejectUpdateData($item): array
    {
        return [
            'status' => 'rejected',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => $this->rejectionReason,
        ];
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
    }

    protected function approveToastMessage(): string
    {
        return 'Devotion notebook month approved.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Devotion notebook month rejected.';
    }
}
