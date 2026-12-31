<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Fellowship Verification')]
class PastorFellowship extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'pending';

    public string $scheduleFilter = 'all';

    public string $flashMessage = '';

    public function mount(): void
    {
        $this->authorizePastor();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedScheduleFilter(): void
    {
        $this->resetPage();
    }

    public function verify(int $attendanceId): void
    {
        $user = $this->authorizePastor();
        $this->flashMessage = '';

        $allowedScheduleIds = $this->scopedScheduleIds($user, AcademicTerm::activeId());

        DB::transaction(function () use ($user, $attendanceId, $allowedScheduleIds): void {
            $record = FellowshipAttendance::query()
                ->whereKey($attendanceId)
                ->whereIn('fellowship_schedule_id', $allowedScheduleIds)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->verified_at !== null) {
                return;
            }

            $record->update([
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'fellowship_attendance',
                'fellowship_attendance_verified',
                $user,
                $record,
                ['fellowship_schedule_id' => $record->fellowship_schedule_id],
            );
        });

        $this->flashMessage = 'Attendance verified.';
    }

    public function undoVerify(int $attendanceId): void
    {
        $user = $this->authorizePastor();
        $this->flashMessage = '';

        $allowedScheduleIds = $this->scopedScheduleIds($user, AcademicTerm::activeId());

        DB::transaction(function () use ($user, $attendanceId, $allowedScheduleIds): void {
            $record = FellowshipAttendance::query()
                ->whereKey($attendanceId)
                ->whereIn('fellowship_schedule_id', $allowedScheduleIds)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->verified_at === null) {
                return;
            }

            $record->update([
                'verified_by' => null,
                'verified_at' => null,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'fellowship_attendance',
                'fellowship_attendance_unverified',
                $user,
                $record,
                ['fellowship_schedule_id' => $record->fellowship_schedule_id],
            );
        });

        $this->flashMessage = 'Moved back to pending review.';
    }

    public function render(): View
    {
        $user = $this->authorizePastor();
        $activeTerm = AcademicTerm::query()->where('is_active', true)->first();

        $schedules = $this->scopedSchedulesQuery($user, $activeTerm?->id)
            ->orderByDesc('scheduled_date')
            ->get(['id', 'title', 'scheduled_date']);

        $scheduleIds = $schedules->pluck('id')->all();

        $pendingCount = $scheduleIds === []
            ? 0
            : FellowshipAttendance::query()
                ->whereIn('fellowship_schedule_id', $scheduleIds)
                ->whereNull('verified_at')
                ->count();

        $verifiedCount = $scheduleIds === []
            ? 0
            : FellowshipAttendance::query()
                ->whereIn('fellowship_schedule_id', $scheduleIds)
                ->whereNotNull('verified_at')
                ->count();

        $searchTerm = trim($this->search);

        $attendances = $scheduleIds === []
            ? FellowshipAttendance::query()->whereRaw('1 = 0')->paginate(15)
            : FellowshipAttendance::query()
                ->with([
                    'user:id,name,user_code',
                    'fellowshipSchedule:id,title,scheduled_date',
                ])
                ->whereIn('fellowship_schedule_id', $scheduleIds)
                ->when(
                    $this->scheduleFilter !== 'all' && in_array((int) $this->scheduleFilter, $scheduleIds, true),
                    fn (Builder $q): Builder => $q->where('fellowship_schedule_id', (int) $this->scheduleFilter),
                )
                ->when(
                    $this->statusFilter === 'pending',
                    fn (Builder $q): Builder => $q->whereNull('verified_at'),
                )
                ->when(
                    $this->statusFilter === 'verified',
                    fn (Builder $q): Builder => $q->whereNotNull('verified_at'),
                )
                ->when($searchTerm !== '', function (Builder $q) use ($searchTerm): void {
                    $like = '%'.$searchTerm.'%';
                    $q->whereHas('user', function (Builder $users) use ($like): void {
                        $users->where('name', 'like', $like)
                            ->orWhere('user_code', 'like', $like);
                    });
                })
                ->latest('created_at')
                ->paginate(15);

        return view('livewire.pastor-fellowship', [
            'churchLabel' => filled($user->church) ? (string) $user->church : 'Assigned Fellowships',
            'activeTermLabel' => $activeTerm?->label ?? 'No active term',
            'pendingCount' => $pendingCount,
            'verifiedCount' => $verifiedCount,
            'schedules' => $schedules,
            'attendances' => $attendances,
        ]);
    }

    private function authorizePastor(): User
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless(
            $user?->hasRole('pastor') && $user->hasEffectivePermission('requirements.verify.pastoral'),
            403,
        );

        return $user;
    }

    private function scopedSchedulesQuery(User $user, ?int $termId): Builder
    {
        return FellowshipSchedule::query()
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->where(function (Builder $q) use ($user): void {
                $q->whereHas('pastors', fn (Builder $pastors): Builder => $pastors->where('users.id', $user->id));
                if (filled($user->church)) {
                    $q->orWhere('church', $user->church);
                }
            });
    }

    /** @return array<int, int> */
    private function scopedScheduleIds(User $user, ?int $termId): array
    {
        if ($termId === null) {
            return [];
        }

        return $this->scopedSchedulesQuery($user, $termId)->pluck('id')->all();
    }
}
