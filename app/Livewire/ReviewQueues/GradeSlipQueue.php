<?php

namespace App\Livewire\ReviewQueues;

use App\Contracts\PrivateDocumentStorage;
use App\Models\GradeSlipSubmission;
use App\Models\ScholarshipOverrideDecision;
use App\Notifications\StudentPortalNotification;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipAutomationService;
use App\Services\ScholarshipBulkApprovalDispatcher;
use App\Services\SecurityAuditService;
use App\Support\ReviewPresets;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;

#[Title('Grade Slip Verification Queue')]
class GradeSlipQueue extends ReviewQueue
{
    public bool $overdueOnly = false;

    public bool $showApproveAllReadyModal = false;

    public int $approveAllReadyCount = 0;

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

    protected function queueTitle(): string
    {
        return 'Grade Slip Verification Queue';
    }

    protected function queueDescription(): string
    {
        return 'Review and verify grade slip submissions.';
    }

    protected function accessPermissions(): array
    {
        return ['grade.slips.verify'];
    }

    protected function modelClass(): string
    {
        return GradeSlipSubmission::class;
    }

    protected function queryPendingItems($termId): Builder
    {
        $status = $this->statusFilter === 'all' ? 'pending' : $this->statusFilter;
        $query = app(ReviewQueueService::class)->pendingGradeSlipSubmissions($termId, $status);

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

        if ($item instanceof GradeSlipSubmission && $item->user !== null) {
            app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
                (int) $item->user_id,
                (int) $item->academic_term_id,
            );
            $item->user->notify(new StudentPortalNotification(
                'Grade Slip Verified',
                'Your grade slip submission has been verified.',
                route('student.grade-slip'),
                'check-circle',
            ));
        }
    }

    public function approveAndNext(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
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

        if ($item instanceof GradeSlipSubmission && $item->user !== null) {
            app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
                (int) $item->user_id,
                (int) $item->academic_term_id,
            );
            $item->user->notify(new StudentPortalNotification(
                'Grade Slip Verified',
                'Your grade slip submission has been verified.',
                route('student.grade-slip'),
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
            $this->dispatch('toast', message: 'Grade slip verified. Loaded next pending submission.', type: 'success');

            return;
        }

        $this->closeReview();
        $this->dispatch('toast', message: 'Grade slip verified. No more pending submissions.', type: 'success');
    }

    public function reject(): void
    {
        $item = $this->reviewingItem;
        $reason = $this->rejectionReason;
        parent::reject();

        if ($item instanceof GradeSlipSubmission && $item->user !== null) {
            $item->user->notify(new StudentPortalNotification(
                'Grade Slip Rejected',
                'Your grade slip was rejected: '.$reason,
                route('student.grade-slip'),
                'exclamation-triangle',
            ));
        }
    }

    public function requestDocumentReupload(): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());
        $item = $this->reviewingItemForAction();
        $this->rejectionReason = ReviewPresets::UNAVAILABLE_FILE_REUPLOAD_REASON;
        $this->reject();
    }

    public function overrideApproveDocument(?int $documentId, string $reason): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->canOverrideScholarshipDecisions(), 403);

        $reason = trim($reason);

        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages([
                'overrideReason' => 'A written reason (at least 3 characters) is required for an override.',
            ]);
        }

        $item = $this->reviewingItemForAction();

        DB::transaction(function () use ($item, $actor, $reason): void {
            $previousState = [
                'status' => $item->status,
                'verified_by' => $item->verified_by,
                'verified_at' => $item->verified_at?->toIso8601String(),
            ];

            $item->forceFill([
                'status' => 'verified',
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'notes' => 'Overridden: '.$reason,
            ])->save();

            ScholarshipOverrideDecision::query()->create([
                'user_id' => $item->user_id,
                'academic_term_id' => $item->academic_term_id,
                'decision_type' => 'grade_slip_override',
                'requirement_key' => 'grade_slip',
                'reason' => $reason,
                'previous_state' => $previousState,
                'new_state' => ['status' => 'verified', 'verified_by' => $actor->id],
                'approved_by' => $actor->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'grade_slip_overridden',
                $actor,
                $item,
                ['reason' => $reason, 'previous_state' => $previousState],
            );
        });

        if ($item instanceof GradeSlipSubmission && $item->user !== null) {
            app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
                (int) $item->user_id,
                (int) $item->academic_term_id,
            );
            $item->user->notify(new StudentPortalNotification(
                'Grade Slip Verified',
                'Your grade slip submission has been verified by the Scholarship Office.',
                route('student.grade-slip'),
                'check-circle',
            ));
        }

        $this->dispatch('toast', message: 'Grade slip verified via override.', type: 'success');
        $this->closeReview();
    }

    public function prepareApproveAllReady(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $count = $this->filteredPendingQuery($this->resolveTermId())
            ->where('status', 'pending')
            ->count();

        if ($count === 0) {
            $this->addError('bulk', 'No pending grade slips match the current filters.');

            return;
        }

        $this->resetValidation('bulk');
        $this->approveAllReadyCount = $count;
        $this->showApproveAllReadyModal = true;
    }

    public function approveAllReady(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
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
            $this->addError('bulk', 'No pending grade slips match the current filters.');

            return;
        }

        if (count($ids) > (int) config('scholarship.bulk.sync_threshold', 50)) {
            $dispatch = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
                workflow: 'grade_slip',
                recordIds: $ids,
                actor: auth()->user(),
                termId: $this->resolveTermId(),
            );
            $this->activeBulkRunId = $dispatch['bulk_run']?->id;
            $this->approveAllReadyCount = 0;
            $this->dispatch('toast', message: "Queued {$dispatch['requested']} grade slip submission(s) for verification.", type: 'success');

            return;
        }

        $total = 0;
        foreach (array_chunk($ids, 25) as $chunk) {
            $this->selectedItemIds = $chunk;
            $this->confirmSimpleBulkApprove();
            $total += count($chunk);
        }

        $this->approveAllReadyCount = 0;
        $this->dispatch('toast', message: "{$total} grade slip submission(s) verified.", type: 'success');
    }

    public function reviewingFileAvailable(): bool
    {
        if (! $this->reviewingItem instanceof GradeSlipSubmission) {
            return false;
        }

        $studentDocument = $this->reviewingItem->studentDocument;

        if ($studentDocument !== null) {
            try {
                return app(PrivateDocumentStorage::class)->exists($studentDocument->provider_key);
            } catch (DecryptException) {
                return false;
            }
        }

        $path = (string) ($this->reviewingItem->file_path ?? '');

        return $path !== '' && Storage::disk('local')->exists($path);
    }

    protected function queryWith(): array
    {
        return [
            'user:id,name,user_code,department_id',
            'user.department:id,name',
            'academicTerm:id,academic_year_start,academic_year_end,semester',
            'studentDocument',
        ];
    }

    protected function approveUpdateData($item): array
    {
        return [
            'status' => 'verified',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ];
    }

    protected function rejectUpdateData($item): array
    {
        return [
            'status' => 'rejected',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'notes' => $this->rejectionReason,
        ];
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
    }

    protected function supportsSimpleBulkActions(): bool
    {
        return true;
    }

    protected function supportsSimpleBulkReject(): bool
    {
        return true;
    }

    protected function simpleBulkAuditPrefix(): string
    {
        return 'grade_slip';
    }

    protected function simpleBulkItemLabel(): string
    {
        return 'grade slip submission(s)';
    }

    protected function simpleBulkApproveVerb(): string
    {
        return 'verified';
    }

    protected function approveToastMessage(): string
    {
        return 'Grade slip verified.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Grade slip rejected.';
    }
}
