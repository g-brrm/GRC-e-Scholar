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

        if ($user?->hasRole('student') && $user->can('portal.student.access')) {
            return redirect()->route('student.dashboard');
        }

        if ($user?->hasRole('employee') && $user->can('portal.employee.access')) {
            return redirect()->route('employee.dashboard');
        }

        if ($user?->hasAnyRole(['scholarship_head', 'scholarship_assistant']) && $user->can('scholarship.dashboard.access')) {
            return redirect()->route('scholarship.dashboard');
        }

        if (
            $user?->can('admin.panel.access')
            || $user?->hasAnyRole(['superadmin', 'admin', 'department_head'])
        ) {
            return redirect()->route('dashboard.admin');
        }

        if ($user?->hasRole('cell_group_leader') && $user->can('caregroup.attendance.verify')) {
            return redirect()->route('admin.queues.caregroup-attendance');
        }

        if ($user?->hasRole('pastor') && $user->can('renewal.requests.review')) {
            return redirect()->route('admin.queues.renewal-approvals');
        }

        abort(403, 'No dashboard access assigned to this account.');
    }
}
