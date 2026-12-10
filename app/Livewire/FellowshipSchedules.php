<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\AcademicTerm;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Title('Fellowship Schedules')]
class FellowshipSchedules extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    public bool $showModal = false;

    public bool $embedded = false;

    public bool $showSupportingModuleModal = false;

    public string $activeSupportingModule = '';

    public bool $isEditing = false;

    public ?int $editingScheduleId = null;

    public string $title = '';

    public string $scheduledDate = '';

    public string $startTime = '';

    public string $endTime = '';

    public string $location = '';

    public bool $showDeleteModal = false;

    public ?int $pendingDeleteId = null;

    public int $perPage = 15;

    public string $search = '';

    public string $academicTermFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $attendanceFilter = 'all';

    public bool $showAttendanceModal = false;

    public ?int $attendanceScheduleId = null;

    /** @var array<int, array<string, mixed>> */
    public array $attendanceRecords = [];

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;

        if ($embedded) {
            $this->ensureAnyPermissionAccess($this->modulePermissions());

            return;
        }

        $this->ensurePermissionAccess('fellowship.schedules.manage');
    }

    public function openSupportingModule(string $module): void
    {
        $this->ensureSuperAdminAccess();
        abort_unless(in_array($module, ['groups', 'fellowship-attendance', 'caregroup-attendance'], true), 404);

        $this->activeSupportingModule = $module;
        $this->showSupportingModuleModal = true;
    }

    public function closeSupportingModule(): void
    {
        $this->showSupportingModuleModal = false;
        $this->activeSupportingModule = '';
    }

    public function render(): View
    {
        $query = FellowshipSchedule::query()
            ->with('academicTerm')
            ->withCount(['caregroups', 'pastors', 'attendances'])
            ->withCount(['attendances as attended_count' => function (Builder $query): void {
                $query->where('attended', true);
            }])
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $search = trim($this->search);
                $query->where(fn (Builder $match): Builder => $match
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('location', 'like', '%'.$search.'%'));
            })
            ->when($this->academicTermFilter !== '', function (Builder $query): void {
                if (is_numeric($this->academicTermFilter)) {
                    $query->where('academic_term_id', (int) $this->academicTermFilter);
                }
            })
            ->when($this->filterDate($this->dateFrom) !== null, fn (Builder $query): Builder => $query->whereDate('scheduled_date', '>=', $this->filterDate($this->dateFrom)))
            ->when($this->filterDate($this->dateTo) !== null, fn (Builder $query): Builder => $query->whereDate('scheduled_date', '<=', $this->filterDate($this->dateTo)))
            ->when($this->attendanceFilter === 'recorded', fn (Builder $query): Builder => $query->whereHas('attendances'))
            ->when($this->attendanceFilter === 'no-records', fn (Builder $query): Builder => $query->whereDoesntHave('attendances'));

        return view('livewire.fellowship-schedules', [
            'schedules' => $query
                ->orderByDesc('scheduled_date')
                ->orderBy('start_time')
                ->paginate($this->perPage),
            'academicTerms' => AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByDesc('id')
                ->get(),
            'canManageSchedules' => auth()->user()?->can('fellowship.schedules.manage') ?? false,
        ]);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAcademicTermFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->validateOnly('dateFrom', ['dateFrom' => ['nullable', 'date_format:Y-m-d']]);
        $this->validateDateRange();
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->validateOnly('dateTo', ['dateTo' => ['nullable', 'date_format:Y-m-d']]);
        $this->validateDateRange();
        $this->resetPage();
    }

    public function updatedAttendanceFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->academicTermFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->attendanceFilter = 'all';
        $this->resetValidation();
        $this->resetPage();
    }

    public function openScheduleDetails(int $scheduleId): void
    {
        $this->ensurePageAccess();
        FellowshipSchedule::query()->findOrFail($scheduleId);

        $this->dispatch('fellowship-schedule-details-requested', scheduleId: $scheduleId);
    }

    public function openCreateModal(): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');
        $this->resetForm();
        $this->showOnlyModal('showModal');
        $this->isEditing = false;
    }

    public function openEditModal(int $scheduleId): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');

        $schedule = FellowshipSchedule::query()->findOrFail($scheduleId);

        $this->editingScheduleId = $schedule->id;
        $this->isEditing = true;
        $this->showOnlyModal('showModal');
        $this->title = $schedule->title;
        $this->scheduledDate = $schedule->scheduled_date?->format('Y-m-d') ?? '';
        $this->startTime = $schedule->start_time?->format('H:i') ?? '';
        $this->endTime = $schedule->end_time?->format('H:i') ?? '';
        $this->location = $schedule->location ?? '';
    }

    public function closeModal(): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');
        $this->showModal = false;
        $this->resetValidation();
        $this->resetForm();
    }

    public function save(): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'scheduledDate' => ['required', 'date'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'location' => ['required', 'string', 'max:255'],
        ]);

        $activeTermId = AcademicTerm::activeId()
            ?? throw new RuntimeException('No active academic term found.');

        $schedule = $this->editingScheduleId !== null
            ? FellowshipSchedule::query()->findOrFail($this->editingScheduleId)
            : new FellowshipSchedule;

        $schedule->fill([
            'title' => trim($validated['title']),
            'scheduled_date' => $validated['scheduledDate'],
            'start_time' => $validated['scheduledDate'].' '.$validated['startTime'].':00',
            'end_time' => $validated['scheduledDate'].' '.$validated['endTime'].':00',
            'location' => trim($validated['location']),
        ]);

        if ($this->editingScheduleId === null) {
            $schedule->academic_term_id = $activeTermId;
        }

        $schedule->save();

        $this->closeModal();
        $this->resetPage();
    }

    public function confirmDelete(int $scheduleId): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');
        $this->resetValidation();
        $this->pendingDeleteId = $scheduleId;
        $this->showOnlyModal('showDeleteModal');
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->pendingDeleteId = null;
        $this->resetValidation();
    }

    public function proceedDelete(): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');

        if ($this->pendingDeleteId !== null) {
            $schedule = FellowshipSchedule::query()->findOrFail($this->pendingDeleteId);

            if ($schedule->caregroups()->exists()) {
                $this->addError('delete', 'Remove this fellowship’s caregroups before deleting the schedule.');

                return;
            }

            $schedule->attendances()->delete();
            $schedule->delete();
        }

        $this->cancelDelete();
        $this->resetPage();
    }

    public function openAttendanceModal(int $scheduleId): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');

        $schedule = FellowshipSchedule::query()->findOrFail($scheduleId);

        $this->attendanceScheduleId = $schedule->id;

        $attendances = FellowshipAttendance::query()
            ->where('fellowship_schedule_id', $scheduleId)
            ->get()
            ->keyBy('user_id');

        $students = User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', function ($query): void {
                $query->where('name', 'student');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $this->attendanceRecords = $students->map(function (User $student) use ($attendances): array {
            $attendance = $attendances->get($student->id);

            return [
                'id' => $attendance?->id,
                'user_id' => $student->id,
                'student_name' => $student->name,
                'attended' => (bool) ($attendance?->attended ?? false),
                'verified_by' => $attendance?->verified_by,
                'verified_at' => $attendance?->verified_at?->format('M d, Y h:i A'),
            ];
        })->all();

        $this->showOnlyModal('showAttendanceModal');
    }

    public function closeAttendanceModal(): void
    {
        $this->showAttendanceModal = false;
        $this->attendanceScheduleId = null;
        $this->attendanceRecords = [];
    }

    public function toggleAttendance(int $userId, int $scheduleId): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');

        FellowshipSchedule::query()->findOrFail($scheduleId);

        $isStudent = User::query()
            ->visibleTo(auth()->user())
            ->whereKey($userId)
            ->whereHas('roles', fn ($query) => $query->where('name', 'student'))
            ->exists();

        if (! $isStudent) {
            throw ValidationException::withMessages([
                'userId' => 'Attendance can only be recorded for student accounts.',
            ]);
        }

        $attendance = FellowshipAttendance::query()->firstOrNew([
            'user_id' => $userId,
            'fellowship_schedule_id' => $scheduleId,
        ]);

        $attendance->attended = ! $attendance->attended;
        $attendance->save();

        foreach ($this->attendanceRecords as $index => $record) {
            if ($record['user_id'] === $userId) {
                $this->attendanceRecords[$index]['id'] = $attendance->id;
                $this->attendanceRecords[$index]['attended'] = $attendance->attended;
                break;
            }
        }
    }

    public function markVerified(int $attendanceId): void
    {
        $this->ensurePermissionAccess('fellowship.schedules.manage');

        $attendance = FellowshipAttendance::query()->findOrFail($attendanceId);

        if ($attendance->verified_by !== null) {
            return;
        }

        $attendance->update([
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        foreach ($this->attendanceRecords as $index => $record) {
            if ($record['id'] === $attendanceId) {
                $this->attendanceRecords[$index]['verified_by'] = auth()->id();
                $this->attendanceRecords[$index]['verified_at'] = now()->format('M d, Y h:i A');
                break;
            }
        }
    }

    private function resetForm(): void
    {
        $this->editingScheduleId = null;
        $this->isEditing = false;
        $this->title = '';
        $this->scheduledDate = '';
        $this->startTime = '';
        $this->endTime = '';
        $this->location = '';
    }

    /** @return array<int, string> */
    private function modulePermissions(): array
    {
        return [
            'fellowship.structure.manage',
            'fellowship.schedules.manage',
            'fellowship.attendance.manage',
            'requirements.verify.group',
            'requirements.verify.pastoral',
            'caregroup.attendance.verify',
            'scholarship.attendance.sessions.manage',
            'scholarship.scanners.manage',
        ];
    }

    private function ensurePageAccess(): void
    {
        if ($this->embedded) {
            $this->ensureAnyPermissionAccess($this->modulePermissions());

            return;
        }

        $this->ensurePermissionAccess('fellowship.schedules.manage');
    }

    private function filterDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if ($date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    private function validateDateRange(): void
    {
        $this->resetErrorBag('dateTo');
        $dateFrom = $this->filterDate($this->dateFrom);
        $dateTo = $this->filterDate($this->dateTo);

        if ($dateFrom !== null && $dateTo !== null && $dateTo < $dateFrom) {
            $this->addError('dateTo', 'End date must be the same as or later than the start date.');
        }
    }
}
