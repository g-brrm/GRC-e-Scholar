<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Support\SystemSettings;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Employee Dashboard')]
class EmployeeDashboard extends Component
{
    public int $todayScanCount = 0;

    public int $todayUniqueScanned = 0;

    public int $todayCompletedScans = 0;

    public int $todayOpenScans = 0;

    public int $todayLateDetections = 0;

    public int $todayAbsentDetections = 0;

    public int $weekScanCount = 0;

    public int $monthScanCount = 0;

    public int $unresolvedPreviousSessions = 0;

    public string $shiftStatus = 'Not started';

    public bool $hasTerminalAccess = false;

    public bool $canViewAttendanceLogs = false;

    public ?string $lastScanAt = null;

    public ?string $lastScanSummary = null;

    public ?string $activeTermLabel = null;

    /** @var array<int, array{
     *     id: int,
     *     user_code: string,
     *     name: string,
     *     department: string,
     *     action: string,
     *     status: string,
     *     scanned_at: string,
     * }> */
    public array $recentScans = [];

    public function mount(): void
    {
        $this->authorizeEmployeeAccess();
        $this->loadSummary();
    }

    public function render()
    {
        return view('livewire.employee-dashboard');
    }

    public function refreshDashboard(): void
    {
        $this->authorizeEmployeeAccess();
        $this->loadSummary();
    }

    private function loadSummary(): void
    {
        $user = auth()->user();
        $userId = $user?->id;

        $this->hasTerminalAccess = $user?->can('attendance.terminal.use')
            || $user?->can('attendance_terminal.manage')
            || $user?->hasAnyRole(['superadmin', 'admin', 'department_head']);

        $this->canViewAttendanceLogs = $user?->can('attendance.logs.view.own')
            || $user?->can('attendance.logs.view.department')
            || $user?->can('attendance.logs.view.all')
            || $user?->can('attendance_logs.manage')
            || $user?->hasAnyRole(['superadmin', 'admin', 'department_head']);

        $this->activeTermLabel = AcademicTerm::active()?->label;

        if ($userId === null) {
            $this->resetDashboardStats();

            return;
        }

        $today = now()->toDateString();
        $timezone = $this->displayTimezone();

        $operatorLogsQuery = $this->operatorLogsQuery($userId);
        $todayQuery = (clone $operatorLogsQuery)->whereDate('log_date', $today);

        $this->todayScanCount = (clone $todayQuery)->count();
        $this->todayUniqueScanned = (clone $todayQuery)->distinct('user_id')->count('user_id');
        $this->todayCompletedScans = (clone $todayQuery)->whereNotNull('time_out')->count();
        $this->todayOpenScans = (clone $todayQuery)->whereNotNull('time_in')->whereNull('time_out')->count();
        $this->todayLateDetections = (clone $todayQuery)->where('status', AttendanceLog::STATUS_LATE)->count();
        $this->todayAbsentDetections = (clone $todayQuery)->where('status', AttendanceLog::STATUS_ABSENT)->count();

        $this->weekScanCount = (clone $operatorLogsQuery)
            ->whereDate('log_date', '>=', now()->subDays(6)->toDateString())
            ->count();

        $this->monthScanCount = (clone $operatorLogsQuery)
            ->whereDate('log_date', '>=', now()->subDays(29)->toDateString())
            ->count();

        $this->unresolvedPreviousSessions = (clone $operatorLogsQuery)
            ->whereDate('log_date', '<', $today)
            ->whereNotNull('time_in')
            ->whereNull('time_out')
            ->count();

        $latestOperatorLog = (clone $operatorLogsQuery)
            ->with(['user:id,name,user_code,department_id', 'user.department:id,name'])
            ->latest('updated_at')
            ->first();

        $this->lastScanAt = $latestOperatorLog?->updated_at?->copy()->setTimezone($timezone)->format('M d, Y h:i:s A');
        $this->lastScanSummary = $latestOperatorLog === null
            ? null
            : sprintf(
                '%s (%s) · %s',
                $latestOperatorLog->user?->name ?? 'Unknown user',
                $latestOperatorLog->user?->user_code ?? '-',
                $latestOperatorLog->time_out !== null ? 'TIME OUT' : 'TIME IN'
            );

        $this->shiftStatus = match (true) {
            $this->todayOpenScans > 0 => 'On duty',
            $this->todayScanCount > 0 => 'Completed',
            default => 'Not started',
        };

        $this->recentScans = (clone $operatorLogsQuery)
            ->with(['user:id,name,user_code,department_id', 'user.department:id,name'])
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->map(function (AttendanceLog $log) use ($timezone): array {
                return [
                    'id' => (int) $log->id,
                    'user_code' => (string) ($log->user?->user_code ?? '-'),
                    'name' => (string) ($log->user?->name ?? '-'),
                    'department' => (string) ($log->user?->department?->name ?? '-'),
                    'action' => $log->time_out !== null ? 'TIME OUT' : 'TIME IN',
                    'status' => (string) ($log->status ?: 'on_time'),
                    'scanned_at' => (string) ($log->updated_at?->copy()->setTimezone($timezone)->format('M d, h:i:s A') ?? '-'),
                ];
            })
            ->all();
    }

    public function displayTimezone(): string
    {
        return SystemSettings::string('app.display_timezone', 'Asia/Manila');
    }

    private function authorizeEmployeeAccess(): void
    {
        $user = auth()->user();

        abort_unless(
            $user?->hasRole('employee') && $user->can('portal.employee.access'),
            403
        );
    }

    private function operatorLogsQuery(int $operatorId): Builder
    {
        return AttendanceLog::query()
            ->where('recorded_by', $operatorId)
            ->whereHas('user.roles', fn (Builder $roleQuery): Builder => $roleQuery->whereIn('name', ['student', 'employee']));
    }

    private function resetDashboardStats(): void
    {
        $this->todayScanCount = 0;
        $this->todayUniqueScanned = 0;
        $this->todayCompletedScans = 0;
        $this->todayOpenScans = 0;
        $this->todayLateDetections = 0;
        $this->todayAbsentDetections = 0;
        $this->weekScanCount = 0;
        $this->monthScanCount = 0;
        $this->unresolvedPreviousSessions = 0;
        $this->shiftStatus = 'Not started';
        $this->lastScanAt = null;
        $this->lastScanSummary = null;
        $this->recentScans = [];
    }
}
