<?php

namespace App\Services;

use App\Models\DevotionNotebook;
use App\Models\FellowshipSchedule;
use App\Models\RenewalWindow;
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

    /**
     * Get the total verified gratis hours for a user in a given term.
     */
    public function totalGratisHours(User $user, int $termId): float
    {
        return (float) $user->gratisHours()
            ->where('academic_term_id', $termId)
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
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended')
            ->first();

        return [
            'attended' => (int) ($records?->attended ?? 0),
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
     * Uses a count-based approach requiring 4 attendances.
     * Only past schedules (scheduled_date before today) are counted toward the requirement.
     *
     * @return array{status: string, attended: int, total: int, requirementMet: bool}
     */
    public function deriveFellowshipStatus(User $user, int $termId): array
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

        if ($attended < self::MIN_FELLOWSHIP_COUNT) {
            return [
                'status' => 'in_progress',
                'attended' => $attended,
                'total' => $total,
                'requirementMet' => false,
            ];
        }

        // attended >= 4: check if any are unverified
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
    public function deriveCaregroupStatus(User $user, int $termId): array
    {
        $records = $user->caregroupAttendances()
            ->where('academic_term_id', $termId)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended')
            ->first();

        $total = (int) ($records?->total ?? 0);
        $attended = (int) ($records?->attended ?? 0);

        if ($total === 0) {
            return [
                'status' => 'not_started',
                'attended' => 0,
                'total' => 0,
                'requirementMet' => false,
            ];
        }

        if ($attended < self::MIN_CAREGROUP_COUNT) {
            return [
                'status' => 'in_progress',
                'attended' => $attended,
                'total' => $total,
                'requirementMet' => false,
            ];
        }

        // attended >= 8: check if any attended records are unverified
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
     * Get the devotion notebook status for each of the 4 months in a term.
     *
     * @return array<int, array{month: int, status: string, submission: mixed, rejection_reason: string|null}>
     */
    public function devotionMonthlyStatus(User $user, int $termId): array
    {
        $months = [];

        for ($month = 1; $month <= self::MAX_DEVOTION_MONTHS; $month++) {
            $record = $user->devotionNotebooks()
                ->where('academic_term_id', $termId)
                ->where('month_number', $month)
                ->first();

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
     * @return array{totalHours: float, verifiedHours: float, regularDuty: array{hours: float, verifiedHours: float}, advanceDuty: array{hours: float, verifiedHours: float}, beadleCredits: array{hours: float, verifiedHours: float}, entries: Collection}
     */
    public function gratisHourBreakdown(User $user, int $termId): array
    {
        $entries = $user->gratisHours()
            ->where('academic_term_id', $termId)
            ->orderBy('created_at', 'desc')
            ->get();

        $totalHours = (float) $entries->sum('hours');
        $verifiedHours = (float) $entries->whereNotNull('verified_at')->sum('hours');

        $regularDutyHours = (float) $entries->where('duty_type', 'regular_duty')->sum('hours');
        $regularDutyVerified = (float) $entries->where('duty_type', 'regular_duty')->whereNotNull('verified_at')->sum('hours');

        $advanceDutyHours = (float) $entries->where('duty_type', 'advance_duty')->sum('hours');
        $advanceDutyVerified = (float) $entries->where('duty_type', 'advance_duty')->whereNotNull('verified_at')->sum('hours');

        $beadleCreditsHours = (float) $entries->where('duty_type', 'beadle_credit')->sum('hours');
        $beadleCreditsVerified = (float) $entries->where('duty_type', 'beadle_credit')->whereNotNull('verified_at')->sum('hours');

        return [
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
            'beadleCredits' => [
                'hours' => $beadleCreditsHours,
                'verifiedHours' => $beadleCreditsVerified,
            ],
            'entries' => $entries,
        ];
    }

    /**
     * Get the compliance checklist for a user in a given term.
     *
     * @return array<int, array{key: string, label: string, status: string, isComplete: bool, route: string}>
     */
    public function complianceChecklist(User $user, int $termId): array
    {
        $fellowshipStatus = $this->deriveFellowshipStatus($user, $termId);
        $caregroupStatus = $this->deriveCaregroupStatus($user, $termId);
        $devotionMonths = $this->devotionMonthlyStatus($user, $termId);
        $devotionAllApproved = collect($devotionMonths)->every(fn ($m) => $m['status'] === 'approved');

        $gradeSlip = $user->gradeSlipSubmissions()
            ->where('academic_term_id', $termId)
            ->latest('submission_date')
            ->first();

        $gradeSlipComplete = $gradeSlip !== null
            && $gradeSlip->status === 'verified'
            && (float) $gradeSlip->gwa <= self::MIN_GWA;

        $gratisVerifiedHours = $this->totalGratisHours($user, $termId);

        return [
            [
                'key' => 'gratis_hours',
                'label' => 'Gratis Hours (60 hrs)',
                'status' => $gratisVerifiedHours >= self::MIN_GRATIS_HOURS ? 'complete' : 'incomplete',
                'isComplete' => $gratisVerifiedHours >= self::MIN_GRATIS_HOURS,
                'route' => 'student.gratis-hours',
            ],
            [
                'key' => 'fellowship',
                'label' => 'Fellowship Attendance (4/4)',
                'status' => $fellowshipStatus['status'],
                'isComplete' => $fellowshipStatus['requirementMet'],
                'route' => 'student.fellowships',
            ],
            [
                'key' => 'caregroup',
                'label' => 'Caregroup Attendance (8/8)',
                'status' => $caregroupStatus['status'],
                'isComplete' => $caregroupStatus['requirementMet'],
                'route' => 'student.caregroup',
            ],
            [
                'key' => 'devotion_notebook',
                'label' => 'Devotion Notebook (4 months)',
                'status' => $devotionAllApproved ? 'complete' : 'incomplete',
                'isComplete' => $devotionAllApproved,
                'route' => 'student.devotion-notebook',
            ],
            [
                'key' => 'grade_slip',
                'label' => 'Grade Slip (GWA ≤ 2.50)',
                'status' => $gradeSlipComplete ? 'complete' : 'incomplete',
                'isComplete' => $gradeSlipComplete,
                'route' => 'student.grade-slip',
            ],
        ];
    }

    /**
     * Check if a user is eligible for renewal in a given term.
     */
    public function isEligibleForRenewal(User $user, int $termId): bool
    {
        // All 5 compliance checklist items must be complete
        $checklist = $this->complianceChecklist($user, $termId);

        foreach ($checklist as $item) {
            if (! $item['isComplete']) {
                return false;
            }
        }

        // Renewal window must be open
        $windowOpen = RenewalWindow::query()
            ->where('academic_term_id', $termId)
            ->active()
            ->exists();

        if (! $windowOpen) {
            return false;
        }

        return true;
    }

    /**
     * Get the total submitted gratis hours for a user in a given term
     * (including unverified hours, for the progress bar).
     */
    public function totalSubmittedGratisHours(User $user, int $termId): float
    {
        return (float) $user->gratisHours()
            ->where('academic_term_id', $termId)
            ->sum('hours');
    }

    /**
     * Derive the gratis-hours dashboard status for a user in a given term.
     *
     * @return array{status: string, totalHours: float, verifiedHours: float}
     */
    public function deriveGratisStatus(User $user, int $termId): array
    {
        $totalHours = $this->totalSubmittedGratisHours($user, $termId);
        $verifiedHours = $this->totalGratisHours($user, $termId);

        if ($totalHours === 0.0) {
            return [
                'status' => 'not_started',
                'totalHours' => 0.0,
                'verifiedHours' => 0.0,
            ];
        }

        if ($verifiedHours >= self::MIN_GRATIS_HOURS) {
            return [
                'status' => 'complete',
                'totalHours' => $totalHours,
                'verifiedHours' => $verifiedHours,
            ];
        }

        if ($totalHours >= self::MIN_GRATIS_HOURS) {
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
     * Summarizes across all 4 months.
     *
     * @return array{status: string, description: string}
     */
    public function devotionNotebookStatusWithDescription(User $user, int $termId): array
    {
        $months = $this->devotionMonthlyStatus($user, $termId);

        $allApproved = collect($months)->every(fn ($m) => $m['status'] === 'approved');

        if ($allApproved) {
            return [
                'status' => 'complete',
                'description' => 'All 4 months approved.',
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
    public function gradeSlipStatusWithDescription(User $user, int $termId): array
    {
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
        if ($latest->status === 'verified' && $gwa !== null && $gwa > self::MIN_GWA) {
            return [
                'status' => 'rejected',
                'description' => 'GWA does not meet the minimum requirement of 2.50.',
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
                'description' => 'Submission was rejected.',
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
