<?php

namespace App\Services;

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
    public const MIN_GRATIS_HOURS = 40;

    public const MIN_FELLOWSHIP_PERCENT = 80;

    public const MIN_CAREGROUP_PERCENT = 75;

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
     * Check if a user is eligible for renewal in a given term.
     */
    public function isEligibleForRenewal(User $user, int $termId): bool
    {
        // Check gratis hours threshold
        $gratisHours = $this->totalGratisHours($user, $termId);
        if ($gratisHours < self::MIN_GRATIS_HOURS) {
            return false;
        }

        // Check fellowship attendance threshold
        $fellowship = $this->fellowshipAttendanceCount($user, $termId);
        if ($fellowship['total'] > 0) {
            $percent = ($fellowship['attended'] / $fellowship['total']) * 100;
            if ($percent < self::MIN_FELLOWSHIP_PERCENT) {
                return false;
            }
        }

        // Check caregroup attendance threshold
        $caregroup = $this->caregroupAttendanceCount($user, $termId);
        if ($caregroup['total'] > 0) {
            $percent = ($caregroup['attended'] / $caregroup['total']) * 100;
            if ($percent < self::MIN_CAREGROUP_PERCENT) {
                return false;
            }
        }

        // Devotion notebook must be approved
        $devotionStatus = $this->devotionNotebookStatus($user, $termId);
        if ($devotionStatus !== 'approved') {
            return false;
        }

        // Grade slip must be verified
        $gradeSlipStatus = $this->gradeSlipStatus($user, $termId);
        if ($gradeSlipStatus !== 'verified') {
            return false;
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
     * Derive the fellowship attendance dashboard status for a user in a given term.
     *
     * @return array{status: string, attended: int, total: int}
     */
    public function deriveFellowshipStatus(User $user, int $termId): array
    {
        $scheduleIds = FellowshipSchedule::query()
            ->where('academic_term_id', $termId)
            ->pluck('id');

        $total = $scheduleIds->count();

        if ($total === 0) {
            return [
                'status' => 'not_started',
                'attended' => 0,
                'total' => 0,
            ];
        }

        $attended = $user->fellowshipAttendances()
            ->whereIn('fellowship_schedule_id', $scheduleIds)
            ->where('attended', true)
            ->count();

        // Check if any events are still upcoming (term still in progress)
        $hasUpcoming = FellowshipSchedule::query()
            ->whereIn('id', $scheduleIds)
            ->whereDate('scheduled_date', '>=', Carbon::today()->toDateString())
            ->exists();

        if ($hasUpcoming || $attended === 0) {
            return [
                'status' => 'in_progress',
                'attended' => $attended,
                'total' => $total,
            ];
        }

        $percent = ($attended / $total) * 100;

        if ($percent >= self::MIN_FELLOWSHIP_PERCENT) {
            // Check if any attendances are still unverified
            $unverified = $user->fellowshipAttendances()
                ->whereIn('fellowship_schedule_id', $scheduleIds)
                ->where('attended', true)
                ->whereNull('verified_at')
                ->exists();

            return [
                'status' => $unverified ? 'pending_verification' : 'complete',
                'attended' => $attended,
                'total' => $total,
            ];
        }

        return [
            'status' => 'incomplete',
            'attended' => $attended,
            'total' => $total,
        ];
    }

    /**
     * Derive the caregroup attendance dashboard status for a user in a given term.
     *
     * @return array{status: string, attended: int, total: int}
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
            ];
        }

        if ($attended === 0) {
            return [
                'status' => 'in_progress',
                'attended' => $attended,
                'total' => $total,
            ];
        }

        $percent = ($attended / $total) * 100;

        if ($percent >= self::MIN_CAREGROUP_PERCENT) {
            $unverified = $user->caregroupAttendances()
                ->where('academic_term_id', $termId)
                ->where('attended', true)
                ->whereNull('verified_at')
                ->exists();

            return [
                'status' => $unverified ? 'pending_verification' : 'complete',
                'attended' => $attended,
                'total' => $total,
            ];
        }

        return [
            'status' => 'incomplete',
            'attended' => $attended,
            'total' => $total,
        ];
    }

    /**
     * Get the devotion-notebook display status and description for a user in a given term.
     *
     * @return array{status: string, description: string}
     */
    public function devotionNotebookStatusWithDescription(User $user, int $termId): array
    {
        $latest = $user->devotionNotebooks()
            ->where('academic_term_id', $termId)
            ->latest('submission_date')
            ->first();

        if ($latest === null) {
            return [
                'status' => 'not_started',
                'description' => 'No submission yet.',
            ];
        }

        return match ($latest->status) {
            'pending' => [
                'status' => 'pending_verification',
                'description' => 'Awaiting admin verification.',
            ],
            'approved' => [
                'status' => 'complete',
                'description' => 'Approved.',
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
    }

    /**
     * Get the grade-slip display status and description for a user in a given term.
     *
     * @return array{status: string, description: string}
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
            ];
        }

        return match ($latest->status) {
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
}
