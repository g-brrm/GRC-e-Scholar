<?php

namespace App\Livewire;

use App\Models\AttendanceLog;
use App\Support\SystemSettings;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Employee Dashboard')]
class EmployeeDashboard extends Component
{
    public ?AttendanceLog $todayLog = null;

    public ?AttendanceLog $latestLog = null;

    public int $totalAttendanceDays = 0;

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
        $userId = auth()->id();

        if ($userId === null) {
            $this->todayLog = null;
            $this->latestLog = null;
            $this->totalAttendanceDays = 0;

            return;
        }

        $this->todayLog = AttendanceLog::query()
            ->where('user_id', $userId)
            ->whereDate('log_date', now()->toDateString())
            ->first();

        $this->latestLog = AttendanceLog::query()
            ->where('user_id', $userId)
            ->latest('log_date')
            ->latest('time_in')
            ->first();

        $this->totalAttendanceDays = AttendanceLog::query()
            ->where('user_id', $userId)
            ->count();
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
}
