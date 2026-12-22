<?php

namespace App\Services;

use App\Jobs\ProcessScholarshipBulkApprovalChunkJob;
use App\Models\ScholarshipBulkRun;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Throwable;

class ScholarshipBulkApprovalDispatcher
{
    /**
     * Dispatch bulk approval synchronously for small selections or as a chunked
     * queued batch for large selections (> config('scholarship.bulk.sync_threshold')).
     *
     * @param  array<int, int|string>  $recordIds
     * @param  array<string, mixed>  $context
     * @return array{
     *     mode: 'sync'|'queued',
     *     bulk_run: ScholarshipBulkRun|null,
     *     requested: int,
     *     approved: array<int, array{id: int, student: string}>,
     *     skipped: array<int, array{id: int, student: string, reason: string}>
     * }
     */
    public function dispatch(
        string $workflow,
        array $recordIds,
        User $actor,
        ?int $termId = null,
        array $context = [],
        bool $forceAsync = false,
    ): array {
        $ids = collect($recordIds)
            ->filter(fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $syncThreshold = max(1, (int) config('scholarship.bulk.sync_threshold', 50));

        if (! $forceAsync && count($ids) <= $syncThreshold) {
            $result = $this->runSync($workflow, $ids, $actor, $context);

            return [
                'mode' => 'sync',
                'bulk_run' => null,
                'requested' => count($ids),
                'approved' => $result['approved'],
                'skipped' => $result['skipped'],
            ];
        }

        if ($ids === []) {
            return [
                'mode' => 'sync',
                'bulk_run' => null,
                'requested' => 0,
                'approved' => [],
                'skipped' => [],
            ];
        }

        $chunkSize = max(1, (int) config('scholarship.bulk.chunk_size', 50));
        $run = ScholarshipBulkRun::query()->create([
            'actor_id' => $actor->id,
            'workflow' => $workflow,
            'academic_term_id' => $termId,
            'status' => 'queued',
            'requested_count' => count($ids),
            'processed_count' => 0,
            'approved_count' => 0,
            'skipped_count' => 0,
            'skipped_reasons' => [],
            'started_at' => now(),
        ]);

        $jobs = collect(array_chunk($ids, $chunkSize))
            ->map(fn (array $chunk): ProcessScholarshipBulkApprovalChunkJob => new ProcessScholarshipBulkApprovalChunkJob(
                bulkRunId: (int) $run->id,
                workflow: $workflow,
                recordIds: $chunk,
                actorId: (int) $actor->id,
                context: $context,
            ))
            ->all();

        $runId = (int) $run->id;
        $actorId = (int) $actor->id;
        $workflowLabel = ucfirst(str_replace('_', ' ', $workflow));

        try {
            $batch = Bus::batch($jobs)
                ->name("scholarship-bulk-{$workflow}-{$runId}")
                ->allowFailures()
                ->finally(function (Batch $batch) use ($runId, $actorId, $workflowLabel): void {
                    $finalRun = ScholarshipBulkRun::query()->find($runId);

                    if ($finalRun === null) {
                        return;
                    }

                    $status = $finalRun->status === 'failed'
                        || $batch->hasFailures()
                        || $finalRun->processed_count < $finalRun->requested_count
                        ? 'failed'
                        : 'completed';

                    $finalRun->forceFill([
                        'status' => $status,
                        'finished_at' => now(),
                    ])->save();

                    $recipient = User::query()->find($actorId);

                    if ($recipient === null) {
                        return;
                    }

                    try {
                        $recipient->notify(new StudentPortalNotification(
                            title: "{$workflowLabel} bulk approval finished",
                            message: "Approved {$finalRun->approved_count} of {$finalRun->requested_count} records ({$finalRun->skipped_count} skipped).",
                            url: route('scholarship.dashboard'),
                            icon: 'check-circle',
                        ));
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                })
                ->catch(function (Batch $batch, Throwable $e) use ($runId): void {
                    ScholarshipBulkRun::query()->whereKey($runId)->update([
                        'status' => 'failed',
                        'finished_at' => now(),
                    ]);
                })
                ->dispatch();
        } catch (Throwable $exception) {
            $run->forceFill([
                'status' => 'failed',
                'finished_at' => now(),
            ])->save();
            report($exception);
            throw $exception;
        }

        $run->forceFill(['batch_id' => $batch->id])->save();

        return [
            'mode' => 'queued',
            'bulk_run' => $run->fresh(),
            'requested' => count($ids),
            'approved' => [],
            'skipped' => [],
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @param  array<string, mixed>  $context
     * @return array{approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function runSync(string $workflow, array $ids, User $actor, array $context = []): array
    {
        $service = app(ScholarshipReviewService::class);

        if ($workflow === 'renewal') {
            return $service->bulkApproveRenewal(
                $ids,
                $actor,
                (bool) ($context['auto_verify_pending_docs'] ?? false)
                    && $actor->hasEffectivePermission('scholarship.documents.review'),
            );
        }

        if ($workflow === 'updating') {
            return $service->bulkApproveUpdating($ids, $actor);
        }

        return match ($workflow) {
            'grade_slip', 'devotion_notebook', 'gratis_hour', 'fellowship_attendance', 'caregroup_attendance', 'voucher_redeem', 'voucher_void' => (function () use ($ids, $actor, $workflow, $context): array {
                $tempRun = ScholarshipBulkRun::query()->create([
                    'actor_id' => $actor->id,
                    'workflow' => $workflow,
                    'status' => 'processing',
                    'requested_count' => count($ids),
                    'processed_count' => 0,
                    'approved_count' => 0,
                    'skipped_count' => 0,
                    'skipped_reasons' => [],
                    'started_at' => now(),
                ]);
                (new ProcessScholarshipBulkApprovalChunkJob(
                    bulkRunId: (int) $tempRun->id,
                    workflow: $workflow,
                    recordIds: $ids,
                    actorId: (int) $actor->id,
                    context: $context,
                ))->handle();
                $tempRun->refresh();
                $tempRun->forceFill(['status' => 'completed', 'finished_at' => now()])->save();

                $approved = [];
                for ($i = 0; $i < $tempRun->approved_count; $i++) {
                    $approved[] = ['id' => 0, 'student' => 'Processed'];
                }

                return [
                    'approved' => $approved,
                    'skipped' => is_array($tempRun->skipped_reasons) ? $tempRun->skipped_reasons : [],
                ];
            })(),
            default => ['approved' => [], 'skipped' => []],
        };
    }
}
