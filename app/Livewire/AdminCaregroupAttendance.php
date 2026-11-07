<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\User;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Title('Caregroup Attendance Records')]
class AdminCaregroupAttendance extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    public string $search = '';

    public int $perPage = 15;

    public ?int $selectedUserId = null;

    /** @var array<int, mixed> */
    public array $studentRecords = [];

    public bool $showRecordModal = false;

    public ?int $recordingUserId = null;

    public string $meetingDate = '';

    public bool $attended = true;

    public bool $showHistoryModal = false;

    public function mount(): void
    {
        $this->ensurePermissionAccess('caregroup.attendance.verify');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $termId = AcademicTerm::activeId()
            ?? throw new RuntimeException('No active academic term found.');

        $students = $this->studentQuery()
            ->with('department:id,name')
            ->when(
                $this->search !== '',
                fn (Builder $q): Builder => $q->where(function (Builder $inner): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%');
                }),
            )
            ->orderBy('name')
            ->paginate($this->perPage);

        $service = app(StudentComplianceService::class);

        $studentAttendanceData = collect();
        foreach ($students as $student) {
            $caregroup = $service->caregroupAttendanceCount($student, $termId);
            $studentAttendanceData->push([
                'student' => $student,
                'attended' => $caregroup['attended'],
                'total' => $caregroup['total'],
            ]);
        }

        $selectedStudent = null;
        if ($this->selectedUserId !== null) {
            $selectedStudent = $this->studentQuery()
                ->with('department:id,name')
                ->find($this->selectedUserId);
        }

        $currentTerm = AcademicTerm::find($termId);

        return view('livewire.admin-caregroup-attendance', [
            'studentAttendanceData' => $studentAttendanceData,
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'currentTerm' => $currentTerm,
        ]);
    }

    public function selectStudent(int $userId): void
    {
        $this->ensurePermissionAccess('caregroup.attendance.verify');

        $termId = AcademicTerm::activeId()
            ?? throw new RuntimeException('No active academic term found.');

        $this->studentQuery()->findOrFail($userId);
        $this->selectedUserId = $userId;

        $this->studentRecords = $this->attendanceQuery()
            ->where('user_id', $userId)
            ->where('academic_term_id', $termId)
            ->with('verifier:id,name')
            ->orderBy('meeting_date', 'desc')
            ->get()
            ->toArray();
    }

    public function clearSelection(): void
    {
        $this->selectedUserId = null;
        $this->studentRecords = [];
    }

    public function openRecordModal(int $userId): void
    {
        $this->ensurePermissionAccess('caregroup.attendance.verify');
        $this->studentQuery()->findOrFail($userId);

        $this->recordingUserId = $userId;
        $this->meetingDate = now()->toDateString();
        $this->attended = true;
        $this->showOnlyModal('showRecordModal');
    }

    public function saveRecord(): void
    {
        $this->ensurePermissionAccess('caregroup.attendance.verify');

        $validated = $this->validate([
            'meetingDate' => ['required', 'date'],
            'attended' => ['boolean'],
        ]);

        $termId = AcademicTerm::activeId()
            ?? throw new RuntimeException('No active academic term found.');

        if ($this->recordingUserId === null) {
            throw ValidationException::withMessages([
                'recordingUserId' => 'No student selected.',
            ]);
        }

        $this->studentQuery()->findOrFail($this->recordingUserId);

        CaregroupAttendance::query()->create([
            'user_id' => $this->recordingUserId,
            'academic_term_id' => $termId,
            'meeting_date' => $this->meetingDate,
            'attended' => $this->attended,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        $this->showRecordModal = false;
        $this->recordingUserId = null;
        $this->meetingDate = '';
        $this->attended = true;

        if ($this->selectedUserId !== null) {
            $this->selectStudent($this->selectedUserId);
        }

        $this->dispatch('toast', message: 'Attendance record saved successfully.', type: 'success');
    }

    public function verifyAttendance(int $attendanceId): void
    {
        $this->ensurePermissionAccess('caregroup.attendance.verify');

        $record = $this->attendanceQuery()->findOrFail($attendanceId);

        $record->update([
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        if ($this->selectedUserId !== null) {
            $this->selectStudent($this->selectedUserId);
        }

        $this->dispatch('toast', message: 'Attendance verified successfully.', type: 'success');
    }

    public function showHistory(int $userId): void
    {
        $this->ensurePermissionAccess('caregroup.attendance.verify');
        $this->selectedUserId = $userId;
        $this->selectStudent($userId);
        $this->showOnlyModal('showHistoryModal');
    }

    public function closeHistoryModal(): void
    {
        $this->showHistoryModal = false;
    }

    private function studentQuery(): Builder
    {
        $query = User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', fn (Builder $q): Builder => $q->where('name', 'student'));

        if (auth()->user()?->hasRole('cell_group_leader')) {
            $query->where('managed_by', auth()->id());
        }

        return $query;
    }

    private function attendanceQuery(): Builder
    {
        return CaregroupAttendance::query()
            ->whereIn('user_id', $this->studentQuery()->select('id'));
    }
}
