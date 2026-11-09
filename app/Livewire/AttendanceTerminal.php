<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AttendanceLog;
use App\Services\AttendanceTerminalService;
use App\Support\SystemSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;
use Throwable;

#[Title('Attendance Terminal')]
class AttendanceTerminal extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use WithPagination;

    public string $userCode = '';

    #[Locked]
    public bool $manualOnly = false;

    /** @var array<string, string>|null */
    public ?array $lookup = null;

    public ?string $message = null;

    public string $messageType = 'info';

    public string $perPage = '10';

    public function mount(): void
    {
        $this->manualOnly = request()->routeIs('scholarship.attendance.station');

        $this->ensureAnyPermissionAccess([
            'attendance_terminal.manage',
            'attendance.terminal.use',
        ]);
    }

    public function processEntry(AttendanceTerminalService $attendanceTerminalService): void
    {
        $this->ensureAnyPermissionAccess([
            'attendance_terminal.manage',
            'attendance.terminal.use',
        ]);

        $code = trim($this->userCode);

        if ($code === '') {
            $this->flashMessage('danger', 'Please enter a user code.');
            $this->dispatch('terminal-focus');

            return;
        }

        try {
            $result = $attendanceTerminalService->recordByEntry($code, (int) auth()->id(), $this->manualOnly);
            $attendanceLog = $result['attendance_log'];

            $this->lookup = $this->formatLookup($attendanceLog, $result['action'] ?? null);
            $this->flashMessage('success', $result['message']);
            $this->userCode = '';
            $this->resetPage();
            $this->dispatch('terminal-focus');
        } catch (RuntimeException $exception) {
            $this->flashMessage('danger', $exception->getMessage());
            $this->dispatch('terminal-focus');
        } catch (Throwable) {
            $this->flashMessage('danger', 'Unable to record attendance right now. Please try again.');
            $this->dispatch('terminal-focus');
        }
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['perPage'];
    }

    public function getRecentActionsProperty(): LengthAwarePaginator
    {
        $this->ensureAnyPermissionAccess([
            'attendance_terminal.manage',
            'attendance.terminal.use',
        ]);

        $perPage = $this->perPage === 'all' ? null : max((int) $this->perPage, 1);

        return app(AttendanceTerminalService::class)->recentActionsPaginated((int) auth()->id(), $perPage);
    }

    public function render()
    {
        return view($this->manualOnly ? 'livewire.attendance-station' : 'livewire.attendance-terminal')
            ->layout('layouts.terminal');
    }

    private function formatLookup(AttendanceLog $attendanceLog, ?string $action = null): array
    {
        $user = $attendanceLog->user;

        return [
            'user_code' => (string) ($user?->user_code ?? '-'),
            'name' => (string) ($user?->name ?? '-'),
            'role' => $user?->getRoleNames()->join(', ') ?: '-',
            'department' => (string) ($user?->department?->name ?? '-'),
            'status' => (string) ($user?->status ?? '-'),
            'action' => $action ?: ($attendanceLog->time_out !== null ? 'TIME OUT' : 'TIME IN'),
            'time_in' => $this->formatLocalTime($attendanceLog->time_in),
            'time_out' => $this->formatLocalTime($attendanceLog->time_out),
            'log_date' => $attendanceLog->log_date?->format('M d, Y') ?? '-',
        ];
    }

    private function flashMessage(string $type, string $message): void
    {
        $this->messageType = $type;
        $this->message = $message;
    }

    private function formatLocalTime($dateTime): string
    {
        if ($dateTime === null) {
            return '--:--:--';
        }

        $timezone = SystemSettings::string('app.display_timezone', 'Asia/Manila');

        return $dateTime->copy()->setTimezone($timezone)->format('h:i:s A');
    }
}
