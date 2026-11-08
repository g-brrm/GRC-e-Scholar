<?php

use App\Livewire\DutySchedules;
use App\Livewire\StudentDashboard;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\DepartmentEmployeeAssignment;
use App\Models\EmployeeDutySchedule;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function dutySchedulesUiUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes + [
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $user->assignRole($role);

    return $user->fresh();
}

test('staff can assign an employee and employees can publish schedules visible to the student', function (): void {
    $head = dutySchedulesUiUser('scholarship_head');
    $employee = dutySchedulesUiUser('employee');
    $department = Department::query()->create([
        'name' => 'Scholarship Duty',
        'code' => 'SCH-DUTY',
    ]);
    $student = dutySchedulesUiUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    Livewire::actingAs($head)
        ->test(DutySchedules::class)
        ->set('assignmentEmployeeId', (string) $employee->id)
        ->set('assignmentDepartmentId', (string) $department->id)
        ->call('assignEmployee')
        ->assertHasNoErrors();

    expect(DepartmentEmployeeAssignment::query()
        ->where('user_id', $employee->id)
        ->where('department_id', $department->id)
        ->where('is_active', true)
        ->exists())->toBeTrue();

    Livewire::actingAs($employee)
        ->test(DutySchedules::class)
        ->set('employeeId', (string) $employee->id)
        ->set('studentId', (string) $student->id)
        ->set('academicTermId', (string) $term->id)
        ->set('startsAt', '2026-11-10T09:00')
        ->set('endsAt', '2026-11-10T12:00')
        ->set('notes', 'Morning scholarship duty')
        ->call('save')
        ->assertHasNoErrors();

    $schedule = EmployeeDutySchedule::query()->firstOrFail();

    Livewire::actingAs($student)
        ->test(StudentDashboard::class)
        ->assertSee('Morning scholarship duty');

    expect($schedule->department_id)->toBe($department->id)
        ->and($schedule->status)->toBe('scheduled');
});

test('superadmins can manage scholarship duty assignments', function (): void {
    $superAdmin = dutySchedulesUiUser('superadmin');

    $this->actingAs($superAdmin)
        ->get(route('duty-schedules'))
        ->assertOk();

    Livewire::actingAs($superAdmin)
        ->test(DutySchedules::class)
        ->assertStatus(200);
});

test('students cannot open the duty scheduling management screen', function (): void {
    $student = dutySchedulesUiUser('student');

    $this->actingAs($student)
        ->get(route('duty-schedules'))
        ->assertForbidden();
});
