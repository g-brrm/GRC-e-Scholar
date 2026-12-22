<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\StudentComplianceService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

test('the default compliance contract counts verified hours from the assigned duty track', function (): void {
    $student = User::factory()->create();
    $term = AcademicTerm::active();

    expect($term)->not->toBeNull();

    $termId = $term->id;
    $rules = ScholarshipRuleSet::current();
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $termId,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-COMPLIANCE-001',
    ]);

    expect($rules->gratis_required_hours)->toBe(60)
        ->and($rules->fellowship_required_count)->toBe(4)
        ->and($rules->caregroup_required_count)->toBe(8)
        ->and($rules->devotion_required_months)->toBe(4)
        ->and($rules->maximum_gwa)->toBe(2.5);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_at' => now(),
        'duty_type' => 'advance_duty',
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $termId,
            'title' => 'Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);

        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'meeting_date' => now()->subDays($index + 10)->toDateString(),
            'attended' => true,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 4) as $month) {
        DevotionNotebook::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'month_number' => $month,
            'submission_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_at' => now(),
        ]);
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_at' => now(),
        'gwa' => 2.50,
    ]);

    $checklist = collect(app(StudentComplianceService::class)->complianceChecklist($student, $termId));

    expect($checklist->where('key', 'gratis_hours')->first()['isComplete'])->toBeTrue()
        ->and($checklist->where('key', 'fellowship')->first()['isComplete'])->toBeTrue()
        ->and($checklist->where('key', 'caregroup')->first()['isComplete'])->toBeTrue()
        ->and($checklist->where('key', 'devotion_notebook')->first()['isComplete'])->toBeTrue()
        ->and($checklist->where('key', 'grade_slip')->first()['isComplete'])->toBeTrue();

    $student->gradeSlipSubmissions()->update(['gwa' => 2.51]);

    expect(collect(app(StudentComplianceService::class)->complianceChecklist($student, $termId))
        ->where('key', 'grade_slip')
        ->first()['isComplete'])->toBeFalse();
});

test('batched Updating compliance matches the per-scholar contract with bounded queries', function (): void {
    $term = AcademicTerm::active();
    $completeStudent = User::factory()->create();
    $incompleteStudent = User::factory()->create();
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished(
        $term->id,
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
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $completeStudent->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-COMPLIANCE-002',
    ]);

    GratisHour::query()->create([
        'user_id' => $completeStudent->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_at' => now(),
        'duty_type' => 'advance_duty',
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $term->id,
            'title' => 'Batch Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);
        FellowshipAttendance::query()->create([
            'user_id' => $completeStudent->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $completeStudent->id,
            'academic_term_id' => $term->id,
            'meeting_date' => now()->subDays($index + 10)->toDateString(),
            'attended' => true,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 4) as $month) {
        DevotionNotebook::query()->create([
            'user_id' => $completeStudent->id,
            'academic_term_id' => $term->id,
            'month_number' => $month,
            'submission_date' => now()->toDateString(),
            'status' => 'approved',
        ]);
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $completeStudent->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_at' => now(),
        'gwa' => 2.50,
    ]);

    $service = app(StudentComplianceService::class);
    $expected = collect([$completeStudent, $incompleteStudent])
        ->filter(function (User $student) use ($service, $term, $purpose, $rules): bool {
            $snapshot = $service->evaluationSnapshot($student, $term->id, $purpose, $rules);

            return (bool) ($snapshot['policy_pending'] ?? true)
                || ! (bool) ($snapshot['requirements_complete'] ?? false);
        })
        ->count();

    $queries = 0;
    DB::listen(static function () use (&$queries): void {
        $queries++;
    });

    $actual = $service->incompleteUpdatingComplianceCount(
        [$completeStudent->id, $incompleteStudent->id],
        $term->id,
        $rules,
    );

    expect($actual)->toBe($expected)
        ->and($queries)->toBeLessThan(12);
});

test('rules are resolved by academic term and application purpose', function (): void {
    $term = AcademicTerm::active();

    expect($term)->not->toBeNull();

    $renewalRules = ScholarshipRuleSet::createPublished(
        $term->id,
        ScholarshipApplicationPurpose::Renewal->value,
        [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
        ],
    );

    expect(ScholarshipRuleSet::forTermAndPurpose($term->id, ScholarshipApplicationPurpose::Renewal->value)?->id)
        ->toBe($renewalRules->id)
        ->and(ScholarshipRuleSet::forTermAndPurpose($term->id, ScholarshipApplicationPurpose::UpdatingMidterm->value))
        ->toBeNull();
});

test('missing scoped rules never fall through to another term or purpose', function (): void {
    $term = AcademicTerm::active();
    $otherTerm = AcademicTerm::query()->create([
        'academic_year_start' => 2030,
        'academic_year_end' => 2031,
        'semester' => '1st Semester',
        'starts_on' => '2030-06-01',
        'ends_on' => '2030-10-31',
        'is_active' => false,
    ]);

    ScholarshipRuleSet::query()
        ->whereNull('academic_term_id')
        ->whereNull('purpose')
        ->update(['is_active' => false]);

    ScholarshipRuleSet::createPublished(
        $otherTerm->id,
        ScholarshipApplicationPurpose::Renewal->value,
        [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
        ],
    );

    expect(fn (): ScholarshipRuleSet => ScholarshipRuleSet::resolveFor(
        $term->id,
        ScholarshipApplicationPurpose::UpdatingMidterm->value,
    ))->toThrow(ModelNotFoundException::class);
});
