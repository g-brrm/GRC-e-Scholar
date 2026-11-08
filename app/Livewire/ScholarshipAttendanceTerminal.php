<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\ScholarshipAttendanceSession;
use App\Services\ScholarshipAttendanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Scholarship Attendance Terminal')]
class ScholarshipAttendanceTerminal extends Component
{
    use EnsuresSuperAdminAccess;

    public ?int $sessionId = null;

    public string $qrPayload = '';

    public ?string $message = null;

    public string $messageType = 'info';

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);
    }

    public function scan(ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);
        $this->validate([
            'sessionId' => ['required', 'integer'],
            'qrPayload' => ['required', 'string', 'max:2000'],
        ]);

        $session = ScholarshipAttendanceSession::query()->findOrFail($this->sessionId);

        try {
            $attendanceService->record($this->qrPayload, $session, auth()->user());
            $this->message = 'Attendance recorded.';
            $this->messageType = 'success';
            $this->qrPayload = '';
        } catch (ValidationException $exception) {
            $this->message = $exception->validator->errors()->first() ?: 'The scan could not be recorded.';
            $this->messageType = 'danger';
        }
    }

    public function render(): View
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);

        return view('livewire.scholarship-attendance-terminal', [
            'sessions' => ScholarshipAttendanceSession::query()
                ->whereHas('scanners', fn ($query) => $query->where('user_id', auth()->id()))
                ->where('status', 'open')
                ->orderBy('opens_at')
                ->get(),
        ]);
    }
}
