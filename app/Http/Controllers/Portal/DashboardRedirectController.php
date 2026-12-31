<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        $primaryRole = $user?->primaryRoleName();

        if ($user?->isAttendanceStation()) {
            return redirect()->route('scholarship.attendance.station');
        }

        if ($primaryRole === 'student' && $user->hasEffectivePermission('portal.student.access')) {
            return redirect()->route('student.dashboard');
        }

        if ($primaryRole === 'employee' && $user->hasEffectivePermission('portal.employee.access')) {
            return redirect()->route('employee.dashboard');
        }

        if ($primaryRole === 'admin' && $user->hasEffectivePermission('scholarship.dashboard.access')) {
            return redirect()->route('scholarship.dashboard');
        }

        if ($primaryRole === 'department_head') {
            return redirect()->route('department_head.dashboard');
        }

        if (
            $user?->hasEffectivePermission('admin.panel.access')
        ) {
            return redirect()->route('dashboard.admin');
        }

        if ($primaryRole === 'cell_group_leader') {
            return redirect()->route('cell_leader.dashboard');
        }

        if ($primaryRole === 'pastor') {
            return redirect()->route('pastor.dashboard');
        }

        abort(403, 'No dashboard access assigned to this account.');
    }
}
