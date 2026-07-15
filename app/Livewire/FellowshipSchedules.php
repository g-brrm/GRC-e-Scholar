<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Fellowship Schedules')]
class FellowshipSchedules extends Component
{
    use EnsuresSuperAdminAccess;
    use WithPagination;

    public bool $showModal = false;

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

    public bool $showAttendanceModal = false;

    public ?int $attendanceScheduleId = null;

    /** @var array<int, array<string, mixed>> */
    public array $attendanceRecords = [];

    public function mount(): void
    {
        $this->ensureSuperAdminAccess();
    }

    public function render(): View
    {
        return view('livewire.fellowship-schedules', [
            'schedules' => FellowshipSchedule::query()
                ->withCount('attendances')
                ->withCount(['attendances as attended_count' => function ($query): void {
                    $query->where('attended', true);
                }])
                ->orderByDesc('scheduled_date')
                ->orderBy('start_time')
                ->simplePaginate($this->perPage),
        ]);
    }

    public function openCreateModal(): void
    {
        $this->ensureSuperAdminAccess();
        $this->resetForm();
        $this->showModal = true;
        $this->isEditing = false;
    }

    public function openEditModal(int $scheduleId): void
    {
        $this->ensureSuperAdminAccess();

        $schedule = FellowshipSchedule::query()->findOrFail($scheduleId);

        $this->editingScheduleId = $schedule->id;
        $this->isEditing = true;
        $this->showModal = true;
        $this->title = $schedule->title;
        $this->scheduledDate = $schedule->scheduled_date?->format('Y-m-d') ?? '';
        $this->startTime = $schedule->start_time?->format('H:i') ?? '';
        $this->endTime = $schedule->end_time?->format('H:i') ?? '';
        $this->location = $schedule->location ?? '';
    }

    public function closeModal(): void
    {
        $this->ensureSuperAdminAccess();
        $this->showModal = false;
        $this->resetValidation();
        $this->resetForm();
    }

    public function save(): void
    {
        $this->ensureSuperAdminAccess();

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'scheduledDate' => ['required', 'date'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'location' => ['required', 'string', 'max:255'],
        ]);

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

        $schedule->save();

        $this->closeModal();
        $this->resetPage();
    }

    public function confirmDelete(int $scheduleId): void
    {
        $this->ensureSuperAdminAccess();
        $this->pendingDeleteId = $scheduleId;
        $this->showDeleteModal = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->pendingDeleteId = null;
    }

    public function proceedDelete(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingDeleteId !== null) {
            $schedule = FellowshipSchedule::query()->findOrFail($this->pendingDeleteId);
            $schedule->attendances()->delete();
            $schedule->delete();
        }

        $this->cancelDelete();
        $this->resetPage();
    }

    public function openAttendanceModal(int $scheduleId): void
    {
        $this->ensureSuperAdminAccess();

        $schedule = FellowshipSchedule::query()->findOrFail($scheduleId);

        $this->attendanceScheduleId = $schedule->id;

        $attendances = FellowshipAttendance::query()
            ->where('fellowship_schedule_id', $scheduleId)
            ->get()
            ->keyBy('user_id');

        $students = User::query()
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

        $this->showAttendanceModal = true;
    }

    public function closeAttendanceModal(): void
    {
        $this->showAttendanceModal = false;
        $this->attendanceScheduleId = null;
        $this->attendanceRecords = [];
    }

    public function toggleAttendance(int $userId, int $scheduleId): void
    {
        $this->ensureSuperAdminAccess();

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
        $this->ensureSuperAdminAccess();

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
}
