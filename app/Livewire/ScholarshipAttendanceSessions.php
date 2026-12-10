<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\AcademicTerm;
use App\Models\FellowshipSchedule;
use App\Models\ScholarshipAttendanceSession;
use App\Models\User;
use App\Services\ScholarshipAttendanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Scholarship Attendance Sessions')]
class ScholarshipAttendanceSessions extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    /** Rendered inside the Fellowship & Caregroup module: hide the standalone breadcrumb. */
    public bool $embedded = false;

    public bool $showSessionModal = false;

    public bool $showScannerModal = false;

    public string $context = 'caregroup';

    public string $academicTermId = '';

    public string $fellowshipScheduleId = '';

    public string $title = '';

    public string $meetingDate = '';

    public string $opensAt = '';

    public string $closesAt = '';

    public ?int $selectedSessionId = null;

    public string $scannerId = '';

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->ensurePermissionAccess('scholarship.attendance.sessions.manage');
        $this->resetSessionForm();
        $this->resetScannerForm();
    }

    public function render(): View
    {
        $this->ensurePermissionAccess('scholarship.attendance.sessions.manage');

        return view('livewire.scholarship-attendance-sessions', [
            'sessions' => ScholarshipAttendanceSession::query()
                ->with(['academicTerm', 'fellowshipSchedule', 'scanners.user:id,name,user_code'])
                ->withCount('attendances')
                ->latest('opens_at')
                ->paginate(12),
            'academicTerms' => AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByDesc('id')
                ->get(),
            'fellowshipSchedules' => FellowshipSchedule::query()
                ->with('academicTerm')
                ->orderByDesc('scheduled_date')
                ->limit(100)
                ->get(),
            'scanners' => $this->scannerOptions(),
        ]);
    }

    public function updatedContext(): void
    {
        if ($this->context === 'caregroup') {
            $this->fellowshipScheduleId = '';
        }
    }

    public function openSessionModal(): void
    {
        $this->ensurePermissionAccess('scholarship.attendance.sessions.manage');
        $this->resetSessionForm();
        $this->showOnlyModal('showSessionModal');
    }

    public function closeSessionModal(): void
    {
        $this->showSessionModal = false;
        $this->resetValidation();
        $this->resetSessionForm();
    }

    public function save(ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensurePermissionAccess('scholarship.attendance.sessions.manage');

        $validated = $this->validate([
            'context' => ['required', Rule::in(['caregroup', 'fellowship'])],
            'academicTermId' => ['required', Rule::exists('academic_terms', 'id')],
            'fellowshipScheduleId' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->context === 'fellowship'),
                Rule::exists('fellowship_schedules', 'id'),
            ],
            'title' => ['required', 'string', 'max:255'],
            'meetingDate' => ['required', 'date'],
            'opensAt' => ['required', 'date'],
            'closesAt' => ['required', 'date', 'after:opensAt'],
        ]);

        try {
            $attendanceService->createSession([
                'academic_term_id' => (int) $validated['academicTermId'],
                'context' => (string) $validated['context'],
                'fellowship_schedule_id' => filled($validated['fellowshipScheduleId'] ?? null)
                    ? (int) $validated['fellowshipScheduleId']
                    : null,
                'title' => trim((string) $validated['title']),
                'meeting_date' => $validated['meetingDate'],
                'opens_at' => $validated['opensAt'],
                'closes_at' => $validated['closesAt'],
            ], auth()->user());
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->closeSessionModal();
        $this->resetPage();
        $this->dispatch('toast', message: 'Scholarship attendance session created.', type: 'success');
    }

    public function openScannerModal(int $sessionId): void
    {
        $this->ensurePermissionAccess('scholarship.attendance.sessions.manage');
        ScholarshipAttendanceSession::query()->findOrFail($sessionId);
        $this->selectedSessionId = $sessionId;
        $this->resetValidation();
        $this->scannerId = '';
        $this->showOnlyModal('showScannerModal');
    }

    public function closeScannerModal(): void
    {
        $this->showScannerModal = false;
        $this->resetValidation();
        $this->resetScannerForm();
    }

    public function assignScanner(ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensurePermissionAccess('scholarship.attendance.sessions.manage');

        $validated = $this->validate([
            'selectedSessionId' => ['required', Rule::exists('scholarship_attendance_sessions', 'id')],
            'scannerId' => ['required', Rule::exists('users', 'id')],
        ]);

        try {
            $attendanceService->assignScanner(
                ScholarshipAttendanceSession::query()->findOrFail((int) $validated['selectedSessionId']),
                User::query()->findOrFail((int) $validated['scannerId']),
                auth()->user(),
            );
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->closeScannerModal();
        $this->dispatch('toast', message: 'Scanner assigned to the session.', type: 'success');
    }

    public function closeAttendanceSession(int $sessionId, ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensurePermissionAccess('scholarship.attendance.sessions.manage');
        $attendanceService->closeSession(
            ScholarshipAttendanceSession::query()->findOrFail($sessionId),
            auth()->user(),
        );

        $this->dispatch('toast', message: 'Attendance session closed.', type: 'success');
    }

    /**
     * @return Collection<int, User>
     */
    private function scannerOptions(): Collection
    {
        return User::query()
            ->select(['id', 'name', 'user_code'])
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->whereIn('name', [
                'cell_group_leader',
                'pastor',
                'employee',
            ]))
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => in_array($user->primaryRoleName(), [
                'cell_group_leader',
                'pastor',
                'employee',
            ], true))
            ->values();
    }

    private function resetSessionForm(): void
    {
        $this->context = 'caregroup';
        $this->academicTermId = (string) (AcademicTerm::activeId() ?? '');
        $this->fellowshipScheduleId = '';
        $this->title = '';
        $this->meetingDate = '';
        $this->opensAt = '';
        $this->closesAt = '';
    }

    private function resetScannerForm(): void
    {
        $this->selectedSessionId = null;
        $this->scannerId = '';
    }
}
