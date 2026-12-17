<?php

namespace App\Services;

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class StudentComplianceService
{
    /**
     * Default thresholds for renewal eligibility.
     */
    public const MIN_GRATIS_HOURS = 60;

    public const MIN_FELLOWSHIP_COUNT = 4;

    public const MIN_CAREGROUP_COUNT = 8;

    public const MIN_GWA = 2.50;

    public const MAX_DEVOTION_MONTHS = 4;

    private ?ScholarshipRuleSet $rules = null;

    public function currentRuleSet(): ScholarshipRuleSet
    {
        return $this->rules ??= ScholarshipRuleSet::current();
    }

    public function ruleSetFor(int $termId, string $purpose): ScholarshipRuleSet
    {
        ScholarshipApplicationPurpose::from($purpose);

        return ScholarshipRuleSet::resolveFor($termId, $purpose);
    }

    /**
     * @return array{purpose: string, term_id: int, rule_set: array<string, mixed>, evaluated_at: string, policy_pending: bool, requirements_complete: bool, requirements: array<int, array<string, mixed>>}
     */
    public function evaluationSnapshot(
        User $user,
        int $termId,
        string $purpose,
        ?ScholarshipRuleSet $rules = null,
        ?RenewalRequest $renewalRequest = null,
    ): array {
        return $this->evaluationSnapshotWithChecklist(
            $user,
            $termId,
            $purpose,
            $rules,
            $renewalRequest,
        )['snapshot'];
    }

    /**
     * Build the current snapshot and checklist together for review queues.
     *
     * @return array{snapshot: array<string, mixed>, checklist: array<int, array<string, mixed>>}
     */
    public function evaluationSnapshotWithChecklist(
        User $user,
        int $termId,
        string $purpose,
        ?ScholarshipRuleSet $rules = null,
        ?RenewalRequest $renewalRequest = null,
    ): array {
        $rules ??= $this->ruleSetFor($termId, $purpose);
        $checklist = str_starts_with($purpose, 'updating_')
            ? $this->updatingChecklist($user, $termId, $rules)
            : $this->renewalChecklist($user, $termId, $rules, $renewalRequest);

        $requirements = array_map(function (array $item): array {
            return [
                'key' => $item['key'],
                'status' => $item['status'],
                'is_complete' => $item['isComplete'],
                'label' => $item['label'],
            ];
        }, $checklist);

        $configuration = $rules->configuration ?? [];
        $policyPending = blank($configuration['approval_policy'] ?? null);

        return [
            'snapshot' => [
                'purpose' => $purpose,
                'term_id' => $termId,
                'rule_set' => $rules->snapshot(),
                'evaluated_at' => now('Asia/Manila')->toIso8601String(),
                'policy_pending' => $policyPending,
                'requirements_complete' => collect($requirements)->every(
                    static fn (array $requirement): bool => $requirement['is_complete'],
                ),
                'requirements' => $requirements,
            ],
            'checklist' => $checklist,
        ];
    }

    /**
     * Count incomplete Updating compliance for a set of scholars with bounded
     * aggregate queries instead of evaluating each scholar's full history.
     *
     * Final application approval still uses evaluationSnapshot() inside its
     * locked transaction.
     *
     * @param  array<int, int|string>  $userIds
     */
    public function incompleteUpdatingComplianceCount(
        array $userIds,
        int $termId,
        ?ScholarshipRuleSet $rules = null,
    ): int {
        $ids = collect($userIds)
            ->filter(fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return 0;
        }

        $rules ??= $this->ruleSetFor($termId, ScholarshipApplicationPurpose::UpdatingMidterm->value);

        if (blank($rules->configuration['approval_policy'] ?? null)) {
            return count($ids);
        }

        $incomplete = array_fill_keys($ids, false);
        $requiredGratisHours = $this->requiredGratisHours($rules);

        $activeAssignmentIds = StudentDutyAssignment::query()
            ->whereIn('student_id', $ids)
            ->where('academic_term_id', $termId)
            ->whereIn('duty_type', StudentDutyAssignment::TYPES)
            ->select('id');

        $gratisHours = GratisHour::query()
            ->whereIn('student_duty_assignment_id', $activeAssignmentIds)
            ->whereNotNull('verified_at')
            ->select('user_id')
            ->selectRaw('SUM(hours) as verified_hours')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        foreach ($ids as $id) {
            if ((float) ($gratisHours->get($id)?->verified_hours ?? 0) < $requiredGratisHours) {
                $incomplete[$id] = true;
            }
        }

        $latestGradeSlips = GradeSlipSubmission::query()
            ->whereIn('user_id', $ids)
            ->where('academic_term_id', $termId)
            ->whereRaw('grade_slip_submissions.id = (
                SELECT latest_grade_slip.id
                FROM grade_slip_submissions AS latest_grade_slip
                WHERE latest_grade_slip.user_id = grade_slip_submissions.user_id
                    AND latest_grade_slip.academic_term_id = grade_slip_submissions.academic_term_id
                ORDER BY latest_grade_slip.submission_date DESC, latest_grade_slip.id DESC
                LIMIT 1
            )')
            ->get(['user_id', 'status', 'gwa'])
            ->keyBy('user_id');
        $maximumGwa = $this->maximumGwa($rules);

        foreach ($ids as $id) {
            $gradeSlip = $latestGradeSlips->get($id);

            if ($gradeSlip === null
                || $gradeSlip->status !== 'verified'
                || $gradeSlip->gwa === null
                || (float) $gradeSlip->gwa > $maximumGwa) {
                $incomplete[$id] = true;
            }
        }

        $caregroupAttendance = CaregroupAttendance::query()
            ->whereIn('user_id', $ids)
            ->where('academic_term_id', $termId)
            ->select('user_id')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended_count')
            ->selectRaw('SUM(CASE WHEN attended = 1 AND verified_at IS NULL THEN 1 ELSE 0 END) as unverified_count')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');
        $requiredCaregroupCount = $this->requiredCaregroupCount($rules);

        foreach ($ids as $id) {
            $attendance = $caregroupAttendance->get($id);

            if ($attendance === null
                || (int) $attendance->total_count === 0
                || (int) $attendance->attended_count < $requiredCaregroupCount
                || (int) $attendance->unverified_count > 0) {
                $incomplete[$id] = true;
            }
        }

        $pastSchedules = FellowshipSchedule::query()
            ->where('academic_term_id', $termId)
            ->whereDate('scheduled_date', '<', Carbon::today()->toDateString());
        $pastScheduleCount = (clone $pastSchedules)->count();
        $fellowshipAttendance = $pastScheduleCount === 0
            ? collect()
            : FellowshipAttendance::query()
                ->whereIn('user_id', $ids)
                ->whereIn('fellowship_schedule_id', (clone $pastSchedules)->select('id'))
                ->select('user_id')
                ->selectRaw('SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended_count')
                ->selectRaw('SUM(CASE WHEN attended = 1 AND verified_at IS NULL THEN 1 ELSE 0 END) as unverified_count')
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');
        $requiredFellowshipCount = $this->requiredFellowshipCount($rules);

        foreach ($ids as $id) {
            $attendance = $fellowshipAttendance->get($id);

            if ($pastScheduleCount === 0
                || $attendance === null
                || (int) $attendance->attended_count < $requiredFellowshipCount
                || (int) $attendance->unverified_count > 0) {
                $incomplete[$id] = true;
            }
        }

        $requiredDevotionMonths = $this->devotionRequiredMonths($rules);

        if ($requiredDevotionMonths > 0) {
            $notebooks = DevotionNotebook::query()
                ->whereIn('user_id', $ids)
                ->where('academic_term_id', $termId)
                ->whereBetween('month_number', [1, $requiredDevotionMonths])
                ->orderBy('id')
                ->get(['user_id', 'month_number', 'status'])
                ->groupBy('user_id')
                ->map(fn ($records) => $records->keyBy('month_number'));
            $verifications = DevotionVerification::query()
                ->whereIn('user_id', $ids)
                ->where('academic_term_id', $termId)
                ->whereBetween('month_number', [1, $requiredDevotionMonths])
                ->orderBy('id')
                ->get(['user_id', 'month_number', 'status'])
                ->groupBy('user_id')
                ->map(fn ($records) => $records->keyBy('month_number'));

            foreach ($ids as $id) {
                $studentNotebooks = $notebooks->get($id, collect());
                $studentVerifications = $verifications->get($id, collect());
                $allMonthsApproved = true;

                for ($month = 1; $month <= $requiredDevotionMonths; $month++) {
                    $verification = $studentVerifications->get($month);
                    $record = $studentNotebooks->get($month);
                    $status = match ($verification?->status) {
                        'verified' => 'approved',
                        'revoked' => 'rejected',
                        default => $record?->status ?? 'not_started',
                    };

                    if ($status !== 'approved') {
                        $allMonthsApproved = false;

                        break;
                    }
                }

                if (! $allMonthsApproved) {
                    $incomplete[$id] = true;
                }
            }
        }

        return collect($incomplete)->filter()->count();
    }

    public function requiredGratisHours(?ScholarshipRuleSet $rules = null): int
    {
        return ($rules ?? $this->currentRuleSet())->gratis_required_hours;
    }

    public function requiredFellowshipCount(?ScholarshipRuleSet $rules = null): int
    {
        return ($rules ?? $this->currentRuleSet())->fellowship_required_count;
    }

    public function requiredCaregroupCount(?ScholarshipRuleSet $rules = null): int
    {
        return ($rules ?? $this->currentRuleSet())->caregroup_required_count;
    }

    public function devotionRequiredMonths(?ScholarshipRuleSet $rules = null): int
    {
        return ($rules ?? $this->currentRuleSet())->devotion_required_months;
    }

    public function maximumGwa(?ScholarshipRuleSet $rules = null): float
    {
        return ($rules ?? $this->currentRuleSet())->maximum_gwa;
    }

    /**
     * Get the total verified gratis hours for a user in a given term.
     */
    public function totalGratisHours(User $user, int $termId): float
    {
        $assignmentId = StudentDutyAssignment::query()
            ->where('student_id', $user->id)
            ->where('academic_term_id', $termId)
            ->whereIn('duty_type', StudentDutyAssignment::TYPES)
            ->value('id');

        if ($assignmentId === null) {
            return 0.0;
        }

        return (float) $user->gratisHours()
            ->where('academic_term_id', $termId)
            ->where('student_duty_assignment_id', $assignmentId)
            ->whereNotNull('verified_at')
            ->sum('hours');
    }

    /**
     * Get fellowship attendance count for a user in a given term.
     *
     * @return array{attended: int, total: int}
     */
    public function fellowshipAttendanceCount(User $user, int $termId): array
    {
        $scheduleIds = FellowshipSchedule::query()
            ->where('academic_term_id', $termId)
            ->pluck('id');

        $total = $scheduleIds->count();

        if ($total === 0) {
            return ['attended' => 0, 'total' => 0];
        }

        $attended = $user->fellowshipAttendances()
            ->whereIn('fellowship_schedule_id', $scheduleIds)
            ->where('attended', true)
            ->count();

        return ['attended' => $attended, 'total' => $total];
    }

    /**
     * Get caregroup attendance count for a user in a given term.
     *
     * @return array{attended: int, total: int}
     */
    public function caregroupAttendanceCount(User $user, int $termId): array
    {
        $records = $user->caregroupAttendances()
            ->where('academic_term_id', $termId)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended_count')
            ->first();

        return [
            'attended' => (int) ($records?->attended_count ?? 0),
            'total' => (int) ($records?->total ?? 0),
        ];
    }

    /**
     * Get the devotion notebook status for a user in a given term.
     * Returns: 'not_submitted', 'pending', 'approved', 'rejected'
     */
    public function devotionNotebookStatus(User $user, int $termId): string
    {
        $latest = $user->devotionNotebooks()
            ->where('academic_term_id', $termId)
            ->latest('submission_date')
            ->first();

        if ($latest === null) {
            return 'not_submitted';
        }

        return $latest->status;
    }

    /**
     * Get the grade slip status for a user in a given term.
     * Returns: 'not_submitted', 'pending', 'verified', 'rejected'
     */
    public function gradeSlipStatus(User $user, int $termId): string
    {
        $latest = $user->gradeSlipSubmissions()
            ->where('academic_term_id', $termId)
            ->latest('submission_date')
            ->first();

        if ($latest === null) {
            return 'not_submitted';
        }

        return $latest->status;
    }

    /**
     * Derive the fellowship attendance dashboard status for a user in a given term.
     *
     * Uses a count-based approach requiring the configured number of attendances.
     * Only past schedules (scheduled_date before today) are counted toward the requirement.
     *
     * @return array{status: string, attended: int, total: int, requirementMet: bool}
     */
    public function deriveFellowshipStatus(User $user, int $termId, ?ScholarshipRuleSet $rules = null): array
    {
        $scheduleIds = FellowshipSchedule::query()
            ->where('academic_term_id', $termId)
            ->pluck('id');

        if ($scheduleIds->isEmpty()) {
            return [
                'status' => 'not_started',
                'attended' => 0,
                'total' => 0,
                'requirementMet' => false,
            ];
        }

        // Count total past schedules (scheduled_date < today)
        $total = FellowshipSchedule::query()
            ->whereIn('id', $scheduleIds)
            ->whereDate('scheduled_date', '<', Carbon::today()->toDateString())
            ->count();

        if ($total === 0) {
            return [
                'status' => 'not_started',
                'attended' => 0,
                'total' => 0,
                'requirementMet' => false,
            ];
        }

        // Count the user's attended records among PAST schedules only
        $pastScheduleIds = FellowshipSchedule::query()
            ->whereIn('id', $scheduleIds)
            ->whereDate('scheduled_date', '<', Carbon::today()->toDateString())
            ->pluck('id');

        $attended = $user->fellowshipAttendances()
            ->whereIn('fellowship_schedule_id', $pastScheduleIds)
            ->where('attended', true)
            ->count();

        if ($attended < $this->requiredFellowshipCount($rules)) {
            return [
                'status' => 'in_progress',
                'attended' => $attended,
                'total' => $total,
                'requirementMet' => false,
            ];
        }

        // Once the configured count is met, check if any are unverified.
        $unverified = $user->fellowshipAttendances()
            ->whereIn('fellowship_schedule_id', $pastScheduleIds)
            ->where('attended', true)
            ->whereNull('verified_at')
            ->exists();

        $status = $unverified ? 'pending_verification' : 'complete';

        return [
            'status' => $status,
            'attended' => $attended,
            'total' => $total,
            'requirementMet' => true,
        ];
    }

    /**
     * Derive the caregroup attendance dashboard status for a user in a given term.
     *
     * Uses a count-based approach requiring 8 attendances.
     *
     * @return array{status: string, attended: int, total: int, requirementMet: bool}
     */
    public function deriveCaregroupStatus(User $user, int $termId, ?ScholarshipRuleSet $rules = null): array
    {
        $records = $user->caregroupAttendances()
            ->where('academic_term_id', $termId)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended_count')
            ->first();

        $total = (int) ($records?->total ?? 0);
        $attended = (int) ($records?->attended_count ?? 0);

        if ($total === 0) {
            return [
                'status' => 'not_started',
                'attended' => 0,
                'total' => 0,
                'requirementMet' => false,
            ];
        }

        if ($attended < $this->requiredCaregroupCount($rules)) {
            return [
                'status' => 'in_progress',
                'attended' => $attended,
                'total' => $total,
                'requirementMet' => false,
            ];
        }

        // Once the configured count is met, check if any attended records are unverified.
        $unverified = $user->caregroupAttendances()
            ->where('academic_term_id', $termId)
            ->where('attended', true)
            ->whereNull('verified_at')
            ->exists();

        $status = $unverified ? 'pending_verification' : 'complete';

        return [
            'status' => $status,
            'attended' => $attended,
            'total' => $total,
            'requirementMet' => true,
        ];
    }

    /**
     * Get the devotion notebook status for each required month in a term.
     *
     * @return array<int, array{month: int, status: string, submission: mixed, rejection_reason: string|null}>
     */
    public function devotionMonthlyStatus(User $user, int $termId, ?ScholarshipRuleSet $rules = null): array
    {
        $months = [];
        $requiredMonths = $this->devotionRequiredMonths($rules);
        $records = $user->devotionNotebooks()
            ->where('academic_term_id', $termId)
            ->whereBetween('month_number', [1, $requiredMonths])
            ->get()
            ->keyBy('month_number');
        $verifications = $user->devotionVerifications()
            ->where('academic_term_id', $termId)
            ->whereBetween('month_number', [1, $requiredMonths])
            ->get()
            ->keyBy('month_number');

        for ($month = 1; $month <= $requiredMonths; $month++) {
            $verification = $verifications->get($month);
            $record = $records->get($month);

            if ($verification?->status === 'verified') {
                $months[] = [
                    'month' => $month,
                    'status' => 'approved',
                    'submission' => $verification,
                    'rejection_reason' => null,
                ];

                continue;
            }

            if ($verification?->status === 'revoked') {
                $months[] = [
                    'month' => $month,
                    'status' => 'rejected',
                    'submission' => $verification,
                    'rejection_reason' => $verification->revocation_reason,
                ];

                continue;
            }

            if ($record === null) {
                $months[] = [
                    'month' => $month,
                    'status' => 'not_started',
                    'submission' => null,
                    'rejection_reason' => null,
                ];
            } else {
                $months[] = [
                    'month' => $month,
                    'status' => $record->status,
                    'submission' => $record,
                    'rejection_reason' => $record->rejection_reason,
                ];
            }
        }

        return $months;
    }

    /**
     * Get a breakdown of gratis hours by duty type for a user in a given term.
     *
     * @return array{assignment: ?StudentDutyAssignment, totalHours: float, verifiedHours: float, regularDuty: array{hours: float, verifiedHours: float}, advanceDuty: array{hours: float, verifiedHours: float}, entries: Collection}
     */
    public function gratisHourBreakdown(User $user, int $termId): array
    {
        $assignment = StudentDutyAssignment::query()
            ->with(['batch', 'assigner:id,name'])
            ->where('student_id', $user->id)
            ->where('academic_term_id', $termId)
            ->first();

        $entries = $user->gratisHours()
            ->where('academic_term_id', $termId)
            ->with('studentDutyAssignment.batch')
            ->orderBy('created_at', 'desc')
            ->get();

        $assignedEntries = $assignment === null || ! in_array($assignment->duty_type, StudentDutyAssignment::TYPES, true)
            ? collect()
            : $entries->where('student_duty_assignment_id', $assignment->id);
        $totalHours = (float) $assignedEntries->sum('hours');
        $verifiedHours = (float) $assignedEntries->whereNotNull('verified_at')->sum('hours');

        $regularDutyHours = $assignment?->duty_type === 'regular_duty' ? $totalHours : 0.0;
        $regularDutyVerified = $assignment?->duty_type === 'regular_duty' ? $verifiedHours : 0.0;
        $advanceDutyHours = $assignment?->duty_type === 'advance_duty' ? $totalHours : 0.0;
        $advanceDutyVerified = $assignment?->duty_type === 'advance_duty' ? $verifiedHours : 0.0;

        return [
            'assignment' => $assignment,
            'totalHours' => $totalHours,
            'verifiedHours' => $verifiedHours,
            'regularDuty' => [
                'hours' => $regularDutyHours,
                'verifiedHours' => $regularDutyVerified,
            ],
            'advanceDuty' => [
                'hours' => $advanceDutyHours,
                'verifiedHours' => $advanceDutyVerified,
            ],
            'entries' => $entries,
        ];
    }

    /**
     * Build the complete legacy checklist before applying cycle-specific filters.
     *
     * @return array<int, array{key: string, label: string, status: string, isComplete: bool, route: string}>
     */
    private function fullChecklist(User $user, int $termId, ?ScholarshipRuleSet $rules = null): array
    {
        $rules ??= $this->currentRuleSet();
        $fellowshipStatus = $this->deriveFellowshipStatus($user, $termId, $rules);
        $caregroupStatus = $this->deriveCaregroupStatus($user, $termId, $rules);
        $devotionMonths = $this->devotionMonthlyStatus($user, $termId, $rules);
        $devotionAllApproved = collect($devotionMonths)->every(fn (array $month): bool => $month['status'] === 'approved');

        $gradeSlip = $user->gradeSlipSubmissions()
            ->where('academic_term_id', $termId)
            ->latest('submission_date')
            ->first();

        $gradeSlipComplete = $gradeSlip !== null
            && $gradeSlip->status === 'verified'
            && (float) $gradeSlip->gwa <= $this->maximumGwa($rules);

        $gratisVerifiedHours = $this->totalGratisHours($user, $termId);
        $requiredGratisHours = $this->requiredGratisHours($rules);
        $requiredFellowshipCount = $this->requiredFellowshipCount($rules);
        $requiredCaregroupCount = $this->requiredCaregroupCount($rules);
        $requiredDevotionMonths = $this->devotionRequiredMonths($rules);
        $maximumGwa = $this->maximumGwa($rules);

        return [
            [
                'key' => 'gratis_hours',
                'label' => "Gratis Hours ({$requiredGratisHours} hrs)",
                'status' => $gratisVerifiedHours >= $requiredGratisHours ? 'complete' : 'incomplete',
                'isComplete' => $gratisVerifiedHours >= $requiredGratisHours,
                'route' => 'student.gratis-hours',
            ],
            [
                'key' => 'fellowship',
                'label' => "Fellowship Attendance ({$requiredFellowshipCount}/{$requiredFellowshipCount})",
                'status' => $fellowshipStatus['status'],
                'isComplete' => $fellowshipStatus['requirementMet'] && $fellowshipStatus['status'] === 'complete',
                'route' => 'student.fellowships',
            ],
            [
                'key' => 'caregroup',
                'label' => "Caregroup Attendance ({$requiredCaregroupCount}/{$requiredCaregroupCount})",
                'status' => $caregroupStatus['status'],
                'isComplete' => $caregroupStatus['requirementMet'] && $caregroupStatus['status'] === 'complete',
                'route' => 'student.caregroup',
            ],
            [
                'key' => 'devotion_notebook',
                'label' => "Devotion Notebook ({$requiredDevotionMonths} months)",
                'status' => $devotionAllApproved ? 'complete' : 'incomplete',
                'isComplete' => $devotionAllApproved,
                'route' => 'student.devotion-notebook',
            ],
            [
                'key' => 'grade_slip',
                'label' => 'Grade Slip (GWA ≤ '.number_format($maximumGwa, 2).')',
                'status' => $gradeSlipComplete ? 'complete' : 'incomplete',
                'isComplete' => $gradeSlipComplete,
                'route' => 'student.grade-slip',
            ],
        ];
    }

    /**
     * Get the Updating checklist: gratis, fellowship, caregroup, devotion, and grade slip.
     *
     * @return array<int, array{key: string, label: string, status: string, isComplete: bool, route: string}>
     */
    public function updatingChecklist(User $user, int $termId, ?ScholarshipRuleSet $rules = null): array
    {
        return $this->fullChecklist($user, $termId, $rules);
    }

    /**
     * Get the Renewal checklist. Devotion is an Updating requirement only.
     *
     * @return array<int, array{key: string, label: string, status: string, isComplete: bool, route: string}>
     */
    public function renewalChecklist(
        User $user,
        int $termId,
        ?ScholarshipRuleSet $rules = null,
        ?RenewalRequest $request = null,
    ): array {
        $checklist = array_values(array_filter(
            $this->fullChecklist($user, $termId, $rules),
            fn (array $item): bool => $item['key'] !== 'devotion_notebook',
        ));

        $verifiedGradeSlipExists = GradeSlipSubmission::query()
            ->where('user_id', $user->id)
            ->where('academic_term_id', $termId)
            ->where('status', 'verified')
            ->where('gwa', '<=', $this->maximumGwa($rules))
            ->exists();

        $renewalGradeslipComplete = $verifiedGradeSlipExists || ($request !== null
            ? $request->renewalDocuments()
                ->where('type', 'gradeslip')
                ->where('status', 'verified')
                ->exists()
            : $user->renewalRequests()
                ->where('academic_term_id', $termId)
                ->whereIn('status', ['draft', 'submitted', 'pending_review', 'approved'])
                ->whereHas('renewalDocuments', function ($query): void {
                    $query
                        ->where('type', 'gradeslip')
                        ->where('status', 'verified');
                })
                ->exists());

        $checklist = array_map(function (array $item) use ($renewalGradeslipComplete): array {
            if ($item['key'] !== 'grade_slip') {
                return $item;
            }

            return [
                ...$item,
                'label' => 'Gradeslip (verified)',
                'status' => $renewalGradeslipComplete ? 'complete' : 'incomplete',
                'isComplete' => $renewalGradeslipComplete,
            ];
        }, $checklist);

        $oldCorComplete = $request !== null
            ? $request->renewalDocuments()
                ->where('type', 'old_cor')
                ->where('status', 'verified')
                ->exists()
            : $user->renewalRequests()
                ->where('academic_term_id', $termId)
                ->whereIn('status', ['draft', 'submitted', 'pending_review', 'approved'])
                ->whereHas('renewalDocuments', function ($query): void {
                    $query
                        ->where('type', 'old_cor')
                        ->where('status', 'verified');
                })
                ->exists();

        $oldCor = [
            'key' => 'old_cor',
            'label' => 'Old COR (verified)',
            'status' => $oldCorComplete ? 'complete' : 'incomplete',
            'isComplete' => $oldCorComplete,
            'route' => 'student.renewal',
        ];
        $gradeSlipIndex = collect($checklist)->search(
            static fn (array $item): bool => $item['key'] === 'grade_slip',
        );

        if ($gradeSlipIndex === false) {
            $checklist[] = $oldCor;
        } else {
            array_splice($checklist, $gradeSlipIndex, 0, [$oldCor]);
        }

        return $checklist;
    }

    /**
     * Preserve the legacy method for Updating screens.
     *
     * @return array<int, array{key: string, label: string, status: string, isComplete: bool, route: string}>
     */
    public function complianceChecklist(User $user, int $termId): array
    {
        return $this->fullChecklist($user, $termId);
    }

    public function renewalRequirementsComplete(
        User $user,
        int $termId,
        ?ScholarshipRuleSet $rules = null,
    ): bool {
        return collect($this->renewalChecklist($user, $termId, $rules))
            ->every(fn (array $item): bool => $item['isComplete']);
    }

    /**
     * Check if a user is eligible for renewal in a given term.
     */
    public function isEligibleForRenewal(
        User $user,
        int $termId,
        ?ScholarshipRuleSet $rules = null,
    ): bool {
        if (! $this->renewalRequirementsComplete($user, $termId, $rules)) {
            return false;
        }

        return RenewalWindow::query()
            ->where('academic_term_id', $termId)
            ->active()
            ->exists();
    }

    /**
     * Get the total submitted gratis hours for a user in a given term
     * (including unverified hours, for the progress bar).
     */
    public function totalSubmittedGratisHours(User $user, int $termId): float
    {
        $assignmentId = StudentDutyAssignment::query()
            ->where('student_id', $user->id)
            ->where('academic_term_id', $termId)
            ->whereIn('duty_type', StudentDutyAssignment::TYPES)
            ->value('id');

        if ($assignmentId === null) {
            return 0.0;
        }

        return (float) $user->gratisHours()
            ->where('academic_term_id', $termId)
            ->where('student_duty_assignment_id', $assignmentId)
            ->sum('hours');
    }

    /**
     * Derive the gratis-hours dashboard status for a user in a given term.
     *
     * @return array{status: string, totalHours: float, verifiedHours: float}
     */
    public function deriveGratisStatus(User $user, int $termId, ?ScholarshipRuleSet $rules = null): array
    {
        $totalHours = $this->totalSubmittedGratisHours($user, $termId);
        $verifiedHours = $this->totalGratisHours($user, $termId);
        $requiredHours = $this->requiredGratisHours($rules);

        if ($totalHours === 0.0) {
            return [
                'status' => 'not_started',
                'totalHours' => 0.0,
                'verifiedHours' => 0.0,
            ];
        }

        if ($verifiedHours >= $requiredHours) {
            return [
                'status' => 'complete',
                'totalHours' => $totalHours,
                'verifiedHours' => $verifiedHours,
            ];
        }

        if ($totalHours >= $requiredHours) {
            return [
                'status' => 'pending_verification',
                'totalHours' => $totalHours,
                'verifiedHours' => $verifiedHours,
            ];
        }

        return [
            'status' => 'in_progress',
            'totalHours' => $totalHours,
            'verifiedHours' => $verifiedHours,
        ];
    }

    /**
     * Get the devotion-notebook display status and description for a user in a given term.
     *
     * @return array{status: string, description: string}
     */
    public function devotionNotebookStatusWithDescription(
        User $user,
        int $termId,
        ?ScholarshipRuleSet $rules = null,
    ): array {
        $months = $this->devotionMonthlyStatus($user, $termId, $rules);
        $requiredMonths = $this->devotionRequiredMonths($rules);

        $allApproved = collect($months)->every(fn ($m) => $m['status'] === 'approved');

        if ($allApproved) {
            return [
                'status' => 'complete',
                'description' => "All {$requiredMonths} months approved.",
            ];
        }

        $anyRejected = collect($months)->contains(fn ($m) => $m['status'] === 'rejected');

        if ($anyRejected) {
            return [
                'status' => 'rejected',
                'description' => 'One or more months were rejected.',
            ];
        }

        $anyPending = collect($months)->contains(fn ($m) => $m['status'] === 'pending');

        if ($anyPending) {
            return [
                'status' => 'pending_verification',
                'description' => 'Awaiting verification of some months.',
            ];
        }

        $anySubmitted = collect($months)->contains(fn ($m) => $m['status'] !== 'not_started');

        if ($anySubmitted) {
            return [
                'status' => 'in_progress',
                'description' => 'Some months have been submitted.',
            ];
        }

        return [
            'status' => 'not_started',
            'description' => 'No submissions yet.',
        ];
    }

    /**
     * Get the grade-slip display status and description for a user in a given term.
     *
     * @return array{status: string, description: string, gwa: float|null}
     */
    public function gradeSlipStatusWithDescription(
        User $user,
        int $termId,
        ?ScholarshipRuleSet $rules = null,
    ): array {
        $latest = $user->gradeSlipSubmissions()
            ->where('academic_term_id', $termId)
            ->latest('submission_date')
            ->first();

        if ($latest === null) {
            return [
                'status' => 'not_started',
                'description' => 'No submission yet.',
                'gwa' => null,
            ];
        }

        $gwa = $latest->gwa !== null ? (float) $latest->gwa : null;

        // If verified but GWA exceeds the maximum allowed threshold
        $maximumGwa = $this->maximumGwa($rules);

        if ($latest->status === 'verified' && $gwa !== null && $gwa > $maximumGwa) {
            return [
                'status' => 'rejected',
                'description' => 'GWA must be '.number_format($maximumGwa, 2).' or better.',
                'gwa' => $gwa,
            ];
        }

        $result = match ($latest->status) {
            'pending' => [
                'status' => 'pending_verification',
                'description' => 'Awaiting admin verification.',
            ],
            'verified' => [
                'status' => 'complete',
                'description' => 'Verified.',
            ],
            'rejected' => [
                'status' => 'rejected',
                'description' => filled($latest->notes) ? (string) $latest->notes : 'Submission was rejected.',
            ],
            default => [
                'status' => 'in_progress',
                'description' => 'Submitted, awaiting processing.',
            ],
        };

        $result['gwa'] = $gwa;

        return $result;
    }

    /**
     * Get upcoming fellowship schedules for a term.
     *
     * @return Collection<int, FellowshipSchedule>
     */
    public function upcomingFellowshipSchedules(int $termId, int $limit = 5): Collection
    {
        return FellowshipSchedule::query()
            ->where('academic_term_id', $termId)
            ->upcoming($limit)
            ->get();
    }

    /**
     * Get upcoming fellowship schedules for a term with the user's attendance eager-loaded.
     *
     * @return Collection<int, FellowshipSchedule>
     */
    public function upcomingFellowshipSchedulesWithAttendance(User $user, int $termId, int $limit = 10): Collection
    {
        $schedules = $this->upcomingFellowshipSchedules($termId, $limit);

        $schedules->load(['attendances' => function ($query) use ($user): void {
            $query->where('user_id', $user->id);
        }]);

        return $schedules;
    }
}
