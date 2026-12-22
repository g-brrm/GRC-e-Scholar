<?php

use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\User;
use App\Services\ScholarshipApplicationReadinessService as ReadinessService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('renewal queue evaluates readiness only for the visible page when showing all readiness', function (): void {
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $reviewer = User::factory()->create();
    assignTestPrimaryRole($reviewer, 'scholarship_head');
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(3),
        'is_active' => true,
    ]);

    foreach (range(1, 2) as $index) {
        $student = User::factory()->create();
        assignTestPrimaryRole($student, 'student');
        RenewalRequest::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'renewal_window_id' => $window->id,
            'status' => 'pending_review',
            'submitted_at' => now()->subMinutes($index),
        ]);
    }

    $readiness = Mockery::mock(ReadinessService::class);
    $readiness->shouldReceive('evaluate')
        ->times(3)
        ->andReturn([
            'state' => 'incomplete',
            'label' => 'Incomplete',
            'is_ready' => false,
            'blocking_reasons' => [],
            'requirements' => [],
            'current_snapshot' => [],
        ]);
    $this->app->instance(ReadinessService::class, $readiness);

    Livewire::actingAs($reviewer->fresh())
        ->test(RenewalApprovalQueue::class)
        ->set('perPage', 1)
        ->assertSet('perPage', 1);
});
