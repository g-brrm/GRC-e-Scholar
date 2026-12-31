<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\CellLeaderRequest;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\User;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pastor Home')]
class PastorDashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('pastor'), 403);
    }

    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();
        $tz = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $now = Carbon::now($tz);
        $activeTerm = AcademicTerm::query()->where('is_active', true)->first();

        $scheduleQuery = FellowshipSchedule::query()
            ->when($activeTerm !== null, fn ($q) => $q->where('academic_term_id', $activeTerm->id))
            ->where(function ($q) use ($user): void {
                $q->whereHas('pastors', fn ($pastors) => $pastors->where('users.id', $user->id));
                if (filled($user->church)) {
                    $q->orWhere('church', $user->church);
                }
            });

        $scheduleIds = $activeTerm === null
            ? []
            : (clone $scheduleQuery)->pluck('id')->all();

        $upcomingSchedules = $activeTerm === null
            ? collect()
            : (clone $scheduleQuery)
                ->withCount('attendances')
                ->whereDate('scheduled_date', '>=', $now->toDateString())
                ->orderBy('scheduled_date')
                ->orderBy('start_time')
                ->limit(5)
                ->get();

        $totalAttendanceCount = $scheduleIds === []
            ? 0
            : FellowshipAttendance::query()
                ->whereIn('fellowship_schedule_id', $scheduleIds)
                ->count();

        $verifiedAttendanceCount = $scheduleIds === []
            ? 0
            : FellowshipAttendance::query()
                ->whereIn('fellowship_schedule_id', $scheduleIds)
                ->whereNotNull('verified_at')
                ->count();

        $unverifiedQuery = $scheduleIds === []
            ? null
            : FellowshipAttendance::query()
                ->with([
                    'user:id,name,user_code',
                    'fellowshipSchedule:id,title,scheduled_date',
                ])
                ->whereIn('fellowship_schedule_id', $scheduleIds)
                ->whereNull('verified_at');

        $unverifiedAttendanceCount = $unverifiedQuery?->count() ?? 0;
        $pendingAttendances = $unverifiedQuery?->latest('created_at')->limit(5)->get() ?? collect();

        $pendingLeaderRequestsCount = CellLeaderRequest::query()
            ->where('submitted_by', $user->id)
            ->where('status', CellLeaderRequest::STATUS_PENDING_REVIEW)
            ->count();

        $returnedLeaderRequestsCount = CellLeaderRequest::query()
            ->where('submitted_by', $user->id)
            ->where('status', CellLeaderRequest::STATUS_RETURNED)
            ->count();

        $churchLabel = filled($user->church) ? (string) $user->church : 'Assigned Fellowships';

        return view('livewire.pastor-dashboard', [
            'churchLabel' => $churchLabel,
            'activeTermLabel' => $activeTerm?->label ?? 'No active term',
            'weekLabel' => $now->copy()->startOfWeek()->format('M d').' – '.$now->copy()->endOfWeek()->format('M d'),
            'totalAttendanceCount' => $totalAttendanceCount,
            'verifiedAttendanceCount' => $verifiedAttendanceCount,
            'unverifiedAttendanceCount' => $unverifiedAttendanceCount,
            'upcomingSchedulesCount' => $upcomingSchedules->count(),
            'upcomingSchedules' => $upcomingSchedules,
            'pendingAttendances' => $pendingAttendances,
            'pendingLeaderRequestsCount' => $pendingLeaderRequestsCount,
            'returnedLeaderRequestsCount' => $returnedLeaderRequestsCount,
        ]);
    }
}
