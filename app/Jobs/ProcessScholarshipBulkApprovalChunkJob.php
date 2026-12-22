<?php

namespace App\Jobs;

use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\FellowshipAttendance;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\ScholarshipBulkRun;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\ScholarshipAutomationService;
use App\Services\ScholarshipReviewService;
use App\Services\ScholarshipVoucherService;
use App\Services\SecurityAuditService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessScholarshipBulkApprovalChunkJob implements ShouldQueue
{
    use Batchable;
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [1, 5];

    public string $chunkKey;

    /**
     * @param  array<int, int>  $recordIds
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public int $bulkRunId,
        public string $workflow,
        public array $recordIds,
        public int $actorId,
        public array $context = [],
    ) {
        $this->chunkKey = hash('sha256', $workflow.'|'.collect($recordIds)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->sort()
            ->implode(','));
    }

    public function handle(): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $run = ScholarshipBulkRun::query()->find($this->bulkRunId);
        $actor = User::query()->find($this->actorId);

        if ($run !== null && in_array($this->chunkKey, (array) $run->processed_chunks, true)) {
            return;
        }

        if ($run === null || $actor === null || $actor->status !== 'active') {
            $this->recordChunkResult($this->bulkRunId, 0, count($this->recordIds), [
                ['id' => 0, 'student' => 'Batch authorization', 'reason' => 'Actor is missing or inactive.'],
            ], $this->chunkKey);

            return;
        }

        if ($run->status === 'queued') {
            $run->forceFill([
                'status' => 'processing',
                'started_at' => $run->started_at ?? now(),
            ])->save();
        }

        $approvedCount = 0;
        $skipped = [];

        if ($this->workflow === 'renewal') {
            $result = $this->processRenewalChunk($actor);
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } elseif ($this->workflow === 'updating') {
            $result = app(ScholarshipReviewService::class)->bulkApproveUpdating($this->recordIds, $actor);
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } elseif ($this->workflow === 'grade_slip') {
            $result = $this->processGradeSlipChunk($actor);
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } elseif ($this->workflow === 'devotion_notebook') {
            $result = $this->processDevotionNotebookChunk($actor);
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } elseif ($this->workflow === 'gratis_hour') {
            $result = $this->processGratisHourChunk($actor);
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } elseif ($this->workflow === 'fellowship_attendance') {
            $result = $this->processAttendanceChunk($actor, FellowshipAttendance::class, 'fellowship.attendance.review', 'Fellowship Attendance Verified', 'Your fellowship attendance record has been verified.', 'student.fellowships');
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } elseif ($this->workflow === 'caregroup_attendance') {
            $result = $this->processAttendanceChunk($actor, CaregroupAttendance::class, 'caregroup.attendance.review', 'Caregroup Attendance Verified', 'Your caregroup attendance record has been verified.', 'student.caregroup');
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } elseif ($this->workflow === 'voucher_redeem') {
            $result = $this->processVoucherRedeemChunk($actor);
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } elseif ($this->workflow === 'voucher_void') {
            $result = $this->processVoucherVoidChunk($actor);
            $approvedCount = count($result['approved']);
            $skipped = $result['skipped'];
        } else {
            $skipped = collect($this->recordIds)
                ->map(fn (int $id): array => [
                    'id' => $id,
                    'student' => "Record #{$id}",
                    'reason' => "Unsupported bulk workflow [{$this->workflow}].",
                ])
                ->all();
        }

        $this->recordChunkResult($this->bulkRunId, $approvedCount, count($skipped), $skipped, $this->chunkKey);
    }

    /**
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function processRenewalChunk(User $actor): array
    {
        if (! $actor->hasEffectivePermission('renewal.requests.approve')) {
            return [
                'approved' => [],
                'skipped' => collect($this->recordIds)
                    ->map(fn (int $id): array => [
                        'id' => $id,
                        'student' => "Record #{$id}",
                        'reason' => 'Actor no longer holds renewal approval permission.',
                    ])
                    ->all(),
            ];
        }

        return app(ScholarshipReviewService::class)->bulkApproveRenewal(
            $this->recordIds,
            $actor,
            (bool) ($this->context['auto_verify_pending_docs'] ?? false)
                && $actor->hasEffectivePermission('scholarship.documents.review'),
        );
    }

    /**
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function processGradeSlipChunk(User $actor): array
    {
        if (! $actor->hasEffectivePermission('grade.slips.verify')) {
            return $this->permissionDeniedResult('Actor no longer holds grade slip verify permission.');
        }

        $items = GradeSlipSubmission::query()->with('user')->whereIn('id', $this->recordIds)->where('status', 'pending')->get();
        $approved = [];
        $audit = app(SecurityAuditService::class);

        DB::transaction(function () use ($items, $actor, $audit, &$approved): void {
            foreach ($items as $item) {
                $item->update(['status' => 'verified', 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);
                $audit->recordRequired('scholarship', 'requirement_approved', $actor, $item, ['bulk' => true]);
                $approved[] = ['id' => (int) $item->id, 'student' => $item->user?->name ?? "Record #{$item->id}"];
            }
        });

        $automation = app(ScholarshipAutomationService::class);
        foreach ($items as $item) {
            $automation->tryAutoApprovePendingUpdatingFor((int) $item->user_id, (int) $item->academic_term_id);
            $item->user?->notify(new StudentPortalNotification('Grade Slip Verified', 'Your submitted grade slip has been verified.', route('student.grade-slip'), 'check-circle'));
        }

        return ['approved' => $approved, 'skipped' => $this->missingOrIneligibleSkipped($approved, 'Already reviewed or missing.')];
    }

    /**
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function processDevotionNotebookChunk(User $actor): array
    {
        if (! $actor->hasEffectivePermission('devotion.notebooks.review')) {
            return $this->permissionDeniedResult('Actor no longer holds devotion review permission.');
        }

        $items = DevotionNotebook::query()->with('user')->whereIn('id', $this->recordIds)->where('status', 'pending')->get();
        $approved = [];
        $audit = app(SecurityAuditService::class);

        DB::transaction(function () use ($items, $actor, $audit, &$approved): void {
            foreach ($items as $item) {
                $item->update([
                    'status' => 'approved',
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                    'rejection_reason' => null,
                ]);
                $audit->record('review_queue', 'devotion_notebook_bulk_approved', $actor, $item);
                $approved[] = ['id' => (int) $item->id, 'student' => $item->user?->name ?? "Record #{$item->id}"];
            }
        });

        $automation = app(ScholarshipAutomationService::class);
        foreach ($items as $item) {
            $automation->tryAutoApprovePendingUpdatingFor((int) $item->user_id, (int) $item->academic_term_id);
            $item->user?->notify(new StudentPortalNotification('Devotion Notebook Approved', "Your Month {$item->month_number} devotion notebook has been approved.", route('student.devotion-notebook'), 'check-circle'));
        }

        return ['approved' => $approved, 'skipped' => $this->missingOrIneligibleSkipped($approved, 'Already reviewed or missing.')];
    }

    /**
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function processGratisHourChunk(User $actor): array
    {
        $canAdvance = $actor->hasEffectivePermission('duty.advance.approve');
        $canGratis = $actor->hasEffectivePermission('gratis.hours.verify') || $actor->hasEffectivePermission('gratis.hours.manage');

        if (! $canAdvance && ! $canGratis) {
            return $this->permissionDeniedResult('Actor no longer holds duty/gratis verification permission.');
        }

        $items = GratisHour::query()->with('user')->whereIn('id', $this->recordIds)->whereNull('verified_at')->get();
        $approved = [];
        $audit = app(SecurityAuditService::class);

        DB::transaction(function () use ($items, $actor, $canAdvance, $canGratis, $audit, &$approved): void {
            foreach ($items as $entry) {
                if ($entry->duty_type === 'advance_duty' && ! $canAdvance) {
                    continue;
                }
                if ($entry->duty_type !== 'advance_duty' && ! $canGratis) {
                    continue;
                }

                $entry->update(['verified_by' => $actor->id, 'verified_at' => now()]);
                $audit->recordRequired(
                    'scholarship',
                    $entry->duty_type === 'advance_duty' ? 'advance_duty_approved' : 'gratis_hours_verified',
                    $actor,
                    $entry,
                    ['user_id' => $entry->user_id, 'hours' => (float) $entry->hours, 'bulk' => true],
                );
                $approved[] = ['id' => (int) $entry->id, 'student' => $entry->user?->name ?? "Record #{$entry->id}"];
            }
        });

        $approvedIds = array_column($approved, 'id');
        $automation = app(ScholarshipAutomationService::class);
        foreach ($items->whereIn('id', $approvedIds) as $entry) {
            $automation->tryAutoApprovePendingUpdatingFor((int) $entry->user_id, (int) $entry->academic_term_id);
            $entry->user?->notify(new StudentPortalNotification(
                $entry->duty_type === 'advance_duty' ? 'Advance Duty Approved' : 'Gratis Hours Verified',
                number_format((float) $entry->hours, 1).' duty hour(s) have been verified.',
                route('student.gratis-hours'),
                'check-circle',
            ));
        }

        return ['approved' => $approved, 'skipped' => $this->missingOrIneligibleSkipped($approved, 'Already verified or missing permission.')];
    }

    /**
     * @param  class-string<FellowshipAttendance|CaregroupAttendance>  $modelClass
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function processAttendanceChunk(User $actor, string $modelClass, string $permission, string $title, string $message, string $routeName): array
    {
        if (! $actor->hasEffectivePermission($permission)) {
            return $this->permissionDeniedResult("Actor no longer holds {$permission} permission.");
        }

        $items = $modelClass::query()->with('user')->whereIn('id', $this->recordIds)->whereNull('verified_at')->get();
        $approved = [];
        $audit = app(SecurityAuditService::class);

        DB::transaction(function () use ($items, $actor, $audit, &$approved): void {
            foreach ($items as $item) {
                $item->update(['verified_by' => $actor->id, 'verified_at' => now()]);
                $audit->recordRequired('scholarship', 'requirement_approved', $actor, $item, ['bulk' => true]);
                $approved[] = ['id' => (int) $item->id, 'student' => $item->user?->name ?? "Record #{$item->id}"];
            }
        });

        $automation = app(ScholarshipAutomationService::class);
        foreach ($items as $item) {
            $termId = $item instanceof FellowshipAttendance
                ? (int) ($item->fellowshipSchedule?->academic_term_id ?? 0)
                : (int) ($item->academic_term_id ?? 0);
            if ($termId > 0) {
                $automation->tryAutoApprovePendingUpdatingFor((int) $item->user_id, $termId);
            }
            $item->user?->notify(new StudentPortalNotification($title, $message, route($routeName), 'check-circle'));
        }

        return ['approved' => $approved, 'skipped' => $this->missingOrIneligibleSkipped($approved, 'Already verified or missing.')];
    }

    /**
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function processVoucherRedeemChunk(User $actor): array
    {
        if (! $actor->hasEffectivePermission('vouchers.manage')) {
            return $this->permissionDeniedResult('Actor no longer holds voucher management permission.');
        }

        $voucherService = app(ScholarshipVoucherService::class);
        $vouchers = ScholarshipVoucherIssue::query()->with('user')->whereIn('id', $this->recordIds)->where('status', 'issued')->get();
        $approved = [];

        foreach ($vouchers as $voucher) {
            if ($voucherService->redeemIssue((int) $voucher->id, $actor)->status === 'redeemed') {
                $approved[] = ['id' => (int) $voucher->id, 'student' => $voucher->user?->name ?? "Voucher #{$voucher->id}"];
            }
        }

        return ['approved' => $approved, 'skipped' => $this->missingOrIneligibleSkipped($approved, 'Voucher is not redeemable.')];
    }

    /**
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function processVoucherVoidChunk(User $actor): array
    {
        if (! $actor->hasEffectivePermission('vouchers.manage')) {
            return $this->permissionDeniedResult('Actor no longer holds voucher management permission.');
        }

        $reason = trim((string) ($this->context['reason'] ?? 'Bulk void'));
        $voucherService = app(ScholarshipVoucherService::class);
        $vouchers = ScholarshipVoucherIssue::query()->with('user')->whereIn('id', $this->recordIds)->where('status', 'issued')->get();
        $approved = [];

        foreach ($vouchers as $voucher) {
            $voucherService->voidIssue((int) $voucher->id, $actor, $reason);
            $approved[] = ['id' => (int) $voucher->id, 'student' => $voucher->user?->name ?? "Voucher #{$voucher->id}"];
        }

        return ['approved' => $approved, 'skipped' => $this->missingOrIneligibleSkipped($approved, 'Voucher is not voidable.')];
    }

    /**
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function permissionDeniedResult(string $reason): array
    {
        return [
            'approved' => [],
            'skipped' => collect($this->recordIds)
                ->map(fn (int $id): array => ['id' => $id, 'student' => "Record #{$id}", 'reason' => $reason])
                ->all(),
        ];
    }

    /**
     * @param  array<int, array{id: int, student: string}>  $approved
     * @return array<int, array{id: int, student: string, reason: string}>
     */
    private function missingOrIneligibleSkipped(array $approved, string $reason): array
    {
        $approvedIds = array_column($approved, 'id');

        return collect($this->recordIds)
            ->reject(fn (int $id): bool => in_array($id, $approvedIds, true))
            ->map(fn (int $id): array => ['id' => $id, 'student' => "Record #{$id}", 'reason' => $reason])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{id: int, student: string, reason: string}>  $skipped
     */
    private function recordChunkResult(
        int $bulkRunId,
        int $approvedCount,
        int $skippedCount,
        array $skipped,
        string $chunkKey,
    ): void {
        DB::transaction(function () use ($bulkRunId, $approvedCount, $skippedCount, $skipped, $chunkKey): void {
            $run = ScholarshipBulkRun::query()->whereKey($bulkRunId)->lockForUpdate()->first();

            if ($run === null) {
                return;
            }

            $processedChunks = is_array($run->processed_chunks) ? $run->processed_chunks : [];

            if (in_array($chunkKey, $processedChunks, true)) {
                return;
            }

            $processedChunks[] = $chunkKey;

            $existingReasons = is_array($run->skipped_reasons) ? $run->skipped_reasons : [];
            $mergedReasons = array_slice([...$existingReasons, ...$skipped], 0, 50);

            $run->forceFill([
                'processed_count' => $run->processed_count + $approvedCount + $skippedCount,
                'approved_count' => $run->approved_count + $approvedCount,
                'skipped_count' => $run->skipped_count + $skippedCount,
                'skipped_reasons' => $mergedReasons,
                'processed_chunks' => $processedChunks,
            ])->save();
        });
    }

    public function failed(?Throwable $exception): void
    {
        ScholarshipBulkRun::query()
            ->whereKey($this->bulkRunId)
            ->whereIn('status', ['queued', 'processing'])
            ->update([
                'status' => 'failed',
                'finished_at' => now(),
            ]);

        if ($exception !== null) {
            report($exception);
        }
    }
}
