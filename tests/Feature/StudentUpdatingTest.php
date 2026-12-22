<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\StudentUpdating;
use App\Models\AcademicTerm;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function updatingStudent(): User
{
    $student = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $student->assignRole('student');

    return $student->fresh();
}

function openUpdatingCycle(User $staff, User $student, string $purpose): ScholarshipCycle
{
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => null],
    ], $staff->id);

    $opensAt = now('Asia/Manila')->startOfDay()->subDay();

    return app(ScholarshipApplicationService::class)->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => $opensAt,
        'closes_at' => $opensAt->copy()->addDays(6)->endOfDay(),
        'is_active' => true,
    ], $staff);
}

test('students can view an open Updating period and submit once', function (): void {
    $staff = User::factory()->create();
    assignTestPrimaryRole($staff, 'scholarship_assistant');
    $student = updatingStudent();
    $cycle = openUpdatingCycle($staff, $student, ScholarshipApplicationPurpose::UpdatingMidterm->value);

    Livewire::actingAs($student)
        ->test(StudentUpdating::class)
        ->assertSee('Updating Midterm')
        ->assertSee('60 Gratis hours')
        ->assertSee('4 Fellowship attendances')
        ->assertSee('8 Caregroup attendances')
        ->assertSee('4 Devotion months')
        ->assertSee('Apply Update')
        ->assertSee('data-updating-apply', false)
        ->call('submit', $cycle->id)
        ->assertHasNoErrors();

    $application = UpdatingApplication::query()
        ->where('user_id', $student->id)
        ->where('scholarship_cycle_id', $cycle->id)
        ->firstOrFail();

    expect($application->status)->toBe('pending_review')
        ->and($application->rule_snapshot['gratis_required_hours'])->toBe(60)
        ->and($application->evaluation_snapshot['purpose'])->toBe(ScholarshipApplicationPurpose::UpdatingMidterm->value);
});

test('students see Midterm and Finals apply actions when staff creates the periods', function (): void {
    $staff = User::factory()->create();
    assignTestPrimaryRole($staff, 'scholarship_assistant');
    $student = updatingStudent();
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $opensAt = now('Asia/Manila')->startOfDay()->addDays(2);

    foreach ([
        ScholarshipApplicationPurpose::UpdatingMidterm->value,
        ScholarshipApplicationPurpose::UpdatingFinals->value,
    ] as $purpose) {
        ScholarshipRuleSet::createPublished($term->id, $purpose, [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
            'configuration' => ['approval_policy' => null],
        ], $staff->id);

        app(ScholarshipApplicationService::class)->createCycle([
            'academic_term_id' => $term->id,
            'purpose' => $purpose,
            'opens_at' => $opensAt,
            'closes_at' => $opensAt->copy()->addDays(6)->endOfDay(),
            'is_active' => true,
        ], $staff);
    }

    $component = Livewire::actingAs($student)
        ->test(StudentUpdating::class)
        ->assertSee('Updating Midterm')
        ->assertSee('Updating Finals')
        ->assertSee('Apply Update')
        ->assertSee('Applications open');

    expect(substr_count($component->html(), 'Apply Update'))->toBe(2);
});

test('students cannot submit the same Updating period twice', function (): void {
    $staff = User::factory()->create();
    assignTestPrimaryRole($staff, 'scholarship_head');
    $student = updatingStudent();
    $cycle = openUpdatingCycle($staff, $student, ScholarshipApplicationPurpose::UpdatingFinals->value);

    Livewire::actingAs($student)
        ->test(StudentUpdating::class)
        ->call('submit', $cycle->id)
        ->call('submit', $cycle->id)
        ->assertHasErrors('application');
});

test('non-students cannot open the Updating page', function (): void {
    $employee = User::factory()->create();
    $employee->assignRole('employee');

    $this->actingAs($employee)
        ->get(route('student.updating'))
        ->assertForbidden();
});

test('student Updating page lists each incomplete requirement and links to its destination', function (): void {
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $publisher = User::factory()->create();
    assignTestPrimaryRole($publisher, 'scholarship_head');
    ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 10,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $publisher->id);
    ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);

    $response = Livewire::actingAs($student)->test(StudentUpdating::class);

    foreach ([
        'Gratis Hours',
        'Fellowship Attendance',
        'Caregroup Attendance',
        'Devotion Notebook',
        'Grade Slip',
    ] as $requirement) {
        $response->assertSee($requirement);
    }

    foreach ([
        'student.gratis-hours',
        'student.fellowships',
        'student.caregroup',
        'student.devotion-notebook',
        'student.grade-slip',
    ] as $routeName) {
        $response->assertSee(route($routeName));
    }

    $response->assertSee('Complete these requirements');
});
