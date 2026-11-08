<?php

use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\EmployeeDutySchedule;
use App\Models\GratisHour;
use App\Models\User;
use App\Services\DutyScheduleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function dutyScheduleUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user->fresh();
}

test('employees can be assigned to a department and schedule work without Gratis credit', function (): void {
    $head = dutyScheduleUser('scholarship_head');
    $department = Department::query()->create(['name' => 'Duty Department']);
    $employee = dutyScheduleUser('employee', ['department_id' => $department->id]);
    $student = dutyScheduleUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $service = app(DutyScheduleService::class);

    $assignment = $service->assignEmployee($employee, $department, $head);
    $schedule = $service->create($employee, $student, [
        'academic_term_id' => $term->id,
        'starts_at' => '2026-11-10 09:00:00',
        'ends_at' => '2026-11-10 12:00:00',
        'notes' => 'Morning duty',
    ], $employee);

    expect($assignment->department_id)->toBe($department->id)
        ->and($schedule->department_id)->toBe($department->id)
        ->and($schedule->status)->toBe('scheduled')
        ->and(GratisHour::query()->count())->toBe(0);

    $service->cancel($schedule, $employee);

    expect($schedule->fresh()->status)->toBe('cancelled');
});

test('duty schedules enforce department scope, valid times, and overlap protection', function (): void {
    $head = dutyScheduleUser('scholarship_head');
    $departmentA = Department::query()->create(['name' => 'A Department']);
    $departmentB = Department::query()->create(['name' => 'B Department']);
    $employee = dutyScheduleUser('employee', ['department_id' => $departmentA->id]);
    $student = dutyScheduleUser('student', ['department_id' => $departmentA->id]);
    $otherStudent = dutyScheduleUser('student', ['department_id' => $departmentB->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $otherStudent->academicTerms()->attach($term->id);
    $service = app(DutyScheduleService::class);
    $service->assignEmployee($employee, $departmentA, $head);

    $attributes = [
        'academic_term_id' => $term->id,
        'starts_at' => '2026-11-11 09:00:00',
        'ends_at' => '2026-11-11 12:00:00',
    ];
    $service->create($employee, $student, $attributes, $employee);

    expect(fn (): EmployeeDutySchedule => $service->create($employee, $student, [
        ...$attributes,
        'starts_at' => '2026-11-11 11:00:00',
        'ends_at' => '2026-11-11 13:00:00',
    ], $employee))->toThrow(ValidationException::class);

    expect(fn (): EmployeeDutySchedule => $service->create($employee, $otherStudent, $attributes, $employee))
        ->toThrow(ValidationException::class);

    expect(fn (): EmployeeDutySchedule => $service->create($employee, $student, [
        ...$attributes,
        'starts_at' => '2026-11-12 12:00:00',
        'ends_at' => '2026-11-12 12:00:00',
    ], $employee))->toThrow(ValidationException::class);
});

test('active department assignment authorizes scheduling even when it is not the employee primary department', function (): void {
    $head = dutyScheduleUser('scholarship_head');
    $primaryDepartment = Department::query()->create(['name' => 'Primary Department']);
    $assignedDepartment = Department::query()->create(['name' => 'Assigned Department']);
    $employee = dutyScheduleUser('employee', ['department_id' => $primaryDepartment->id]);
    $student = dutyScheduleUser('student', ['department_id' => $assignedDepartment->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $service = app(DutyScheduleService::class);

    $service->assignEmployee($employee, $assignedDepartment, $head);
    $schedule = $service->create($employee, $student, [
        'academic_term_id' => $term->id,
        'starts_at' => '2026-11-13 09:00:00',
        'ends_at' => '2026-11-13 12:00:00',
    ], $employee);

    expect($schedule->department_id)->toBe($assignedDepartment->id);
});
