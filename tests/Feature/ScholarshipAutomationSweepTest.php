<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipAutomationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function automationSweepScenario(bool $hasPolicy = true): array
{
    $admin = User::factory()->create();
    assignTestPrimaryRole($admin, 'scholarship_head');
    $student = User::factory()->create();
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 10,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.50,
        'configuration' => $hasPolicy ? ['approval_policy' => 'confirmed'] : [],
    ], $admin->id);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
        'auto_approve_updating' => false,
    ]);

    return compact('admin', 'student', 'term', 'rules', 'cycle');
}

function completeAutomationSweepEvidence(User $student, AcademicTerm $term, User $verifier): void
{
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'AUTO-SWEEP-'.str_pad((string) $student->id, 5, '0', STR_PAD_LEFT),
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 10,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Automation sweep fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
    ]);
    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDays(2)->toDateString(),
        'attended' => true,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
    ]);
    DevotionVerification::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'source' => 'cell_leader',
    ]);
    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'gwa' => 2.00,
    ]);
}

test('the automation sweep approves a ready Updating application through the existing policy gate', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = automationSweepScenario();
    completeAutomationSweepEvidence($student, $term, $admin);

    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);
    expect($application->fresh()->status)->toBe('submitted');

    $cycle->forceFill(['auto_approve_updating' => true])->save();

    $result = app(ScholarshipAutomationService::class)->sweep();

    expect($application->fresh()->status)->toBe('approved')
        ->and($application->fresh()->approval_source)->toBe('system_auto')
        ->and($result['updating']['approved'])->toBe(1)
        ->and($result['updating']['needs_review'])->toBe(0);
});

test('the automation sweep leaves incomplete records pending and reports them for review', function (): void {
    ['student' => $student, 'cycle' => $cycle] = automationSweepScenario(false);
    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);
    $cycle->forceFill(['auto_approve_updating' => true])->save();

    $result = app(ScholarshipAutomationService::class)->sweep();

    expect($application->fresh()->status)->toBe('pending_review')
        ->and($result['updating']['approved'])->toBe(0)
        ->and($result['updating']['needs_review'])->toBe(1)
        ->and($result['updating']['reasons'])->not->toBeEmpty();
});

test('the automation kill switch leaves eligible applications unchanged', function (): void {
    ['student' => $student, 'cycle' => $cycle] = automationSweepScenario();
    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);
    $cycle->forceFill(['auto_approve_updating' => true])->save();
    config()->set('scholarship.automation.enabled', false);

    $result = app(ScholarshipAutomationService::class)->sweep();

    expect($application->fresh()->status)->toBe('pending_review')
        ->and($result['status'])->toBe('disabled')
        ->and($result['updating']['approved'])->toBe(0);
});

test('the new automation command is registered and scheduled', function (): void {
    expect(Artisan::all())->toHaveKey('scholarship:auto-verify-ready');

    $scheduled = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains((string) $event->command, 'scholarship:auto-verify-ready'));

    expect($scheduled)->not->toBeNull()
        ->and($scheduled->expression)->toBe('0 * * * *');
});
