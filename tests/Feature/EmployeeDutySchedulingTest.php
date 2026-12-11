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
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('employees can schedule work using their User Management department without Gratis credit', function (): void {
    $department = Department::query()->create(['name' => 'Duty Department']);
    $employee = dutyScheduleUser('employee', ['department_id' => $department->id]);
    $student = dutyScheduleUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $service = app(DutyScheduleService::class);

    $schedule = $service->create($employee, $student, [
        'academic_term_id' => $term->id,
        'starts_at' => '2026-11-10 09:00:00',
        'ends_at' => '2026-11-10 12:00:00',
        'notes' => 'Morning duty',
    ], $employee);

    expect($schedule->department_id)->toBe($department->id)
        ->and($schedule->status)->toBe('scheduled')
        ->and(GratisHour::query()->count())->toBe(0);

    $service->cancel($schedule, $employee);

    expect($schedule->fresh()->status)->toBe('cancelled');
});

test('duty schedules enforce department scope, valid times, and overlap protection', function (): void {
    $departmentA = Department::query()->create(['name' => 'A Department']);
    $departmentB = Department::query()->create(['name' => 'B Department']);
    $employee = dutyScheduleUser('employee', ['department_id' => $departmentA->id]);
    $student = dutyScheduleUser('student', ['department_id' => $departmentA->id]);
    $otherStudent = dutyScheduleUser('student', ['department_id' => $departmentB->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $otherStudent->academicTerms()->attach($term->id);
    $service = app(DutyScheduleService::class);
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

test('employees cannot schedule outside their User Management department', function (): void {
    $primaryDepartment = Department::query()->create(['name' => 'Primary Department']);
    $assignedDepartment = Department::query()->create(['name' => 'Assigned Department']);
    $employee = dutyScheduleUser('employee', ['department_id' => $primaryDepartment->id]);
    $student = dutyScheduleUser('student', ['department_id' => $assignedDepartment->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $service = app(DutyScheduleService::class);

    expect(fn (): EmployeeDutySchedule => $service->create($employee, $student, [
        'academic_term_id' => $term->id,
        'starts_at' => '2026-11-13 09:00:00',
        'ends_at' => '2026-11-13 12:00:00',
    ], $employee))->toThrow(ValidationException::class);
});
