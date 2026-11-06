<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\User;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Scholarship Dashboard')]
class ScholarshipDashboard extends Component
{
    use EnsuresSuperAdminAccess;

    public function mount(): void
    {
        $this->ensurePermissionAccess('scholarship.dashboard.access');
    }

    public function render(): View
    {
        $termId = AcademicTerm::activeId();

        return view('livewire.scholarship-dashboard', [
            'activeTerm' => AcademicTerm::active(),
            'pendingRenewals' => $termId === null ? 0 : RenewalRequest::query()
                ->where('academic_term_id', $termId)
                ->where('status', 'submitted')
                ->count(),
            'pendingDocuments' => $termId === null ? 0 : GradeSlipSubmission::query()
                ->where('academic_term_id', $termId)
                ->where('status', 'pending')
                ->count() + DevotionNotebook::query()
                ->where('academic_term_id', $termId)
                ->where('status', 'pending')
                ->count(),
            'unverifiedGratis' => $termId === null ? 0 : GratisHour::query()
                ->where('academic_term_id', $termId)
                ->whereNull('verified_at')
                ->count(),
            'incompleteCompliance' => $termId === null ? 0 : $this->incompleteComplianceCount($termId),
            'upcomingActivities' => $this->upcomingActivities($termId),
        ]);
    }

    /**
     * Count active scholars who have not met all renewal requirements for the active term.
     */
    private function incompleteComplianceCount(int $termId): int
    {
        $scholarIds = User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->whereHas('academicTerms', fn (Builder $query): Builder => $query->whereKey($termId))
            ->pluck('id');

        if ($scholarIds->isEmpty()) {
            return 0;
        }

        $gratisIds = GratisHour::query()
            ->whereIn('user_id', $scholarIds)
            ->where('academic_term_id', $termId)
            ->whereNotNull('verified_at')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('SUM(hours) >= ?', [StudentComplianceService::MIN_GRATIS_HOURS])
            ->pluck('user_id')
            ->all();

        $pastScheduleIds = FellowshipSchedule::query()
            ->where('academic_term_id', $termId)
            ->whereDate('scheduled_date', '<', today())
            ->pluck('id');

        $fellowshipIds = FellowshipAttendance::query()
            ->whereIn('user_id', $scholarIds)
            ->whereIn('fellowship_schedule_id', $pastScheduleIds)
            ->where('attended', true)
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= ?', [StudentComplianceService::MIN_FELLOWSHIP_COUNT])
            ->pluck('user_id')
            ->all();

        $caregroupIds = CaregroupAttendance::query()
            ->whereIn('user_id', $scholarIds)
            ->where('academic_term_id', $termId)
            ->where('attended', true)
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= ?', [StudentComplianceService::MIN_CAREGROUP_COUNT])
            ->pluck('user_id')
            ->all();

        $devotionIds = DevotionNotebook::query()
            ->whereIn('user_id', $scholarIds)
            ->where('academic_term_id', $termId)
            ->where('status', 'approved')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(DISTINCT month_number) >= ?', [StudentComplianceService::MAX_DEVOTION_MONTHS])
            ->pluck('user_id')
            ->all();

        $gradeIds = GradeSlipSubmission::query()
            ->whereIn('user_id', $scholarIds)
            ->where('academic_term_id', $termId)
            ->orderByDesc('submission_date')
            ->orderByDesc('id')
            ->get(['user_id', 'status', 'gwa'])
            ->unique('user_id')
            ->filter(fn (GradeSlipSubmission $submission): bool => $submission->status === 'verified'
                && $submission->gwa !== null
                && (float) $submission->gwa <= StudentComplianceService::MIN_GWA)
            ->pluck('user_id')
            ->all();

        $completeIds = array_intersect($gratisIds, $fellowshipIds, $caregroupIds, $devotionIds, $gradeIds);

        return max(0, $scholarIds->count() - count($completeIds));
    }

    /**
     * @return Collection<int, FellowshipSchedule>
     */
    private function upcomingActivities(?int $termId): Collection
    {
        if ($termId === null) {
            return new Collection;
        }

        return FellowshipSchedule::query()
            ->where('academic_term_id', $termId)
            ->whereDate('scheduled_date', '>=', today())
            ->orderBy('scheduled_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();
    }
}
