<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeePortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();

        $todayLog = AttendanceLog::query()
            ->where('user_id', $user->id)
            ->whereDate('log_date', now()->toDateString())
            ->first();

        $latestLog = AttendanceLog::query()
            ->where('user_id', $user->id)
            ->latest('log_date')
            ->latest('time_in')
            ->first();

        $totalAttendanceDays = AttendanceLog::query()
            ->where('user_id', $user->id)
            ->count();

        return view('portal.employee.dashboard', [
            'todayLog' => $todayLog,
            'latestLog' => $latestLog,
            'totalAttendanceDays' => $totalAttendanceDays,
        ]);
    }

    public function attendance(Request $request): View
    {
        $attendanceLogs = AttendanceLog::query()
            ->where('user_id', $request->user()->id)
            ->latest('log_date')
            ->latest('time_in')
            ->paginate(15);

        return view('portal.employee.attendance', [
            'attendanceLogs' => $attendanceLogs,
        ]);
    }
}
