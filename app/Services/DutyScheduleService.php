<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\EmployeeDutySchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DutyScheduleService
{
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

        $startsAtUtc = $startsAt->utc();
        $endsAtUtc = $endsAt->utc();

        return DB::transaction(function () use ($employee, $student, $schedule, $startsAtUtc, $endsAtUtc, $actor): EmployeeDutySchedule {
            $lockedEmployee = User::query()->whereKey($employee->id)->lockForUpdate()->first();

            if ($lockedEmployee === null) {
                throw ValidationException::withMessages(['employee' => 'The employee account no longer exists.']);
            }

            $lockedStudent = User::query()->whereKey($student->id)->lockForUpdate()->first();

            if ($lockedStudent === null) {
                throw ValidationException::withMessages(['student' => 'The student account no longer exists.']);
            }

            $this->assertCanCreate($lockedEmployee, $lockedStudent, $actor);

            $departmentId = (int) $lockedStudent->department_id;

            if ($departmentId === 0) {
                throw ValidationException::withMessages(['department' => 'The student must belong to a department.']);
            }

            if (! AcademicTerm::query()->whereKey($schedule['academic_term_id'])->exists()
                || $lockedStudent->academicTerms()->whereKey($schedule['academic_term_id'])->doesntExist()) {
                throw ValidationException::withMessages(['academic_term_id' => 'The student is not enrolled in this academic term.']);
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

            $studentOverlap = EmployeeDutySchedule::query()
                ->where('student_id', $lockedStudent->id)
                ->where('status', 'scheduled')
                ->where('starts_at', '<', $endsAtUtc)
                ->where('ends_at', '>', $startsAtUtc)
                ->lockForUpdate()
                ->exists();

            if ($studentOverlap) {
                throw ValidationException::withMessages(['starts_at' => 'This scholar already has an overlapping duty schedule.']);
            }

            $record = EmployeeDutySchedule::query()->create([
                'employee_id' => $lockedEmployee->id,
                'student_id' => $lockedStudent->id,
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
            $this->assertDepartmentScheduleAccess($actor, (int) $schedule->department_id);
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

    /**
     * @param  array{academic_term_id: int, starts_at: mixed, ends_at: mixed, notes?: string|null}  $attributes
     */
    public function update(
        EmployeeDutySchedule $schedule,
        User $employee,
        User $student,
        array $attributes,
        User $actor,
    ): EmployeeDutySchedule {
        $this->assertDepartmentScheduleAccess($actor, (int) $schedule->department_id);

        $startsAt = $this->parseDate($attributes['starts_at'], 'starts_at');
        $endsAt = $this->parseDate($attributes['ends_at'], 'ends_at');

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => 'Duty must end after it starts.']);
        }

        $startsAtUtc = $startsAt->utc();
        $endsAtUtc = $endsAt->utc();

        return DB::transaction(function () use ($schedule, $employee, $student, $attributes, $startsAtUtc, $endsAtUtc, $actor): EmployeeDutySchedule {
            $lockedSchedule = EmployeeDutySchedule::query()
                ->whereKey($schedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertDepartmentScheduleAccess($actor, (int) $lockedSchedule->department_id);

            if ($lockedSchedule->status !== 'scheduled') {
                throw ValidationException::withMessages(['schedule' => 'Only scheduled duty can be edited.']);
            }

            $lockedEmployee = User::query()->whereKey($employee->id)->lockForUpdate()->first();
            $lockedStudent = User::query()->whereKey($student->id)->lockForUpdate()->first();

            if ($lockedEmployee === null || ! $lockedEmployee->hasRole('employee') || ! $lockedEmployee->isActive()) {
                throw ValidationException::withMessages(['employee' => 'Only active employees can be assigned duty.']);
            }

            if ($lockedStudent === null || ! $lockedStudent->hasRole('student') || ! $lockedStudent->isActive()) {
                throw ValidationException::withMessages(['student' => 'Only active students can be scheduled.']);
            }

            if ($lockedStudent->department_id === null
                || (int) $lockedEmployee->department_id !== (int) $lockedStudent->department_id) {
                throw ValidationException::withMessages(['employee' => 'The employee and student must belong to the same department.']);
            }

            $this->assertDepartmentScheduleAccess($actor, (int) $lockedStudent->department_id);

            $term = AcademicTerm::query()->find($attributes['academic_term_id']);

            if ($term === null || $lockedStudent->academicTerms()->whereKey($term->id)->doesntExist()) {
                throw ValidationException::withMessages(['academic_term_id' => 'The student is not enrolled in this academic term.']);
            }

            $overlap = EmployeeDutySchedule::query()
                ->whereKeyNot($lockedSchedule->id)
                ->where('employee_id', $lockedEmployee->id)
                ->where('status', 'scheduled')
                ->where('starts_at', '<', $endsAtUtc)
                ->where('ends_at', '>', $startsAtUtc)
                ->lockForUpdate()
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['starts_at' => 'This employee already has an overlapping duty schedule.']);
            }

            $studentOverlap = EmployeeDutySchedule::query()
                ->whereKeyNot($lockedSchedule->id)
                ->where('student_id', $lockedStudent->id)
                ->where('status', 'scheduled')
                ->where('starts_at', '<', $endsAtUtc)
                ->where('ends_at', '>', $startsAtUtc)
                ->lockForUpdate()
                ->exists();

            if ($studentOverlap) {
                throw ValidationException::withMessages(['starts_at' => 'This scholar already has an overlapping duty schedule.']);
            }

            $lockedSchedule->update([
                'employee_id' => $lockedEmployee->id,
                'student_id' => $lockedStudent->id,
                'department_id' => $lockedStudent->department_id,
                'academic_term_id' => $term->id,
                'starts_at' => $startsAtUtc,
                'ends_at' => $endsAtUtc,
                'notes' => $attributes['notes'] ?? null,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'duty_schedule_updated',
                $actor,
                $lockedSchedule,
                ['employee_id' => $lockedEmployee->id, 'student_id' => $lockedStudent->id],
            );

            return $lockedSchedule->fresh(['employee', 'student', 'department', 'academicTerm']);
        });
    }

    private function assertDepartmentScheduleAccess(User $actor, int $departmentId): void
    {
        if ($actor->isScholarshipOperator()
            || $actor->hasEffectivePermission('renewal.window.manage')
            || $actor->hasEffectivePermission('departments.manage')) {
            return;
        }

        abort_unless(
            $actor->hasEffectivePermission('duty.schedules.manage.department')
            && $actor->department_id !== null
            && (int) $actor->department_id === $departmentId,
            403,
        );
    }

    private function assertCanCreate(User $employee, User $student, User $actor): void
    {
        if (! $employee->hasRole('employee') || ! $employee->isActive()) {
            throw ValidationException::withMessages(['employee' => 'Only active employees can schedule duty.']);
        }

        if (! $student->hasRole('student') || ! $student->isActive()) {
            throw ValidationException::withMessages(['student' => 'Only active students can be scheduled.']);
        }

        if ($employee->department_id === null || (int) $employee->department_id !== (int) $student->department_id) {
            throw ValidationException::withMessages([
                'employee' => 'Assign the employee to the student’s department in User Management before scheduling this shift.',
            ]);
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

    private function parseDate(mixed $value, string $field): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($value, 'Asia/Manila');
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'Enter a valid date and time.']);
        }
    }
}
