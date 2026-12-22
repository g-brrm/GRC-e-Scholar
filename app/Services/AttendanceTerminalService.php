<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\CommunityServiceSession;
use App\Models\GratisHour;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Support\SystemSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AttendanceTerminalService
{
    private const METHOD = 'manual_id_entry';

    private const DOUBLE_SCAN_GUARD_SECONDS = 3;

    private const DEFAULT_DISPLAY_TIMEZONE = 'Asia/Manila';

    public function __construct(private readonly CommunityServiceService $communityService) {}

    public function lookupUser(string $userCode): ?User
    {
        $trimmedCode = trim($userCode);
        $normalizedCode = $this->normalizeUserCode($trimmedCode);

        if ($normalizedCode === '') {
            return null;
        }

        $user = User::query()
            ->with(['department', 'roles'])
            ->where('user_code', $trimmedCode)
            ->first();

        if ($user !== null) {
            return $user;
        }

        $matches = User::query()
            ->with(['department', 'roles'])
            ->whereRaw(
                "REPLACE(REPLACE(REPLACE(UPPER(user_code), '-', ''), ' ', ''), '_', '') = ?",
                [$normalizedCode]
            )
            ->limit(2)
            ->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    /**
     * @return array{action: string, message: string, attendance_log: ?AttendanceLog, community_service_session?: CommunityServiceSession, record_type?: string, rendered_hours?: float, remaining_hours?: float}
     */
    public function recordByEntry(string $userCode, int $recordedBy, bool $studentsOnly = false): array
    {
        $user = $this->findUserForAttendance($userCode, $studentsOnly);
        $recorder = $this->resolveRecorder($recordedBy);
        $this->assertRecorderCanRecord($recorder, $user);

        $now = now();
        $logDate = $now->copy()->setTimezone($this->displayTimezone())->toDateString();
        $academicTermId = AcademicTerm::activeId();

        if ($academicTermId !== null) {
            $communityService = $this->communityService->recordScan($user, $recorder, $academicTermId, $logDate);

            if ($communityService !== null) {
                return [
                    'action' => $communityService['action'],
                    'message' => $communityService['message'],
                    'attendance_log' => null,
                    'community_service_session' => $communityService['session'],
                    'record_type' => 'community_service',
                    'rendered_hours' => $communityService['rendered_hours'],
                    'remaining_hours' => $communityService['remaining_hours'],
                ];
            }
        }

        return DB::transaction(function () use ($user, $recorder, $now, $logDate, $academicTermId): array {
            $attendanceLog = $this->dailyAttendanceLogQuery($user->id, $logDate, $academicTermId)
                ->lockForUpdate()
                ->first();

            if ($attendanceLog === null) {
                try {
                    $attendanceLog = AttendanceLog::query()->create([
                        'user_id' => $user->id,
                        'academic_term_id' => $academicTermId,
                        'log_date' => $logDate,
                        'time_in' => $now,
                        'recorded_by' => $recorder->id,
                        'method' => self::METHOD,
                    ]);
                } catch (QueryException) {
                    throw new RuntimeException('A time-in was just created for this user. Please try again.');
                }

                return [
                    'action' => 'TIME IN',
                    'message' => "TIME IN: {$user->name} at {$this->formatLocalTime($now)}.",
                    'attendance_log' => $attendanceLog->fresh(['user.department', 'user.roles', 'recorder']),
                ];
            }

            if (
                $attendanceLog->method === self::METHOD
                && $attendanceLog->updated_at !== null
                && $attendanceLog->updated_at->diffInSeconds($now) < self::DOUBLE_SCAN_GUARD_SECONDS
            ) {
                throw new RuntimeException('Duplicate scan detected. Please wait a few seconds before scanning again.');
            }

            if ($attendanceLog->time_in === null) {
                $attendanceLog->time_in = $now;
                $attendanceLog->recorded_by = $recorder->id;
                $attendanceLog->method = self::METHOD;
                $attendanceLog->save();

                return [
                    'action' => 'TIME IN',
                    'message' => "TIME IN: {$user->name} at {$this->formatLocalTime($now)}.",
                    'attendance_log' => $attendanceLog->fresh(['user.department', 'user.roles', 'recorder']),
                ];
            }

            if ($attendanceLog->time_out === null) {
                $attendanceLog->time_out = $now;
                $attendanceLog->recorded_by = $recorder->id;
                $attendanceLog->method = self::METHOD;
                $attendanceLog->save();

                $gratisResult = $this->recordTerminalGratisHour($user, $recorder, $attendanceLog, $academicTermId, $logDate);

                if ($gratisResult['credited'] && $academicTermId !== null) {
                    $studentId = $user->id;
                    DB::afterCommit(static function () use ($studentId, $academicTermId): void {
                        app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor($studentId, $academicTermId);
                    });
                }

                $freshAttendanceLog = $attendanceLog->fresh(['user.department', 'user.roles', 'recorder']);
                $statusSuffix = match ($gratisResult['reason']) {
                    'credited' => sprintf('Credited %s gratis hr(s) (auto-verified).', rtrim(rtrim(number_format($gratisResult['hours'], 2, '.', ''), '0'), '.')),
                    'missing_duty_assignment' => 'No active duty assignment found; gratis hours were not credited.',
                    'zero_duration' => 'Duration was 0 hours; gratis hours were not credited.',
                    'no_active_term' => 'No active academic term; gratis hours were not credited.',
                    default => 'Status: '.($freshAttendanceLog->status ?: 'Complete').'.',
                };

                return [
                    'action' => 'TIME OUT',
                    'message' => "TIME OUT: {$user->name} at {$this->formatLocalTime($now)}. {$statusSuffix}",
                    'attendance_log' => $freshAttendanceLog,
                    'gratis_hours_credited' => $gratisResult['hours'],
                ];
            }

            throw new RuntimeException('Attendance for today is already complete.');
        }, 3);
    }

    public function recentActionsPaginated(int $recorderId, ?int $perPage = 10): LengthAwarePaginator
    {
        $recorder = User::query()->with(['roles', 'permissions'])->find($recorderId);

        $query = AttendanceLog::query()
            ->with(['user.department', 'user.roles', 'recorder'])
            ->where('method', self::METHOD)
            ->latest('updated_at');

        $this->applyRecorderScope($query, $recorder);

        if ($perPage === null) {
            $perPage = max((clone $query)->count(), 1);
        }

        $paginator = $query->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (AttendanceLog $log): array => $this->mapAttendanceLog($log)
            )
        );

        return $paginator;
    }

    /**
     * @return array{credited: bool, hours: float, reason: string}
     */
    private function recordTerminalGratisHour(User $user, User $recorder, AttendanceLog $attendanceLog, ?int $academicTermId, string $logDate): array
    {
        if (! $user->hasRole('student') || $attendanceLog->time_in === null || $attendanceLog->time_out === null) {
            return ['credited' => false, 'hours' => 0.0, 'reason' => 'not_applicable'];
        }

        if ($academicTermId === null) {
            return ['credited' => false, 'hours' => 0.0, 'reason' => 'no_active_term'];
        }

        $assignment = StudentDutyAssignment::query()
            ->where('student_id', $user->id)
            ->where('academic_term_id', $academicTermId)
            ->whereIn('duty_type', StudentDutyAssignment::TYPES)
            ->latest('id')
            ->first();

        if ($assignment === null) {
            return ['credited' => false, 'hours' => 0.0, 'reason' => 'missing_duty_assignment'];
        }

        $hours = round(max(0, $attendanceLog->time_in->diffInSeconds($attendanceLog->time_out)) / 3600, 2);

        if ($hours <= 0) {
            return ['credited' => false, 'hours' => 0.0, 'reason' => 'zero_duration'];
        }

        $marker = "attendance_log_id:{$attendanceLog->id}";
        $alreadyLogged = GratisHour::query()
            ->where('user_id', $user->id)
            ->where('academic_term_id', $academicTermId)
            ->where('student_duty_assignment_id', $assignment->id)
            ->where('description', 'like', "%{$marker}%")
            ->exists();

        if ($alreadyLogged) {
            return ['credited' => false, 'hours' => 0.0, 'reason' => 'already_logged'];
        }

        GratisHour::query()->create([
            'user_id' => $user->id,
            'academic_term_id' => $academicTermId,
            'student_duty_assignment_id' => $assignment->id,
            'duty_type' => $assignment->hourEntryType(),
            'hours' => $hours,
            'description' => "Terminal attendance {$logDate} ({$marker})",
            'verified_by' => $recorder->id,
            'verified_at' => $attendanceLog->time_out,
        ]);

        return ['credited' => true, 'hours' => $hours, 'reason' => 'credited'];
    }

    private function dailyAttendanceLogQuery(int $userId, string $logDate, ?int $academicTermId): Builder
    {
        return AttendanceLog::query()
            ->where('user_id', $userId)
            ->whereDate('log_date', $logDate)
            ->when(
                $academicTermId !== null,
                fn (Builder $query): Builder => $query->where('academic_term_id', $academicTermId),
                fn (Builder $query): Builder => $query->whereNull('academic_term_id')
            );
    }

    private function findUserForAttendance(string $userCode, bool $studentsOnly = false): User
    {
        $user = $this->lookupUser($userCode);

        if ($user === null) {
            throw new RuntimeException('User code not found.');
        }

        if ($studentsOnly && ! $user->hasRole('student')) {
            throw new RuntimeException('Only student accounts can use the scholarship attendance station.');
        }

        if (! $studentsOnly && ! $user->hasAnyRole(['student', 'employee'])) {
            throw new RuntimeException('Only student or employee accounts can use the attendance terminal.');
        }

        if ($user->status !== 'active') {
            throw new RuntimeException('This account is inactive and cannot record attendance.');
        }

        return $user;
    }

    private function resolveRecorder(int $recordedBy): User
    {
        $recorder = User::query()
            ->with(['department', 'roles', 'permissions'])
            ->find($recordedBy);

        if ($recorder === null || $recorder->status !== 'active') {
            throw new RuntimeException('Recorder account is not active.');
        }

        if (
            $recorder->hasAnyRole(['superadmin', 'admin', 'department_head'])
            || $recorder->can('attendance_terminal.manage')
        ) {
            return $recorder;
        }

        if ($recorder->hasRole('attendance_station')) {
            if (! $recorder->can('attendance.station.use')) {
                throw new RuntimeException('You are not allowed to use the attendance station.');
            }

            return $recorder;
        }

        if (! $recorder->hasRole('employee')) {
            throw new RuntimeException('Only employees can be delegated for attendance terminal access.');
        }

        if (! $recorder->can('attendance.terminal.use')) {
            throw new RuntimeException('You are not allowed to use the attendance terminal.');
        }

        return $recorder;
    }

    private function assertRecorderCanRecord(User $recorder, User $targetUser): void
    {
        if ($recorder->can('attendance.logs.view.all') || $recorder->hasAnyRole(['superadmin', 'admin'])) {
            return;
        }

        if ($recorder->hasRole('attendance_station') && $recorder->can('attendance.station.use')) {
            return;
        }

        if (
            $recorder->can('attendance.logs.view.department')
            || $recorder->hasRole('department_head')
            || $recorder->can('attendance.terminal.use')
            || $recorder->can('attendance.station.use')
        ) {
            if ($recorder->department_id === null) {
                throw new RuntimeException('Your account has no department assignment for terminal scope.');
            }

            if ((int) $recorder->department_id !== (int) $targetUser->department_id) {
                throw new RuntimeException('You can only record attendance for users in your department.');
            }

            return;
        }

        throw new RuntimeException('You are not allowed to record attendance for this user.');
    }

    private function applyRecorderScope(Builder $query, ?User $recorder): void
    {
        if ($recorder === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($recorder->can('attendance.logs.view.all') || $recorder->hasAnyRole(['superadmin', 'admin'])) {
            return;
        }

        if ($recorder->hasRole('attendance_station') && $recorder->can('attendance.station.use')) {
            return;
        }

        if (
            $recorder->can('attendance.logs.view.department')
            || $recorder->hasRole('department_head')
            || $recorder->can('attendance.terminal.use')
            || $recorder->can('attendance.station.use')
        ) {
            if ($recorder->department_id === null) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereHas('user', fn (Builder $userQuery): Builder => $userQuery->where('department_id', $recorder->department_id));

            return;
        }

        if ($recorder->can('attendance.logs.view.own')) {
            $query->where('user_id', $recorder->id);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    private function normalizeUserCode(string $userCode): string
    {
        $cleaned = preg_replace('/[^A-Za-z0-9]/', '', $userCode);

        return strtoupper($cleaned ?? '');
    }

    /**
     * @return array{
     *     id: int,
     *     user_code: string,
     *     name: string,
     *     role: string,
     *     department: string,
     *     action: string,
     *     log_date: string,
     *     time_in: string,
     *     time_out: string,
     *     recorded_by: string,
     *     updated_at: string
     * }
     */
    private function mapAttendanceLog(AttendanceLog $log): array
    {
        return [
            'id' => (int) $log->id,
            'user_code' => $log->user?->user_code ?? '-',
            'name' => $log->user?->name ?? '-',
            'role' => $log->user?->roles?->pluck('name')->join(', ') ?: '-',
            'department' => $log->user?->department?->name ?? '-',
            'action' => $log->time_out !== null ? 'TIME OUT' : 'TIME IN',
            'log_date' => $log->log_date?->format('Y-m-d') ?? '-',
            'time_in' => $this->formatLocalTime($log->time_in),
            'time_out' => $this->formatLocalTime($log->time_out),
            'recorded_by' => $log->recorder?->name ?? '-',
            'updated_at' => $this->formatLocalDateTime($log->updated_at),
        ];
    }

    private function displayTimezone(): string
    {
        return SystemSettings::string('app.display_timezone', self::DEFAULT_DISPLAY_TIMEZONE);
    }

    private function formatLocalTime($dateTime): string
    {
        if ($dateTime === null) {
            return '-';
        }

        return $dateTime->copy()->setTimezone($this->displayTimezone())->format('h:i:s A');
    }

    private function formatLocalDateTime($dateTime): string
    {
        if ($dateTime === null) {
            return '-';
        }

        return $dateTime->copy()->setTimezone($this->displayTimezone())->format('Y-m-d h:i:s A');
    }
}
