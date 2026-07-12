<?php

namespace App\Livewire;

use App\Models\AttendanceLog;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('My Attendance')]
class EmployeeAttendance extends Component
{
    use WithPagination;

    public int $perPage = 15;

    public function mount(): void
    {
        $this->authorizeEmployeeAccess();
    }

    public function render(): View
    {
        $this->authorizeEmployeeAccess();

        return view('livewire.employee-attendance', [
            'attendanceLogs' => AttendanceLog::query()
                ->where('user_id', auth()->id())
                ->latest('log_date')
                ->latest('time_in')
                ->paginate($this->perPage),
            'displayTimezone' => SystemSettings::string('app.display_timezone', 'Asia/Manila'),
            'tablePollingIntervalSeconds' => SystemSettings::integer('app.table_polling_interval_seconds', 10, 5),
        ]);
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
