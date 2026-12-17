<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\StudentComplianceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function updatingFastUser(string $role, ?string $position = null): User
{
    $tag = uniqid();
    $user = User::factory()->create([
        'email' => "{$role}-{$tag}@grc-attendance.local",
        'user_code' => strtoupper(substr($role, 0, 3)).'-'.strtoupper(substr($tag, -5)),
        'scholarship_position' => $position,
        'status' => 'active',
    ]);
    $user->syncRoles([$role]);

    return $user->fresh();
}

test('updating queue supports 1-click approve and approveAndNext without redundant confirm modal', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = updatingFastUser('admin', 'assistant');
    $studentA = updatingFastUser('student');
    $studentB = updatingFastUser('student');

    $rules = ScholarshipRuleSet::createPublished(
        $term->id,
        ScholarshipApplicationPurpose::UpdatingMidterm->value,
        [
            'gratis_required_hours' => 1,
            'fellowship_required_count' => 1,
            'caregroup_required_count' => 1,
            'devotion_required_months' => 1,
            'maximum_gwa' => 2.50,
            'configuration' => ['approval_policy' => 'confirmed'],
        ],
        $assistant->id,
    );

    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(6),
        'is_active' => true,
        'created_by' => $assistant->id,
    ]);

    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Updating Fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);

    foreach ([$studentA, $studentB] as $student) {
        $student->academicTerms()->syncWithoutDetaching([$term->id]);
        $assignment = StudentDutyAssignment::query()->create([
            'student_id' => $student->id,
            'academic_term_id' => $term->id,
            'duty_type' => 'advance_duty',
            'paper_reference' => 'ADV-UPD-'.$student->id,
        ]);
        GratisHour::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'student_duty_assignment_id' => $assignment->id,
            'duty_date' => now()->toDateString(),
            'duty_type' => $assignment->hourEntryType(),
            'hours' => 2,
            'verified_by' => $assistant->id,
            'verified_at' => now(),
        ]);
        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
            'verified_by' => $assistant->id,
            'verified_at' => now(),
        ]);
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'meeting_date' => now()->toDateString(),
            'attended' => true,
            'verified_by' => $assistant->id,
            'verified_at' => now(),
        ]);
        DevotionNotebook::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'month_number' => 1,
            'submission_date' => now()->toDateString(),
            'file_path' => 'devotion/m1.pdf',
            'status' => 'approved',
            'verified_by' => $assistant->id,
            'verified_at' => now(),
        ]);
        DevotionVerification::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'month_number' => 1,
            'status' => 'verified',
            'verified_by' => $assistant->id,
            'verified_at' => now(),
        ]);
        GradeSlipSubmission::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'submission_date' => now()->toDateString(),
            'file_path' => 'grade-slips/upd.pdf',
            'status' => 'verified',
            'verified_by' => $assistant->id,
            'verified_at' => now(),
            'gwa' => 1.50,
        ]);
    }

    $appA = UpdatingApplication::query()->create([
        'user_id' => $studentA->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => app(StudentComplianceService::class)->evaluationSnapshot($studentA, $term->id, ScholarshipApplicationPurpose::UpdatingMidterm->value, $rules),
        'submitted_at' => now(),
    ]);

    $appB = UpdatingApplication::query()->create([
        'user_id' => $studentB->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => app(StudentComplianceService::class)->evaluationSnapshot($studentB, $term->id, ScholarshipApplicationPurpose::UpdatingMidterm->value, $rules),
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->call('openReview', $appA->id)
        ->assertDontSee('showConfirmApproveModal', false)
        ->assertSee('wire:click="approveAndNext"', false)
        ->call('approveAndNext')
        ->assertHasNoErrors()
        ->assertSet('reviewingItemId', $appB->id);

    expect($appA->fresh()->status)->toBe('approved');
});
