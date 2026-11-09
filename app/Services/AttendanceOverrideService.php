<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\User;
use App\Support\SystemSettings;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttendanceOverrideService
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(User $student, User $actor, array $attributes): AttendanceLog
    {
        $validated = Validator::make($attributes, [
            'log_date' => ['required', 'date_format:Y-m-d'],
            'time_in' => ['required', 'date_format:H:i'],
            'time_out' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:255'],
        ])->validate();

        if (! $student->hasRole('student')) {
            throw new RuntimeException('Attendance overrides are only available for student accounts.');
        }

        if (! $actor->can('scholarship.scholars.update')) {
            throw new RuntimeException('You are not allowed to override student attendance.');
        }

        $academicTermId = AcademicTerm::activeId();

        if ($academicTermId === null) {
            throw new RuntimeException('No active academic term.');
        }

        $timezone = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $timeIn = $this->localDateTime($validated['log_date'], $validated['time_in'], $timezone);
        $timeOut = isset($validated['time_out']) && filled($validated['time_out'])
            ? $this->localDateTime($validated['log_date'], $validated['time_out'], $timezone)
            : null;

        if ($timeOut !== null && $timeOut->lessThanOrEqualTo($timeIn)) {
            throw ValidationException::withMessages([
                'time_out' => 'Time out must be later than time in.',
            ]);
        }

        $persist = function () use (
            $student,
            $actor,
            $academicTermId,
            $validated,
            $timeIn,
            $timeOut,
        ): AttendanceLog {
            return DB::transaction(function () use (
                $student,
                $actor,
                $academicTermId,
                $validated,
                $timeIn,
                $timeOut,
            ): AttendanceLog {
                $attendanceLog = AttendanceLog::query()
                    ->where('user_id', $student->id)
                    ->where('academic_term_id', $academicTermId)
                    ->whereDate('log_date', $validated['log_date'])
                    ->lockForUpdate()
                    ->first();

                if ($attendanceLog === null) {
                    $attendanceLog = new AttendanceLog([
                        'user_id' => $student->id,
                        'academic_term_id' => $academicTermId,
                        'log_date' => $validated['log_date'],
                    ]);
                }

                $attendanceLog->fill([
                    'time_in' => $timeIn,
                    'recorded_by' => $actor->id,
                    'method' => AttendanceLog::METHOD_MANUAL_OVERRIDE,
                    'override_reason' => trim($validated['reason']),
                ]);

                if (array_key_exists('time_out', $validated)) {
                    $attendanceLog->time_out = $timeOut;
                }

                $attendanceLog->save();

                app(SecurityAuditService::class)->recordRequired(
                    'attendance',
                    'attendance_overridden',
                    $actor,
                    $attendanceLog,
                    [
                        'student_id' => $student->id,
                        'log_date' => $validated['log_date'],
                        'time_in' => $timeIn->toIso8601String(),
                        'time_out' => $timeOut?->toIso8601String(),
                        'reason' => trim($validated['reason']),
                    ],
                );

                return $attendanceLog->fresh(['user', 'recorder', 'academicTerm']);
            }, 3);
        };

        try {
            return $persist();
        } catch (QueryException $exception) {
            if (! in_array((string) $exception->getCode(), ['19', '23000', '23505'], true)) {
                throw $exception;
            }

            $existingLog = AttendanceLog::query()
                ->where('user_id', $student->id)
                ->where('academic_term_id', $academicTermId)
                ->whereDate('log_date', $validated['log_date'])
                ->exists();

            if (! $existingLog) {
                throw $exception;
            }

            return $persist();
        }
    }

    private function localDateTime(string $date, string $time, string $timezone): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}", $timezone)->utc();
    }
}
