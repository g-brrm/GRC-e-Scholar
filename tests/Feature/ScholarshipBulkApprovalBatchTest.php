<?php

use App\Jobs\ProcessScholarshipBulkApprovalChunkJob;
use App\Models\AcademicTerm;
use App\Models\ScholarshipBulkRun;
use App\Models\User;
use App\Services\ScholarshipBulkApprovalDispatcher;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('dispatcher executes synchronously when selection is at or below sync threshold', function (): void {
    config()->set('scholarship.bulk.sync_threshold', 50);

    $admin = User::factory()->create();
    assignTestPrimaryRole($admin, 'scholarship_head');

    Bus::fake();

    $result = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
        workflow: 'updating',
        recordIds: [1, 2, 3],
        actor: $admin,
        termId: AcademicTerm::activeId(),
    );

    expect($result['mode'])->toBe('sync')
        ->and($result['bulk_run'])->toBeNull()
        ->and($result['requested'])->toBe(3);

    Bus::assertNothingBatched();
});

test('dispatcher queues chunked bus batch when selection exceeds sync threshold', function (): void {
    config()->set('scholarship.bulk.sync_threshold', 2);
    config()->set('scholarship.bulk.chunk_size', 2);

    $admin = User::factory()->create();
    assignTestPrimaryRole($admin, 'scholarship_head');

    Notification::fake();
    Bus::fake();

    $result = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
        workflow: 'updating',
        recordIds: [1, 2, 3, 4, 5],
        actor: $admin,
        termId: AcademicTerm::activeId(),
    );

    expect($result['mode'])->toBe('queued')
        ->and($result['bulk_run'])->toBeInstanceOf(ScholarshipBulkRun::class)
        ->and($result['bulk_run']->requested_count)->toBe(5)
        ->and($result['bulk_run']->status)->toBe('queued');

    Bus::assertBatched(function ($batch): bool {
        return $batch->jobs->count() === 3;
    });
});

test('replaying the same bulk chunk does not double increment run counters', function (): void {
    $admin = User::factory()->create();
    assignTestPrimaryRole($admin, 'scholarship_head');

    $run = ScholarshipBulkRun::query()->create([
        'actor_id' => $admin->id,
        'workflow' => 'unsupported',
        'status' => 'processing',
        'requested_count' => 1,
        'processed_count' => 0,
        'approved_count' => 0,
        'skipped_count' => 0,
        'skipped_reasons' => [],
    ]);
    $job = new ProcessScholarshipBulkApprovalChunkJob(
        bulkRunId: $run->id,
        workflow: 'unsupported',
        recordIds: [999999],
        actorId: $admin->id,
    );

    $job->handle();
    $job->handle();

    expect($run->fresh()->processed_count)->toBe(1)
        ->and($run->fresh()->approved_count)->toBe(0)
        ->and($run->fresh()->skipped_count)->toBe(1)
        ->and($run->fresh()->skipped_reasons)->toHaveCount(1);
});
