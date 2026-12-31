<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\User;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cell Leader Home')]
class CellLeaderDashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('cell_group_leader'), 403);
    }

    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();
        $tz = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $now = Carbon::now($tz);
        $weekStart = $now->copy()->startOfWeek()->toDateString();
        $weekEnd = $now->copy()->endOfWeek()->toDateString();
        $activeTerm = AcademicTerm::query()->where('is_active', true)->first();

        $caregroups = $user->ledCaregroups()
            ->with(['students' => fn ($query) => $query
                ->select('users.id', 'users.name', 'users.user_code', 'users.status')
                ->where('users.status', 'active')
                ->orderBy('users.name')])
            ->get();

        $members = $caregroups
            ->flatMap(fn ($group) => $group->students)
            ->unique('id')
            ->sortBy('name')
            ->values();

        $memberIds = $members->pluck('id')->all();

        $weeklyAttendance = ($memberIds === [] || $activeTerm === null)
            ? collect()
            : CaregroupAttendance::query()
                ->whereIn('user_id', $memberIds)
                ->where('academic_term_id', $activeTerm->id)
                ->whereBetween('meeting_date', [$weekStart, $weekEnd])
                ->orderByDesc('meeting_date')
                ->get()
                ->unique('user_id')
                ->keyBy('user_id');

        $memberRows = $members->map(function (User $member) use ($weeklyAttendance): array {
            /** @var CaregroupAttendance|null $record */
            $record = $weeklyAttendance->get($member->id);

            return [
                'id' => $member->id,
                'name' => $member->name,
                'user_code' => $member->user_code ?? '—',
                'met_this_week' => $record !== null,
                'verified' => $record?->verified_at !== null,
                'meeting_date' => $record?->meeting_date?->format('M d'),
            ];
        });

        $totalMembers = $memberRows->count();
        $metThisWeekCount = $memberRows->where('met_this_week', true)->count();

        $unverifiedCaregroupCount = ($memberIds === [] || $activeTerm === null)
            ? 0
            : CaregroupAttendance::query()
                ->whereIn('user_id', $memberIds)
                ->where('academic_term_id', $activeTerm->id)
                ->whereNull('verified_at')
                ->count();

        $pendingDevotionsQuery = ($memberIds === [] || $activeTerm === null)
            ? null
            : DevotionNotebook::query()
                ->with('user:id,name,user_code')
                ->whereIn('user_id', $memberIds)
                ->where('academic_term_id', $activeTerm->id)
                ->where('status', 'pending');

        $pendingDevotionCount = $pendingDevotionsQuery?->count() ?? 0;
        $pendingDevotions = $pendingDevotionsQuery?->orderBy('submission_date')->limit(5)->get() ?? collect();

        $groupLabel = $caregroups->pluck('name')->filter()->implode(', ');
        if ($groupLabel === '') {
            $groupLabel = $user->church ?: 'Assigned Caregroup';
        }

        return view('livewire.cell-leader-dashboard', [
            'groupLabel' => $groupLabel,
            'activeTermLabel' => $activeTerm?->label ?? 'No active term',
            'weekLabel' => $now->copy()->startOfWeek()->format('M d').' – '.$now->copy()->endOfWeek()->format('M d'),
            'totalMembers' => $totalMembers,
            'metThisWeekCount' => $metThisWeekCount,
            'unverifiedCaregroupCount' => $unverifiedCaregroupCount,
            'pendingDevotionCount' => $pendingDevotionCount,
            'memberRows' => $memberRows,
            'pendingDevotions' => $pendingDevotions,
        ]);
    }
}
