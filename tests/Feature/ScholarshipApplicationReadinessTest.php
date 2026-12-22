<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ScholarshipApplicationReadinessService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function readinessStudent(string $code): User
{
    $student = User::factory()->create([
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $student->assignRole('student');

    return $student->fresh();
}

function readinessRules(string $purpose): ScholarshipRuleSet
{
    return ScholarshipRuleSet::createPublished(
        AcademicTerm::activeId(),
        $purpose,
        [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
            'configuration' => ['approval_policy' => 'confirmed'],
        ],
    );
}

function readinessSnapshot(ScholarshipRuleSet $rules, string $purpose): array
{
    return [
        'purpose' => $purpose,
        'term_id' => AcademicTerm::activeId(),
        'rule_set' => $rules->snapshot(),
        'evaluated_at' => now()->toIso8601String(),
        'policy_pending' => false,
        'requirements_complete' => true,
        'requirements' => [],
    ];
}

function readinessUpdatingApplication(User $student, ScholarshipRuleSet $rules): UpdatingApplication
{
    $purpose = (string) $rules->purpose;
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    return UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => readinessSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);
}

test('complete Updating evidence is automatically categorized as ready', function (): void {
    $student = readinessStudent('READINESS-READY');
    $rules = readinessRules(ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $application = readinessUpdatingApplication($student, $rules);
    $termId = AcademicTerm::activeId();
    $verifier = readinessStudent('READINESS-VERIFIER');
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $termId,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-READINESS-001',
    ]);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'duty_type' => 'advance_duty',
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $termId,
            'title' => 'Readiness Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);
        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'meeting_date' => now()->subDays($index)->toDateString(),
            'attended' => true,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 4) as $month) {
        DevotionVerification::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'month_number' => $month,
            'status' => 'verified',
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'source' => 'cell_leader',
        ]);
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'gwa' => 2.50,
    ]);

    $result = app(ScholarshipApplicationReadinessService::class)->evaluate($application->fresh());

    expect($result['state'])->toBe('ready')
        ->and($result['is_ready'])->toBeTrue()
        ->and($result['blocking_reasons'])->toBeEmpty()
        ->and($result['rule_version'])->toBe($rules->version);
});

test('missing Gratis hours is categorized as incomplete using configured targets', function (): void {
    $student = readinessStudent('READINESS-INCOMPLETE');
    $rules = readinessRules(ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $application = readinessUpdatingApplication($student, $rules);

    $result = app(ScholarshipApplicationReadinessService::class)->evaluate($application);

    expect($result['state'])->toBe('incomplete')
        ->and($result['is_ready'])->toBeFalse()
        ->and($result['blocking_reasons'])->toContain('Gratis hours: 0/60 verified.');
});

test('pending attendance evidence is categorized as awaiting verification', function (): void {
    $student = readinessStudent('READINESS-PENDING');
    $rules = readinessRules(ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $application = readinessUpdatingApplication($student, $rules);
    $termId = AcademicTerm::activeId();

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $termId,
            'title' => 'Pending Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);
        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'meeting_date' => now()->subDays($index)->toDateString(),
            'attended' => true,
        ]);
    }

    $result = app(ScholarshipApplicationReadinessService::class)->evaluate($application);

    expect($result['state'])->toBe('awaiting_verification')
        ->and($result['blocking_reasons'])->toContain('Fellowship attendance: 4/4 attended; verification is pending.')
        ->and($result['blocking_reasons'])->toContain('Caregroup attendance: 8/8 attended; verification is pending.');
});

test('a rejected Renewal document is categorized as needing attention', function (): void {
    $student = readinessStudent('READINESS-REJECTED');
    $purpose = ScholarshipApplicationPurpose::Renewal->value;
    $rules = readinessRules($purpose);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => readinessSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);
    RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'gradeslip',
        'original_name' => 'gradeslip.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => hash('sha256', 'gradeslip'),
        'provider' => 'filesystem',
        'provider_key' => 'readiness/gradeslip.pdf',
        'provider_metadata' => [],
        'status' => 'rejected',
        'submitted_by' => $student->id,
        'review_notes' => 'Unreadable document.',
    ]);

    $result = app(ScholarshipApplicationReadinessService::class)->evaluate($request->fresh());

    expect($result['state'])->toBe('needs_attention')
        ->and($result['blocking_reasons'])->toContain('Gradeslip was rejected; a replacement is required.');
});

test('Updating queue displays readiness labels and filters the pending list', function (): void {
    $assistant = User::factory()->create([
        'user_code' => 'READINESS-ASSISTANT',
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($assistant, 'scholarship_assistant');
    $student = readinessStudent('READINESS-QUEUE-STUDENT');
    $application = readinessUpdatingApplication(
        $student,
        readinessRules(ScholarshipApplicationPurpose::UpdatingMidterm->value),
    );

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->assertSee('Incomplete')
        ->set('readinessFilter', 'incomplete')
        ->assertSee($application->user->name)
        ->assertSee('Gratis hours: 0/60 verified.');
});
