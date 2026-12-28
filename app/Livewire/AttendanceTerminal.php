<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AttendanceLog;
use App\Models\CommunityServiceSession;
use App\Services\AttendanceTerminalService;
use App\Support\SystemSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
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

        $this->ensureTerminalAccess();
    }

    public function processEntry(AttendanceTerminalService $attendanceTerminalService): void
    {
        $this->ensureTerminalAccess();

        $code = trim($this->userCode);

        if ($code === '') {
            $this->flashMessage('danger', 'Please enter a user code.');
            $this->dispatch('terminal-focus');

            return;
        }

        try {
            $result = $attendanceTerminalService->recordByEntry($code, (int) auth()->id(), $this->manualOnly);
            $attendanceLog = $result['attendance_log'] ?? null;
            $communityServiceSession = $result['community_service_session'] ?? null;

            $this->lookup = $communityServiceSession instanceof CommunityServiceSession
                ? $this->formatCommunityServiceLookup(
                    $communityServiceSession,
                    (string) ($result['action'] ?? ''),
                    (float) ($result['rendered_hours'] ?? 0),
                    (float) ($result['remaining_hours'] ?? 0),
                )
                : $this->formatLookup($attendanceLog, $result['action'] ?? null);
            $this->flashMessage('success', $result['message']);
            $this->userCode = '';
            $this->resetPage();
            $this->dispatch('terminal-focus');
        } catch (RuntimeException $exception) {
            $this->flashMessage('danger', $exception->getMessage());
            $this->dispatch('terminal-focus');
        } catch (ValidationException $exception) {
            $this->flashMessage('danger', $exception->validator->errors()->first() ?: 'The scan could not be recorded.');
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
        $layout = $this->manualOnly
            ? 'layouts.station'
            : (auth()->user()?->hasRole('department_head') ? 'layouts.app' : 'layouts.terminal');

        return view($this->manualOnly ? 'livewire.attendance-station' : 'livewire.attendance-terminal')
            ->layout($layout);
    }

    private function ensureTerminalAccess(): void
    {
        $permissions = [
            'attendance_terminal.manage',
            'attendance.terminal.use',
        ];

        if ($this->manualOnly) {
            $permissions[] = 'attendance.station.use';
        }

        $this->ensureAnyPermissionAccess($permissions);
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
            'mode' => 'Gratis Duty',
            'rendered_hours' => null,
            'remaining_hours' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCommunityServiceLookup(
        CommunityServiceSession $session,
        string $action,
        float $renderedHours,
        float $remainingHours,
    ): array {
        $user = $session->assignment?->student;

        return [
            'user_code' => (string) ($user?->user_code ?? '-'),
            'name' => (string) ($user?->name ?? '-'),
            'role' => $user?->getRoleNames()->join(', ') ?: '-',
            'department' => (string) ($user?->department?->name ?? '-'),
            'status' => (string) ($user?->status ?? '-'),
            'action' => $action,
            'time_in' => $this->formatLocalTime($session->time_in),
            'time_out' => $this->formatLocalTime($session->time_out),
            'log_date' => $session->time_in?->copy()->setTimezone($this->displayTimezone())->format('M d, Y') ?? '-',
            'mode' => 'Community Service',
            'rendered_hours' => $renderedHours,
            'remaining_hours' => $remainingHours,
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
