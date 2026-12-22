<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ScholarshipApplicationReadinessService;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function updatingEfficiencyFixtures(int $count, string $status = 'pending_review'): array
{
    $reviewer = User::factory()->create();
    assignTestPrimaryRole($reviewer, 'scholarship_assistant');
    $term = AcademicTerm::active();
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 1,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $reviewer->id);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);
    $applications = collect(range(1, $count))->map(function (int $index) use ($term, $purpose, $rules, $cycle, $status): UpdatingApplication {
        $student = User::factory()->create(['name' => 'Efficiency Student '.$index]);
        $student->academicTerms()->attach($term->id);

        return UpdatingApplication::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'scholarship_cycle_id' => $cycle->id,
            'scholarship_rule_set_id' => $rules->id,
            'status' => $status,
            'rule_snapshot' => $rules->snapshot(),
            'evaluation_snapshot' => [
                'purpose' => $purpose,
                'term_id' => $term->id,
                'rule_set' => $rules->snapshot(),
                'evaluated_at' => now()->toIso8601String(),
                'policy_pending' => false,
                'requirements_complete' => true,
                'requirements' => [],
            ],
            'submitted_at' => now(),
        ]);
    });

    return compact('reviewer', 'term', 'rules', 'cycle', 'applications');
}

function readyStateForUpdatingBulkTest(bool $ready = true): array
{
    return [
        'state' => $ready ? 'ready' : 'incomplete',
        'label' => $ready ? 'Ready to approve' : 'Incomplete',
        'is_ready' => $ready,
        'rule_version' => 1,
        'snapshot_integrity' => 'valid',
        'current_snapshot' => ['policy_pending' => false],
        'requirements' => [],
        'blocking_reasons' => $ready ? [] : ['Requirements have changed.'],
    ];
}

test('Quick Approve is offered and works for ready submitted applications', function (): void {
    ['reviewer' => $reviewer] = updatingEfficiencyFixtures(1, 'submitted');
    $application = UpdatingApplication::query()->firstOrFail();
    $readiness = $this->mock(ScholarshipApplicationReadinessService::class);
    $readiness->shouldReceive('evaluate')->andReturn(readyStateForUpdatingBulkTest());
    $review = $this->mock(ScholarshipReviewService::class);
    $review->shouldReceive('approveUpdating')
        ->once()
        ->withArgs(fn (UpdatingApplication $item, User $actor): bool => $item->is($application) && $actor->is($reviewer))
        ->andReturnUsing(function (UpdatingApplication $item): UpdatingApplication {
            $item->forceFill(['status' => 'approved', 'approval_source' => 'manual'])->save();

            return $item->fresh();
        });

    Livewire::actingAs($reviewer)
        ->test(UpdatingApprovalQueue::class)
        ->assertSee('Quick Approve')
        ->call('quickApprove', $application->id);

    expect($application->fresh()->status)->toBe('approved');
});

test('Approve all ready previews the current filtered count and processes bounded chunks of 25', function (): void {
    ['reviewer' => $reviewer, 'applications' => $applications] = updatingEfficiencyFixtures(26);
    $readiness = $this->mock(ScholarshipApplicationReadinessService::class);
    $readiness->shouldReceive('evaluate')->andReturn(readyStateForUpdatingBulkTest());
    $review = $this->mock(ScholarshipReviewService::class);
    $review->shouldReceive('bulkApproveUpdating')
        ->twice()
        ->andReturnUsing(function (array $ids): array {
            return [
                'requested' => count($ids),
                'approved' => collect($ids)->map(fn (int $id): array => ['id' => $id, 'student' => 'Student'])->all(),
                'skipped' => [],
            ];
        });

    $component = Livewire::actingAs($reviewer)->test(UpdatingApprovalQueue::class)
        ->call('prepareApproveAllReady')
        ->assertSet('approveAllReadyCount', 26)
        ->assertSet('showBulkApprovalModal', true)
        ->assertSee('Manually approve 26 ready');

    $component->call('bulkApprove')
        ->assertSet('bulkResult.pending', 1)
        ->assertSee('Continue processing');
    $component->call('bulkApprove')
        ->assertSet('bulkApprovalInProgress', false)
        ->assertSet('bulkResult.pending', 0);

    expect($applications)->toHaveCount(26);
});

test('Approve all ready lives inside the hidden Bulk action menu instead of a standalone toolbar button', function (): void {
    ['reviewer' => $reviewer, 'applications' => $applications] = updatingEfficiencyFixtures(3);
    $readiness = $this->mock(ScholarshipApplicationReadinessService::class);
    $readiness->shouldReceive('evaluate')->andReturn(readyStateForUpdatingBulkTest());

    $component = Livewire::actingAs($reviewer)->test(UpdatingApprovalQueue::class)
        ->assertDontSee('Approve all ready')
        ->set('selectedItemIds', $applications->take(2)->pluck('id')->map(fn ($id): int => (int) $id)->all())
        ->assertSee('Manual bulk approval (matching filters)');

    expect($component->html())->toMatch('/<ui-dropdown[^>]*data-bulk-action-dropdown.*?wire:click="prepareApproveAllReady".*?<\/ui-dropdown>/s');
});

test('Approve all ready honors the current status filter', function (): void {
    ['reviewer' => $reviewer, 'applications' => $applications] = updatingEfficiencyFixtures(2);
    $applications->first()->forceFill(['status' => 'submitted'])->save();
    $readiness = $this->mock(ScholarshipApplicationReadinessService::class);
    $readiness->shouldReceive('evaluate')->andReturn(readyStateForUpdatingBulkTest());

    Livewire::actingAs($reviewer)->test(UpdatingApprovalQueue::class)
        ->set('statusFilter', 'submitted')
        ->call('prepareApproveAllReady')
        ->assertSet('approveAllReadyCount', 1)
        ->assertSet('selectedItemIds', [$applications->first()->id]);
});

test('Updating queue uses the shared three day overdue rule and shows days waiting', function (): void {
    ['reviewer' => $reviewer, 'applications' => $applications] = updatingEfficiencyFixtures(1);
    $applications->first()->forceFill(['submitted_at' => now()->subDays(4)])->save();

    Livewire::actingAs($reviewer)->test(UpdatingApprovalQueue::class)
        ->set('overdueFilter', 'overdue')
        ->assertSee('4d waiting')
        ->assertSee('View: Waiting > 3d');
});

test('page selection includes applications even when they are incomplete', function (): void {
    ['reviewer' => $reviewer, 'applications' => $applications] = updatingEfficiencyFixtures(2);
    $readiness = $this->mock(ScholarshipApplicationReadinessService::class);
    $readiness->shouldReceive('evaluate')->andReturn(readyStateForUpdatingBulkTest(false));

    $component = Livewire::actingAs($reviewer)
        ->test(UpdatingApprovalQueue::class)
        ->set('selectPage', true)
        ->assertSet('selectPage', true);

    expect($component->get('selectedItemIds'))
        ->toEqualCanonicalizing($applications->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
});

test('ready page selection includes every ready application on the current page', function (): void {
    ['reviewer' => $reviewer, 'applications' => $applications] = updatingEfficiencyFixtures(2);
    $readiness = $this->mock(ScholarshipApplicationReadinessService::class);
    $readiness->shouldReceive('evaluate')->andReturn(readyStateForUpdatingBulkTest());

    $component = Livewire::actingAs($reviewer)
        ->test(UpdatingApprovalQueue::class)
        ->set('selectPage', true)
        ->assertSet('selectPage', true);

    expect($component->get('selectedItemIds'))
        ->toEqualCanonicalizing($applications->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
});

test('a readiness change after the preview skips that row and records the skip', function (): void {
    ['reviewer' => $reviewer, 'applications' => $applications] = updatingEfficiencyFixtures(2);
    $firstId = (int) $applications->first()->id;
    $readinessChanged = false;
    $readiness = $this->mock(ScholarshipApplicationReadinessService::class);
    $readiness->shouldReceive('evaluate')->andReturnUsing(
        function (UpdatingApplication $item) use (&$readinessChanged, $firstId): array {
            return readyStateForUpdatingBulkTest(
                ! ($readinessChanged && (int) $item->id === $firstId),
            );
        },
    );
    $review = $this->mock(ScholarshipReviewService::class);
    $review->shouldReceive('bulkApproveUpdating')
        ->once()
        ->withArgs(fn (array $ids): bool => count($ids) === 1 && ! in_array($applications->first()->id, $ids, true))
        ->andReturn(['requested' => 1, 'approved' => [['id' => $applications->last()->id, 'student' => 'Ready Student']], 'skipped' => []]);

    $component = Livewire::actingAs($reviewer)->test(UpdatingApprovalQueue::class)
        ->call('prepareApproveAllReady');
    $readinessChanged = true;
    $component->call('bulkApprove');

    expect(data_get($component->get('bulkResult'), 'skipped.0.reason'))
        ->toBe('Requirements have changed.');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'scholarship_bulk_approval_skipped',
        'target_id' => $applications->first()->id,
    ]);
});
