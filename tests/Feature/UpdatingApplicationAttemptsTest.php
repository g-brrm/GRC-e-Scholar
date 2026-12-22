<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Livewire\StudentUpdating;
use App\Models\AcademicTerm;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function updatingAttemptScenario(): array
{
    $reviewer = User::factory()->create();
    assignTestPrimaryRole($reviewer, 'scholarship_assistant');

    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 10,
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

    return compact('reviewer', 'student', 'term', 'rules', 'cycle');
}

test('a rejected Updating application can be resubmitted in an open cycle as a numbered attempt', function (): void {
    ['reviewer' => $reviewer, 'student' => $student, 'cycle' => $cycle] = updatingAttemptScenario();
    $applications = app(ScholarshipApplicationService::class);
    $application = $applications->submitUpdating($student, $cycle);

    app(ScholarshipReviewService::class)->reject($application, $reviewer, 'Please complete the missing requirements.');

    $resubmitted = $applications->submitUpdating($student, $cycle);

    expect($resubmitted->id)->toBe($application->id)
        ->and($resubmitted->attempt_number)->toBe(2)
        ->and($resubmitted->status)->toBe('pending_review')
        ->and($resubmitted->attempts()->orderBy('attempt_number')->pluck('attempt_number')->all())->toBe([1, 2])
        ->and($resubmitted->attempts()->where('attempt_number', 1)->value('status'))->toBe('rejected')
        ->and($resubmitted->attempts()->where('attempt_number', 1)->value('review_notes'))
        ->toBe('Please complete the missing requirements.')
        ->and($resubmitted->attempts()->where('attempt_number', 2)->value('status'))->toBe('pending_review');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'updating_resubmitted',
        'target_id' => $application->id,
    ]);
});

test('a rejected Updating application cannot be resubmitted after its cycle closes', function (): void {
    ['reviewer' => $reviewer, 'student' => $student, 'cycle' => $cycle] = updatingAttemptScenario();
    $applications = app(ScholarshipApplicationService::class);
    $application = $applications->submitUpdating($student, $cycle);
    app(ScholarshipReviewService::class)->reject($application, $reviewer, 'Correct the submitted information.');
    $cycle->forceFill(['closes_at' => now()->subMinute()])->save();

    expect(fn () => $applications->submitUpdating($student, $cycle->fresh()))
        ->toThrow(ValidationException::class);

    $this->assertDatabaseCount('updating_application_attempts', 1);
});

test('Updating rejection requires a reason and exposes one click presets with editable text', function (): void {
    ['reviewer' => $reviewer, 'student' => $student, 'cycle' => $cycle] = updatingAttemptScenario();
    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);

    expect(fn () => app(ScholarshipReviewService::class)->reject($application, $reviewer, '   '))
        ->toThrow(ValidationException::class);

    Livewire::actingAs($reviewer)
        ->test(UpdatingApprovalQueue::class)
        ->call('setRejectionReasonPreset', 'missing_requirements')
        ->assertSet('rejectionReason', 'One or more scholarship requirements are incomplete. Please review the checklist and resubmit.');
});

test('reviewers see the current Updating attempt number', function (): void {
    ['reviewer' => $reviewer, 'student' => $student, 'cycle' => $cycle] = updatingAttemptScenario();
    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);
    app(ScholarshipReviewService::class)->reject($application, $reviewer, 'Please correct the requirements.');
    app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);

    Livewire::actingAs($reviewer)
        ->test(UpdatingApprovalQueue::class)
        ->assertSee('Attempt 2');
});

test('students can resubmit a rejected Updating application from the cycle page while it is open', function (): void {
    ['reviewer' => $reviewer, 'student' => $student, 'cycle' => $cycle] = updatingAttemptScenario();
    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);
    app(ScholarshipReviewService::class)->reject($application, $reviewer, 'Please complete the missing requirements.');

    Livewire::actingAs($student)
        ->test(StudentUpdating::class)
        ->assertSee('Resubmit Update')
        ->assertSee('Please complete the missing requirements.')
        ->call('submit', $cycle->id)
        ->assertHasNoErrors();

    expect($application->fresh()->attempt_number)->toBe(2);
});
