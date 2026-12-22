<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\CommunityServiceAssignment;
use App\Models\CommunityServiceSession;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommunityServiceService
{
    private const MAX_REQUIRED_HOURS = 10000;

    /**
     * @return array{action: string, message: string, session: CommunityServiceSession}|null
     */
    public function recordScan(
        User $student,
        User $scanner,
        int $academicTermId,
        ?string $attendanceLogDate = null,
    ): ?array {
        return DB::transaction(function () use ($student, $scanner, $academicTermId, $attendanceLogDate): ?array {
            $assignment = CommunityServiceAssignment::query()
                ->where('student_id', $student->id)
                ->where('academic_term_id', $academicTermId)
                ->where('status', CommunityServiceAssignment::STATUS_ACTIVE)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                return null;
            }

            $assignment->setRelation('student', $student);

            $openSession = $assignment->sessions()
                ->where('status', CommunityServiceSession::STATUS_OPEN)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($openSession !== null) {
                return $this->completeSession($assignment, $openSession, $scanner);
            }

            if ($attendanceLogDate !== null) {
                $hasOpenDutySession = AttendanceLog::query()
                    ->where('user_id', $student->id)
                    ->where('academic_term_id', $academicTermId)
                    ->whereDate('log_date', $attendanceLogDate)
                    ->whereNotNull('time_in')
                    ->whereNull('time_out')
                    ->exists();

                if ($hasOpenDutySession) {
                    throw ValidationException::withMessages([
                        'scan' => 'This student has an open Gratis Duty session. Time out or correct that session before starting Community Service.',
                    ]);
                }
            }

            $remainingHours = $this->remainingHours($assignment);

            if ($remainingHours <= 0) {
                $this->markCompleted($assignment);

                return null;
            }

            $session = $assignment->sessions()->create([
                'time_in' => now(),
                'rendered_hours' => 0,
                'status' => CommunityServiceSession::STATUS_OPEN,
                'time_in_scanner_id' => $scanner->id,
                'method' => 'gratis_scanner',
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'community_service',
                'community_service_time_in',
                $scanner,
                $session,
                [
                    'student_id' => $student->id,
                    'assignment_id' => $assignment->id,
                    'remaining_hours' => $remainingHours,
                ],
            );

            return [
                'action' => 'TIME IN',
                'message' => "CS TIME IN: {$student->name} at ".now('Asia/Manila')->format('h:i:s A').'.',
                'session' => $session->fresh(['assignment.student.department']),
                'rendered_hours' => 0.0,
                'remaining_hours' => $remainingHours,
            ];
        }, 3);
    }

    public function assign(
        User $student,
        AcademicTerm $term,
        float $requiredHours,
        string $reason,
        User $actor,
    ): CommunityServiceAssignment {
        $this->authorizeManager($actor);
        $this->validateAssignment($student, $term, $requiredHours, $reason);

        return DB::transaction(fn (): CommunityServiceAssignment => $this->persistAssignment(
            $student,
            $term,
            $requiredHours,
            $reason,
            $actor,
        ));
    }

    /**
     * @param  array<int, int|string>  $studentIds
     */
    public function assignBulk(
        array $studentIds,
        AcademicTerm $term,
        float $requiredHours,
        string $reason,
        User $actor,
    ): int {
        $this->authorizeManager($actor);
        $this->validateHours($requiredHours);
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Enter the reason for the Community Service assignment.']);
        }

        $ids = collect($studentIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['students' => 'Select at least one scholar.']);
        }

        /** @var Collection<int, User> $students */
        $students = User::query()
            ->whereIn('id', $ids)
            ->where('status', 'active')
            ->whereHas('roles', fn ($query) => $query->where('name', 'student'))
            ->get();

        if ($students->count() !== $ids->count()) {
            throw ValidationException::withMessages(['students' => 'One or more selected scholars are no longer active student accounts.']);
        }

        DB::transaction(function () use ($students, $term, $requiredHours, $reason, $actor): void {
            foreach ($students as $student) {
                $this->validateAssignment($student, $term, $requiredHours, $reason);
                $this->persistAssignment($student, $term, $requiredHours, $reason, $actor);
            }
        });

        return $students->count();
    }

    public function activeAssignmentFor(User $student, int $academicTermId): ?CommunityServiceAssignment
    {
        return CommunityServiceAssignment::query()
            ->where('student_id', $student->id)
            ->where('academic_term_id', $academicTermId)
            ->where('status', CommunityServiceAssignment::STATUS_ACTIVE)
            ->latest('id')
            ->first();
    }

    public function renderedHours(CommunityServiceAssignment $assignment): float
    {
        return (float) $assignment->sessions()
            ->where('status', CommunityServiceSession::STATUS_COMPLETED)
            ->sum('rendered_hours');
    }

    public function remainingHours(CommunityServiceAssignment $assignment): float
    {
        return max(0, round((float) $assignment->required_hours - $this->renderedHours($assignment), 2));
    }

    private function persistAssignment(
        User $student,
        AcademicTerm $term,
        float $requiredHours,
        string $reason,
        User $actor,
    ): CommunityServiceAssignment {
        $reason = trim($reason);
        $assignment = CommunityServiceAssignment::query()
            ->where('student_id', $student->id)
            ->where('academic_term_id', $term->id)
            ->where('status', CommunityServiceAssignment::STATUS_ACTIVE)
            ->latest('id')
            ->lockForUpdate()
            ->first();

        if ($assignment === null) {
            $assignment = CommunityServiceAssignment::query()->create([
                'student_id' => $student->id,
                'academic_term_id' => $term->id,
                'required_hours' => $requiredHours,
                'reason' => $reason,
                'status' => CommunityServiceAssignment::STATUS_ACTIVE,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
            ]);

            $action = 'community_service_assigned';
        } else {
            $renderedHours = $this->renderedHours($assignment);

            if ($requiredHours < $renderedHours) {
                throw ValidationException::withMessages([
                    'requiredHours' => 'Required hours cannot be lower than the hours already rendered.',
                ]);
            }

            $assignment->fill([
                'required_hours' => $requiredHours,
                'reason' => $reason,
            ]);
            $assignment->save();
            $action = 'community_service_updated';
        }

        app(SecurityAuditService::class)->recordRequired(
            'community_service',
            $action,
            $actor,
            $assignment,
            [
                'student_id' => $student->id,
                'academic_term_id' => $term->id,
                'required_hours' => $requiredHours,
                'reason' => $reason,
            ],
        );

        return $assignment->fresh(['student', 'academicTerm', 'assigner']);
    }

    /**
     * @return array{action: string, message: string, session: CommunityServiceSession}
     */
    private function completeSession(
        CommunityServiceAssignment $assignment,
        CommunityServiceSession $session,
        User $scanner,
    ): array {
        $now = now();
        $seconds = max(0, $session->time_in->diffInSeconds($now));

        if ($seconds <= 0) {
            throw ValidationException::withMessages(['scan' => 'The Community Service session is too short to record.']);
        }

        $remainingHours = $this->remainingHours($assignment);
        $renderedHours = min($remainingHours, round($seconds / 3600, 2));

        if ($renderedHours <= 0) {
            throw ValidationException::withMessages(['scan' => 'The Community Service session is too short to record.']);
        }

        $session->update([
            'time_out' => $now,
            'rendered_hours' => $renderedHours,
            'status' => CommunityServiceSession::STATUS_COMPLETED,
            'time_out_scanner_id' => $scanner->id,
        ]);

        $newRemainingHours = max(0, round($remainingHours - $renderedHours, 2));

        if ($newRemainingHours <= 0) {
            $this->markCompleted($assignment);
        }

        app(SecurityAuditService::class)->recordRequired(
            'community_service',
            'community_service_time_out',
            $scanner,
            $session,
            [
                'student_id' => $assignment->student_id,
                'assignment_id' => $assignment->id,
                'rendered_hours' => $renderedHours,
                'remaining_hours' => $newRemainingHours,
            ],
        );

        $studentName = $assignment->student?->name ?? 'Student';

        return [
            'action' => 'TIME OUT',
            'message' => 'CS TIME OUT: '.$studentName.' rendered '.number_format($renderedHours, 2).' hr(s).',
            'session' => $session->fresh(['assignment.student.department']),
            'rendered_hours' => $renderedHours,
            'remaining_hours' => $newRemainingHours,
        ];
    }

    private function markCompleted(CommunityServiceAssignment $assignment): void
    {
        if ($assignment->status !== CommunityServiceAssignment::STATUS_ACTIVE) {
            return;
        }

        $assignment->forceFill([
            'status' => CommunityServiceAssignment::STATUS_COMPLETED,
            'completed_at' => now(),
        ])->save();

        $student = $assignment->relationLoaded('student')
            ? $assignment->student
            : User::query()->find($assignment->student_id);

        if ($student !== null) {
            $requiredHours = number_format((float) $assignment->required_hours, 2);
            DB::afterCommit(static function () use ($student, $requiredHours): void {
                try {
                    $student->notify(new StudentPortalNotification(
                        title: 'Community Service Completed',
                        message: "You have completed your required {$requiredHours} hr(s) of Community Service.",
                        url: route('student.dashboard'),
                        icon: 'check-circle',
                    ));
                } catch (\Throwable $exception) {
                    report($exception);
                }
            });
        }
    }

    private function validateAssignment(User $student, AcademicTerm $term, float $requiredHours, string $reason): void
    {
        if (! $student->hasRole('student') || $student->status !== 'active') {
            throw ValidationException::withMessages(['student' => 'Community Service can only be assigned to an active student.']);
        }

        if (! $student->academicTerms()->whereKey($term->id)->exists()) {
            throw ValidationException::withMessages(['student' => 'The scholar is not enrolled in the selected academic term.']);
        }

        $this->validateHours($requiredHours);

        if (trim($reason) === '' || mb_strlen(trim($reason)) > 2000) {
            throw ValidationException::withMessages(['reason' => 'Enter the reason for the Community Service assignment.']);
        }
    }

    private function validateHours(float $requiredHours): void
    {
        if ($requiredHours <= 0 || $requiredHours > self::MAX_REQUIRED_HOURS) {
            throw ValidationException::withMessages(['requiredHours' => 'Required hours must be greater than 0 and no more than 10,000.']);
        }
    }

    private function authorizeManager(User $actor): void
    {
        abort_unless($actor->hasEffectivePermission('scholarship.scholars.update'), 403);
    }
}
