<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\ScholarshipAttendanceSession;
use App\Services\ScholarshipAttendanceService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Scholarship Attendance Terminal')]
class ScholarshipAttendanceTerminal extends Component
{
    use EnsuresSuperAdminAccess;

    public int|string|null $sessionId = null;

    public string $qrPayload = '';

    public ?string $message = null;

    public string $messageType = 'info';

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);
        if ($this->canUseDirectCaregroupScan()) {
            $this->sessionId = 'caregroup-direct';
        }
    }

    public function scan(ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);
        $this->validate([
            'sessionId' => ['required'],
            'qrPayload' => ['required', 'string', 'max:2000'],
        ]);

        try {
            if ((string) $this->sessionId === 'caregroup-direct') {
                $attendanceService->recordCaregroupDirect($this->qrPayload, auth()->user());
                $this->message = 'Caregroup attendance recorded and verified.';
            } else {
                $session = ScholarshipAttendanceSession::query()->findOrFail((int) $this->sessionId);
                $attendanceService->record($this->qrPayload, $session, auth()->user());
                $this->message = 'Attendance recorded.';
            }

            $this->messageType = 'success';
            $this->qrPayload = '';
        } catch (ValidationException $exception) {
            $this->message = $exception->validator->errors()->first() ?: 'The scan could not be recorded.';
            $this->messageType = 'danger';
        }
    }

    public function render()
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);

        return view('livewire.scholarship-attendance-terminal', [
            'canUseDirectCaregroup' => $this->canUseDirectCaregroupScan(),
            'sessions' => ScholarshipAttendanceSession::query()
                ->whereHas('scanners', fn ($query) => $query->where('user_id', auth()->id()))
                ->where('status', 'open')
                ->orderBy('opens_at')
                ->get(),
        ])->layout('layouts.terminal');
    }

    private function canUseDirectCaregroupScan(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isSuperAdmin() || $user->hasRole('cell_group_leader') || $user->hasEffectivePermission('caregroup.attendance.verify'));
    }
}
