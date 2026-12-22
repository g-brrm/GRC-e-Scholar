<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\ScholarshipAttendanceSession;
use App\Models\ScholarshipSessionAttendance;
use App\Models\ScholarshipSessionScanner;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScholarshipAttendanceService
{
    public function __construct(private readonly AttendanceTerminalService $attendanceTerminal) {}

    public function assignScanner(
        ScholarshipAttendanceSession $session,
        User $scanner,
        User $actor,
    ): ScholarshipSessionScanner {
        $this->assertSessionManager($actor);
        $this->assertAuthorizedScanner($scanner);

        return ScholarshipSessionScanner::query()->firstOrCreate([
            'scholarship_attendance_session_id' => $session->id,
            'user_id' => $scanner->id,
        ], [
            'assigned_by' => $actor->id,
        ]);
    }

    /**
     * @param  array{academic_term_id: int, context: string, title: string, meeting_date: mixed, opens_at: mixed, closes_at: mixed, fellowship_schedule_id?: int|null}  $attributes
     */
    public function createSession(array $attributes, User $actor): ScholarshipAttendanceSession
    {
        $this->assertSessionManager($actor);

        $context = (string) $attributes['context'];

        if (! in_array($context, ['caregroup', 'fellowship'], true)) {
            throw ValidationException::withMessages(['context' => 'Select a supported scholarship attendance context.']);
        }

        $term = AcademicTerm::query()->find((int) $attributes['academic_term_id']);

        if ($term === null) {
            throw ValidationException::withMessages(['academic_term_id' => 'Select a valid academic term.']);
        }

        $startsAt = $this->parseDate($attributes['opens_at'], 'opens_at');
        $closesAt = $this->parseDate($attributes['closes_at'], 'closes_at');

        if ($closesAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['closes_at' => 'The session must close after it opens.']);
        }

        $meetingDate = $this->parseDate($attributes['meeting_date'], 'meeting_date')->toDateString();
        $fellowshipScheduleId = $attributes['fellowship_schedule_id'] ?? null;

        if ($context === 'fellowship') {
            $schedule = FellowshipSchedule::query()->find($fellowshipScheduleId);

            if ($schedule === null || (int) $schedule->academic_term_id !== (int) $term->id) {
                throw ValidationException::withMessages([
                    'fellowship_schedule_id' => 'Select a Fellowship schedule from the selected academic term.',
                ]);
            }
        }

        if ($context === 'caregroup') {
            $fellowshipScheduleId = null;
        }

        return DB::transaction(function () use ($actor, $attributes, $context, $fellowshipScheduleId, $meetingDate, $startsAt, $closesAt, $term): ScholarshipAttendanceSession {
            $session = ScholarshipAttendanceSession::query()->create([
                'academic_term_id' => $term->id,
                'fellowship_schedule_id' => $fellowshipScheduleId,
                'context' => $context,
                'title' => trim((string) $attributes['title']),
                'meeting_date' => $meetingDate,
                'opens_at' => $startsAt->utc(),
                'closes_at' => $closesAt->utc(),
                'status' => 'open',
                'created_by' => $actor->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scholarship_session_created',
                $actor,
                $session,
                ['context' => $context, 'academic_term_id' => $term->id],
            );

            return $session;
        });
    }

    public function closeSession(ScholarshipAttendanceSession $session, User $actor): void
    {
        $this->assertSessionManager($actor);

        DB::transaction(function () use ($session, $actor): void {
            $locked = ScholarshipAttendanceSession::query()
                ->whereKey($session->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'closed') {
                return;
            }

            $locked->forceFill(['status' => 'closed'])->save();

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scholarship_session_closed',
                $actor,
                $locked,
                ['context' => $locked->context],
            );
        });
    }

    public function record(
        string $qrPayload,
        ScholarshipAttendanceSession $session,
        User $scanner,
    ): ScholarshipSessionAttendance {
        if (! $session->isOpen(now('Asia/Manila'))) {
            throw ValidationException::withMessages(['session' => 'This attendance session is closed.']);
        }

        $this->assertAuthorizedScanner($scanner);

        $student = $this->resolveStudent($qrPayload);

        return DB::transaction(function () use ($student, $session, $scanner): ScholarshipSessionAttendance {
            $lockedScanner = User::query()->whereKey($scanner->id)->lockForUpdate()->first();

            if ($lockedScanner === null) {
                throw ValidationException::withMessages(['scanner' => 'The scanner account no longer exists.']);
            }

            $this->assertAuthorizedScanner($lockedScanner);

            if (! ScholarshipSessionScanner::query()
                ->where('scholarship_attendance_session_id', $session->id)
                ->where('user_id', $lockedScanner->id)
                ->exists()) {
                throw ValidationException::withMessages(['scanner' => 'You are not assigned to this attendance session.']);
            }

            if (! $student->academicTerms()->whereKey($session->academic_term_id)->exists()) {
                throw ValidationException::withMessages(['scan' => 'The student is not enrolled in this academic term.']);
            }

            $existing = ScholarshipSessionAttendance::query()
                ->where('scholarship_attendance_session_id', $session->id)
                ->where('user_id', $student->id)
                ->lockForUpdate()
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages(['scan' => 'This student has already been recorded for this session.']);
            }

            try {
                $attendance = ScholarshipSessionAttendance::query()->create([
                    'scholarship_attendance_session_id' => $session->id,
                    'user_id' => $student->id,
                    'scanned_by' => $lockedScanner->id,
                    'scanned_at' => now(),
                ]);

                if ($session->context === 'caregroup') {
                    $this->recordCaregroup($student, $session, $lockedScanner);
                } elseif ($session->context === 'fellowship') {
                    $this->recordFellowship($student, $session, $lockedScanner);
                } else {
                    throw ValidationException::withMessages(['session' => 'Unsupported attendance context.']);
                }
            } catch (QueryException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }

                throw ValidationException::withMessages(['scan' => 'This student already has attendance for this session.']);
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scholarship_session_scan_recorded',
                $lockedScanner,
                $attendance,
                ['context' => $session->context, 'student_id' => $student->id],
            );

            $studentId = $student->id;
            $academicTermId = (int) $session->academic_term_id;
            DB::afterCommit(static function () use ($studentId, $academicTermId): void {
                app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor($studentId, $academicTermId);
            });

            return $attendance;
        });
    }

    public function recordCaregroupDirect(string $qrPayload, User $scanner): CaregroupAttendance
    {
        return DB::transaction(function () use ($qrPayload, $scanner): CaregroupAttendance {
            $lockedScanner = User::query()->whereKey($scanner->getKey())->lockForUpdate()->firstOrFail();

            if (! $lockedScanner->isActive() || (! $lockedScanner->isSuperAdmin() && ! $lockedScanner->hasRole('cell_group_leader') && ! $lockedScanner->hasEffectivePermission('caregroup.attendance.verify'))) {
                abort(403);
            }

            $termId = AcademicTerm::activeId();
            if ($termId === null) {
                throw ValidationException::withMessages(['session' => 'No active academic term is configured.']);
            }

            $student = $this->resolveStudent($qrPayload);

            if (! $student->academicTerms()->whereKey($termId)->exists()) {
                throw ValidationException::withMessages(['scan' => 'The student is not enrolled in this academic term.']);
            }

            $now = now('Asia/Manila');
            $meetingDate = $now->toDateString();
            $weekStart = $now->copy()->startOfWeek()->toDateString();
            $weekEnd = $now->copy()->endOfWeek()->toDateString();

            if (CaregroupAttendance::query()
                ->where('user_id', $student->id)
                ->where('academic_term_id', $termId)
                ->whereBetween('meeting_date', [$weekStart, $weekEnd])
                ->lockForUpdate()
                ->exists()) {
                throw ValidationException::withMessages(['scan' => 'This student already has Caregroup attendance recorded for this week.']);
            }

            $attendance = CaregroupAttendance::query()->create([
                'user_id' => $student->id,
                'academic_term_id' => $termId,
                'meeting_date' => $meetingDate,
                'attended' => true,
                'verified_by' => $lockedScanner->id,
                'verified_at' => now(),
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'caregroup_direct_scan_recorded',
                $lockedScanner,
                $attendance,
                ['student_id' => $student->id, 'meeting_date' => $meetingDate],
            );

            $studentId = $student->id;
            $academicTermId = (int) $termId;
            DB::afterCommit(static function () use ($studentId, $academicTermId): void {
                app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor($studentId, $academicTermId);
            });

            return $attendance;
        });
    }

    private function resolveStudent(string $qrPayload): User
    {
        $payload = json_decode(trim($qrPayload), true);
        $userCode = is_array($payload) ? (string) ($payload['user_code'] ?? '') : trim($qrPayload);
        $student = $this->attendanceTerminal->lookupUser($userCode);

        if ($student === null || ! $student->isActive() || ! $student->hasRole('student')) {
            throw ValidationException::withMessages(['scan' => 'The QR identity is not an active student.']);
        }

        if (is_array($payload) && isset($payload['user_id']) && (int) $payload['user_id'] !== (int) $student->id) {
            throw ValidationException::withMessages(['scan' => 'The QR identity payload is invalid.']);
        }

        return $student;
    }

    private function recordCaregroup(User $student, ScholarshipAttendanceSession $session, User $scanner): void
    {
        $meetingCarbon = $session->meeting_date?->copy() ?? now('Asia/Manila');
        $meetingDate = $meetingCarbon->toDateString();
        $weekStart = $meetingCarbon->copy()->startOfWeek()->toDateString();
        $weekEnd = $meetingCarbon->copy()->endOfWeek()->toDateString();

        if (CaregroupAttendance::query()
            ->where('user_id', $student->id)
            ->where('academic_term_id', $session->academic_term_id)
            ->whereBetween('meeting_date', [$weekStart, $weekEnd])
            ->lockForUpdate()
            ->exists()) {
            throw ValidationException::withMessages(['scan' => 'This student already has Caregroup attendance recorded for this week.']);
        }

        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $session->academic_term_id,
            'meeting_date' => $meetingDate,
            'attended' => true,
            'verified_by' => $scanner->id,
            'verified_at' => now(),
        ]);
    }

    private function recordFellowship(User $student, ScholarshipAttendanceSession $session, User $scanner): void
    {
        if ($session->fellowship_schedule_id === null) {
            throw ValidationException::withMessages(['session' => 'Fellowship sessions must reference a Fellowship schedule.']);
        }

        if (FellowshipAttendance::query()
            ->where('user_id', $student->id)
            ->where('fellowship_schedule_id', $session->fellowship_schedule_id)
            ->lockForUpdate()
            ->exists()) {
            throw ValidationException::withMessages(['scan' => 'This student already has Fellowship attendance for this schedule.']);
        }

        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $session->fellowship_schedule_id,
            'attended' => true,
            'verified_by' => $scanner->id,
            'verified_at' => now(),
        ]);
    }

    private function assertSessionManager(User $actor): void
    {
        if (! $actor->isScholarshipOperator()
            && ! $actor->hasEffectivePermission('scholarship.attendance.sessions.manage')) {
            abort(403);
        }
    }

    private function assertAuthorizedScanner(User $scanner): void
    {
        if (! $scanner->isActive() || ! $scanner->hasAnyRole([
            'cell_group_leader',
            'pastor',
            'employee',
        ])) {
            throw ValidationException::withMessages(['scanner' => 'Only active authorized scanner accounts can scan attendance.']);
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
