<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\FellowshipSchedule;
use App\Models\User;
use App\Services\SecurityAuditService;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Fellowship Schedules')]
class PastorSchedules extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $scheduledDate = '';

    public string $startTime = '18:00';

    public string $endTime = '20:00';

    public string $location = '';

    public string $flashMessage = '';

    public function mount(): void
    {
        $this->authorizePastor();
    }

    public function openCreate(): void
    {
        $this->authorizePastor();
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $scheduleId): void
    {
        $user = $this->authorizePastor();

        $schedule = $this->scopedSchedulesQuery($user, AcademicTerm::activeId())
            ->whereKey($scheduleId)
            ->firstOrFail();

        $this->editingId = $schedule->id;
        $this->title = $schedule->title;
        $this->scheduledDate = $schedule->scheduled_date?->format('Y-m-d') ?? '';
        $this->startTime = $schedule->start_time?->format('H:i') ?? '18:00';
        $this->endTime = $schedule->end_time?->format('H:i') ?? '20:00';
        $this->location = (string) ($schedule->location ?? '');
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $user = $this->authorizePastor();
        $this->flashMessage = '';

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'scheduledDate' => ['required', 'date'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'location' => ['required', 'string', 'max:255'],
        ]);

        $activeTermId = AcademicTerm::activeId();

        if ($activeTermId === null) {
            $this->addError('title', 'No active academic term is set right now. Please contact the admin.');

            return;
        }

        $isNew = $this->editingId === null;

        DB::transaction(function () use ($user, $validated, $activeTermId, $isNew): void {
            if ($isNew) {
                $schedule = FellowshipSchedule::query()->create([
                    'academic_term_id' => $activeTermId,
                    'title' => trim($validated['title']),
                    'scheduled_date' => $validated['scheduledDate'],
                    'start_time' => $validated['scheduledDate'].' '.$validated['startTime'].':00',
                    'end_time' => $validated['scheduledDate'].' '.$validated['endTime'].':00',
                    'location' => trim($validated['location']),
                    'church' => filled($user->church) ? (string) $user->church : null,
                ]);
                $schedule->pastors()->syncWithoutDetaching([$user->id]);
                $action = 'fellowship_schedule_created';
            } else {
                $schedule = $this->scopedSchedulesQuery($user, $activeTermId)
                    ->whereKey($this->editingId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $schedule->update([
                    'title' => trim($validated['title']),
                    'scheduled_date' => $validated['scheduledDate'],
                    'start_time' => $validated['scheduledDate'].' '.$validated['startTime'].':00',
                    'end_time' => $validated['scheduledDate'].' '.$validated['endTime'].':00',
                    'location' => trim($validated['location']),
                ]);
                $action = 'fellowship_schedule_updated';
            }

            app(SecurityAuditService::class)->recordRequired(
                'fellowship_schedules',
                $action,
                $user,
                $schedule,
                ['title' => $schedule->title, 'church' => $schedule->church],
            );
        });

        $this->closeForm();
        $this->resetPage();
        $this->flashMessage = $isNew ? 'Fellowship schedule created.' : 'Fellowship schedule updated.';
    }

    public function render(): View
    {
        $user = $this->authorizePastor();
        $activeTerm = AcademicTerm::query()->where('is_active', true)->first();
        $tz = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $today = Carbon::now($tz)->toDateString();

        $schedules = $activeTerm === null
            ? FellowshipSchedule::query()->whereRaw('1 = 0')->paginate(12)
            : $this->scopedSchedulesQuery($user, $activeTerm->id)
                ->withCount('attendances')
                ->orderByDesc('scheduled_date')
                ->orderByDesc('id')
                ->paginate(12);

        return view('livewire.pastor-schedules', [
            'churchLabel' => filled($user->church) ? (string) $user->church : 'Assigned Fellowships',
            'activeTermLabel' => $activeTerm?->label ?? 'No active term',
            'today' => $today,
            'schedules' => $schedules,
        ]);
    }

    private function authorizePastor(): User
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless(
            $user?->hasRole('pastor') && $user->hasEffectivePermission('fellowship.schedules.manage'),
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

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->scheduledDate = '';
        $this->startTime = '18:00';
        $this->endTime = '20:00';
        $this->location = '';
    }
}
