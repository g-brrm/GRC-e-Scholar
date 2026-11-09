<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\DepartmentEmployeeAssignment;
use App\Models\EmployeeDutySchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DutyScheduleService
{
    public function assignEmployee(User $employee, Department $department, User $actor): DepartmentEmployeeAssignment
    {
        $this->assertDepartmentAssignmentAccess($actor, (int) $department->id);

        if (! $employee->hasRole('employee') || ! $employee->isActive()) {
            throw ValidationException::withMessages(['employee' => 'Only active employee accounts can be assigned.']);
        }

        $isScopedDepartmentManager = ! $actor->isScholarshipOperator()
            && ! $actor->hasEffectivePermission('departments.manage')
            && $actor->hasEffectivePermission('duty.schedules.manage.department');

        if ($isScopedDepartmentManager && (int) $employee->department_id !== (int) $department->id) {
            throw ValidationException::withMessages([
                'employee' => 'You can only assign employees from your department.',
            ]);
        }

        $assignment = DepartmentEmployeeAssignment::query()->updateOrCreate(
            [
                'user_id' => $employee->id,
                'department_id' => $department->id,
            ],
            [
                'is_active' => true,
                'assigned_by' => $actor->id,
            ],
        );

        app(SecurityAuditService::class)->recordRequired(
            'scholarship',
            'department_employee_assigned',
            $actor,
            $assignment,
            ['department_id' => $department->id, 'employee_id' => $employee->id],
        );

        return $assignment;
    }

    public function revokeAssignment(DepartmentEmployeeAssignment $assignment, User $actor): void
    {
        DB::transaction(function () use ($assignment, $actor): void {
            $locked = DepartmentEmployeeAssignment::query()
                ->whereKey($assignment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertDepartmentAssignmentAccess($actor, (int) $locked->department_id);

            if (! $locked->is_active) {
                return;
            }

            $locked->forceFill(['is_active' => false])->save();

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'department_employee_assignment_revoked',
                $actor,
                $locked,
                [
                    'department_id' => $locked->department_id,
                    'employee_id' => $locked->user_id,
                ],
            );
        });
    }

    /**
     * @param  array{academic_term_id: int, starts_at: mixed, ends_at: mixed, notes?: string|null}  $schedule
     */
    public function create(User $employee, User $student, array $schedule, User $actor): EmployeeDutySchedule
    {
        $this->assertCanCreate($employee, $student, $actor);
        $term = AcademicTerm::query()->find($schedule['academic_term_id']);

        if ($term === null || $student->academicTerms()->whereKey($term->id)->doesntExist()) {
            throw ValidationException::withMessages(['academic_term_id' => 'The student is not enrolled in this academic term.']);
        }

        $startsAt = $this->parseDate($schedule['starts_at'], 'starts_at');
        $endsAt = $this->parseDate($schedule['ends_at'], 'ends_at');

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => 'Duty must end after it starts.']);
        }

        $departmentId = (int) $student->department_id;

        if ($departmentId === 0) {
            throw ValidationException::withMessages(['department' => 'The student must belong to a department.']);
        }

        $startsAtUtc = $startsAt->utc();
        $endsAtUtc = $endsAt->utc();

        return DB::transaction(function () use ($employee, $student, $schedule, $startsAtUtc, $endsAtUtc, $departmentId, $actor): EmployeeDutySchedule {
            $lockedEmployee = User::query()->whereKey($employee->id)->lockForUpdate()->first();

            if ($lockedEmployee === null) {
                throw ValidationException::withMessages(['employee' => 'The employee account no longer exists.']);
            }

            $this->assertCanCreate($lockedEmployee, $student, $actor);

            if (! $this->hasActiveAssignment($lockedEmployee, $departmentId, $startsAtUtc->setTimezone('Asia/Manila'))) {
                throw ValidationException::withMessages(['employee' => 'Employee is not assigned to this department for the scheduled date.']);
            }

            $overlap = EmployeeDutySchedule::query()
                ->where('employee_id', $lockedEmployee->id)
                ->where('status', 'scheduled')
                ->where('starts_at', '<', $endsAtUtc)
                ->where('ends_at', '>', $startsAtUtc)
                ->lockForUpdate()
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['starts_at' => 'This employee already has an overlapping duty schedule.']);
            }

            $record = EmployeeDutySchedule::query()->create([
                'employee_id' => $lockedEmployee->id,
                'student_id' => $student->id,
                'department_id' => $departmentId,
                'academic_term_id' => $schedule['academic_term_id'],
                'starts_at' => $startsAtUtc,
                'ends_at' => $endsAtUtc,
                'status' => 'scheduled',
                'notes' => $schedule['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'duty_schedule_created',
                $actor,
                $record,
                ['employee_id' => $lockedEmployee->id, 'student_id' => $student->id],
            );

            return $record;
        });
    }

    public function cancel(EmployeeDutySchedule $schedule, User $actor): void
    {
        if ((int) $schedule->employee_id !== (int) $actor->id) {
            $this->assertDepartmentAssignmentAccess($actor, (int) $schedule->department_id);
        }

        if ($schedule->status !== 'scheduled') {
            throw ValidationException::withMessages(['schedule' => 'Only scheduled duty can be cancelled.']);
        }

        $schedule->update([
            'status' => 'cancelled',
            'cancelled_by' => $actor->id,
            'cancelled_at' => now(),
        ]);

        app(SecurityAuditService::class)->recordRequired('scholarship', 'duty_schedule_cancelled', $actor, $schedule);
    }

    private function assertCanCreate(User $employee, User $student, User $actor): void
    {
        if (! $employee->hasRole('employee') || ! $employee->isActive()) {
            throw ValidationException::withMessages(['employee' => 'Only active employees can schedule duty.']);
        }

        if (! $student->hasRole('student') || ! $student->isActive()) {
            throw ValidationException::withMessages(['student' => 'Only active students can be scheduled.']);
        }

        $isStaff = $actor->isScholarshipOperator()
            || $actor->hasEffectivePermission('scholarship.scholars.update');
        $isDepartmentManager = $actor->hasEffectivePermission('duty.schedules.manage.department')
            && $actor->department_id !== null
            && (int) $actor->department_id === (int) $student->department_id;

        if (! $isStaff && ! $isDepartmentManager && (int) $actor->id !== (int) $employee->id) {
            abort(403);
        }
    }

    private function assertDepartmentAssignmentAccess(User $actor, int $departmentId): void
    {
        if ($actor->isScholarshipOperator() || $actor->hasEffectivePermission('departments.manage')) {
            return;
        }

        abort_unless(
            $actor->hasEffectivePermission('duty.schedules.manage.department')
            && $actor->department_id !== null
            && (int) $actor->department_id === $departmentId,
            403,
        );
    }

    private function hasActiveAssignment(User $employee, int $departmentId, CarbonImmutable $at): bool
    {
        return DepartmentEmployeeAssignment::query()
            ->where('user_id', $employee->id)
            ->where('department_id', $departmentId)
            ->where('is_active', true)
            ->where(function ($query) use ($at): void {
                $query->whereNull('starts_on')->orWhereDate('starts_on', '<=', $at->toDateString());
            })
            ->where(function ($query) use ($at): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $at->toDateString());
            })
            ->exists();
    }

    private function parseDate(mixed $value, string $field): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($value, 'Asia/Manila');
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'Enter a valid date and time.']);
        }
    }
}
