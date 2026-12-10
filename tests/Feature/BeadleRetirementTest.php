<?php

use App\Livewire\AdminGratisHours;
use App\Livewire\StudentDutyAssignments;
use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GratisHour;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\StudentComplianceService;
use App\Services\StudentDutyAssignmentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function beadleRetirementUser(string $role): User
{
    $user = User::factory()->create();
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function beadleRetirementTerm(): AcademicTerm
{
    return AcademicTerm::factory()->create([
        'is_active' => true,
    ]);
}

test('beadle is no longer an assignable duty type', function (): void {
    $operator = beadleRetirementUser('scholarship_head');
    $student = beadleRetirementUser('student');
    $term = beadleRetirementTerm();
    $student->academicTerms()->attach($term->id);

    expect(StudentDutyAssignment::TYPES)->toBe(['regular_duty', 'advance_duty']);

    expect(fn (): StudentDutyAssignment => app(StudentDutyAssignmentService::class)->assign(
        $student,
        $term,
        'beadle',
        null,
        null,
        null,
        null,
        null,
        $operator,
    ))->toThrow(ValidationException::class);
});

test('legacy beadle rows remain readable but do not count as active gratis hours', function (): void {
    $operator = beadleRetirementUser('scholarship_head');
    $student = beadleRetirementUser('student');
    $term = beadleRetirementTerm();
    $student->academicTerms()->attach($term->id);
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'beadle',
        'assigned_by' => $operator->id,
    ]);
    $entry = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 12,
        'verified_by' => $operator->id,
        'verified_at' => now(),
        'duty_type' => 'beadle_credit',
    ]);

    $breakdown = app(StudentComplianceService::class)->gratisHourBreakdown($student, $term->id);

    expect($assignment->fresh()->duty_type)->toBe('beadle')
        ->and($assignment->hourEntryType())->toBe('beadle_credit')
        ->and($breakdown['totalHours'])->toBe(0.0)
        ->and($breakdown['verifiedHours'])->toBe(0.0)
        ->and(app(StudentComplianceService::class)->totalGratisHours($student, $term->id))->toBe(0.0)
        ->and(app(StudentComplianceService::class)->totalSubmittedGratisHours($student, $term->id))->toBe(0.0)
        ->and($breakdown['entries']->contains($entry))->toBeTrue()
        ->and($entry->fresh()->dutyTypeLabel())->toBe('Historical Duty');
});

test('legacy beadle hours do not satisfy batched updating compliance', function (): void {
    $student = beadleRetirementUser('student');
    $term = beadleRetirementTerm();
    $student->academicTerms()->attach($term->id);
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'beadle',
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_at' => now(),
        'duty_type' => 'beadle_credit',
    ]);
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Historical compliance test',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_at' => now(),
    ]);
    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDay()->toDateString(),
        'attended' => true,
        'verified_at' => now(),
    ]);
    $rules = ScholarshipRuleSet::createPublished(
        $term->id,
        ScholarshipApplicationPurpose::UpdatingMidterm->value,
        [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 0,
            'caregroup_required_count' => 0,
            'devotion_required_months' => 0,
            'maximum_gwa' => 2.50,
            'configuration' => ['approval_policy' => 'confirmed'],
        ],
    );

    expect(app(StudentComplianceService::class)->incompleteUpdatingComplianceCount(
        [$student->id],
        $term->id,
        $rules,
    ))->toBe(1);
});

test('legacy beadle assignments render as read-only historical records', function (): void {
    $operator = beadleRetirementUser('scholarship_head');
    $student = beadleRetirementUser('student');
    $term = beadleRetirementTerm();
    $student->academicTerms()->attach($term->id);
    StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'beadle',
        'assigned_by' => $operator->id,
    ]);

    Livewire::actingAs($operator)
        ->test(StudentDutyAssignments::class)
        ->assertSee('Historical duty')
        ->assertDontSee('Beadle')
        ->call('openAssignmentModal', $student->id)
        ->assertHasErrors('studentId')
        ->assertSet('showAssignmentModal', false);
});

test('legacy beadle credits cannot be created, edited, verified, unverified, or deleted', function (): void {
    $operator = beadleRetirementUser('scholarship_head');
    $student = beadleRetirementUser('student');
    $term = beadleRetirementTerm();
    $student->academicTerms()->attach($term->id);
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'beadle',
        'assigned_by' => $operator->id,
    ]);
    $entry = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 4,
        'verified_by' => $operator->id,
        'verified_at' => now(),
        'duty_type' => 'beadle_credit',
    ]);

    $blocked = function (string $method) use ($operator, $student, $entry): void {
        $component = Livewire::actingAs($operator)->test(AdminGratisHours::class);

        if ($method === 'save') {
            $component
                ->call('openCreateModal')
                ->set('userId', (string) $student->id)
                ->set('hours', '1')
                ->call('save');
        } elseif ($method === 'proceedDelete') {
            $component
                ->set('pendingDeleteEntryId', $entry->id)
                ->call($method);
        } else {
            $component->call($method, $entry->id);
        }

        $component->assertHasErrors('entry');
    };

    foreach (['save', 'openEditModal', 'verifyEntry', 'unverifyEntry', 'confirmDelete', 'proceedDelete'] as $method) {
        $blocked($method);
    }

    expect(GratisHour::query()->count())->toBe(1)
        ->and(GratisHour::query()->findOrFail($entry->id)->verified_at)->not->toBeNull();
});

test('the retired beadle queue and permission are not published', function (): void {
    expect(app('router')->has('admin.queues.beadle-credits'))->toBeFalse();
    expect(Permission::query()->where('name', 'beadle.credits.approve')->exists())->toBeFalse();
});

test('admin menus omit the retired beadle queue', function (): void {
    foreach (['admin', 'superadmin'] as $role) {
        $operator = beadleRetirementUser($role);
        $labels = collect(app(NavigationService::class)->menuFor($operator))->flatten()->all();

        expect($labels)->not->toContain('Beadle Credit Queue');
    }
});
