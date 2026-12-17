<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipOverrideDecision;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function updatingOverrideFixture(string $status): UpdatingApplication
{
    $publisher = User::factory()->create();
    assignTestPrimaryRole($publisher, 'scholarship_head');
    $student = User::factory()->create();
    $term = AcademicTerm::active();
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 1,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $publisher->id);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);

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
        'attempt_number' => 1,
    ]);
}

function updatingOverrideActor(string $role): User
{
    $actor = User::factory()->create();
    assignTestPrimaryRole($actor, $role);

    return $actor->fresh();
}

test('positioned reviewers can reopen rejected Updating applications and the reason is preserved', function (string $role): void {
    $application = updatingOverrideFixture('rejected');
    $actor = updatingOverrideActor($role);

    $reopened = app(ScholarshipReviewService::class)->overrideUpdatingDecision(
        $application,
        $actor,
        'reopen',
        'The rejection relied on outdated evidence.',
    );

    expect($reopened->status)->toBe('pending_review');
    $this->assertDatabaseHas('scholarship_override_decisions', [
        'updating_application_id' => $application->id,
        'decision_type' => 'updating_reopened',
        'reason' => 'The rejection relied on outdated evidence.',
        'approved_by' => $actor->id,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'updating_application_reopened',
        'target_id' => $application->id,
    ]);
})->with(['superadmin', 'scholarship_head', 'scholarship_assistant']);

test('positioned reviewers can reverse an approved Updating application with a reason', function (): void {
    $application = updatingOverrideFixture('approved');
    $actor = updatingOverrideActor('scholarship_assistant');

    $reversed = app(ScholarshipReviewService::class)->overrideUpdatingDecision(
        $application,
        $actor,
        'reverse',
        'Approval must be reversed after records reconciliation.',
    );

    expect($reversed->status)->toBe('reversed');
    expect(ScholarshipOverrideDecision::query()
        ->where('updating_application_id', $application->id)
        ->where('decision_type', 'updating_approval_reversed')
        ->value('reason'))
        ->toBe('Approval must be reversed after records reconciliation.');
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'updating_application_approval_reversed',
        'target_id' => $application->id,
    ]);
});

test('decision overrides require a reason and reject invalid source states', function (): void {
    $application = updatingOverrideFixture('rejected');
    $actor = updatingOverrideActor('scholarship_head');
    $service = app(ScholarshipReviewService::class);

    expect(fn () => $service->overrideUpdatingDecision($application, $actor, 'reopen', '  '))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->overrideUpdatingDecision($application, $actor, 'reopen', 'no'))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->overrideUpdatingDecision($application, $actor, 'reverse', 'Reason supplied.'))
        ->toThrow(ValidationException::class);
});

test('unpositioned admins and non-admin roles cannot reopen or reverse Updating decisions', function (string $role): void {
    $application = updatingOverrideFixture('rejected');
    $actor = updatingOverrideActor($role);

    expect(fn () => app(ScholarshipReviewService::class)->overrideUpdatingDecision(
        $application,
        $actor,
        'reopen',
        'A valid reason is supplied.',
    ))->toThrow(HttpException::class);
})->with(['admin', 'employee', 'student']);
