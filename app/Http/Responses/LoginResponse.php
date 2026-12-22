<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        /** @var Request $request */
        $user = $request->user();
        $primaryRole = $user?->primaryRoleName();

        // ── Onboarding gate ──
        // If the user still needs to complete onboarding, redirect them to the
        // onboarding flow regardless of role. The EnsureOnboardingComplete
        // middleware also catches this, but checking here provides a fast path
        // without hitting the middleware chain.
        // NOTE: Use redirect()->to() NOT redirect()->intended() here.
        // intended() picks up the URL the user tried to access before login
        // (e.g. /dashboard/admin stored by the auth middleware). That page
        // is behind the 'verified' middleware, so a non-verified user would
        // immediately be bounced to /email/verify, bypassing onboarding entirely.
        if ($user !== null && $user->needsOnboarding()) {
            return redirect()->to(route('onboarding', absolute: false));
        }

        // NOTE: Use redirect()->to() NOT redirect()->intended() for students
        // and employees. intended() picks up any URL the user tried to access
        // before login (e.g. /administrators stored by the auth middleware).
        // That page is behind admin permissions, so a student/employee would
        // immediately hit a 403 Forbidden page instead of landing on their
        // portal dashboard.
        if ($user?->isAttendanceStation()) {
            return redirect()->to(route('scholarship.attendance.station', absolute: false));
        }

        if ($primaryRole === 'student' && $user->hasEffectivePermission('portal.student.access')) {
            return redirect()->to(route('student.dashboard', absolute: false));
        }

        if ($primaryRole === 'employee' && $user->hasEffectivePermission('portal.employee.access')) {
            return redirect()->to(route('employee.dashboard', absolute: false));
        }

        if ($primaryRole === 'admin' && $user->hasEffectivePermission('scholarship.dashboard.access')) {
            return redirect()->to(route('scholarship.dashboard', absolute: false));
        }

        if (
            $user?->hasEffectivePermission('admin.panel.access')
        ) {
            return redirect()->intended(route('dashboard.admin', absolute: false));
        }

        if ($primaryRole === 'cell_group_leader' && $user->hasEffectivePermission('caregroup.attendance.verify')) {
            return redirect()->to(route('admin.queues.caregroup-attendance', absolute: false));
        }

        if ($primaryRole === 'pastor' && $user->hasEffectivePermission('renewal.requests.review')) {
            return redirect()->to(route('admin.queues.renewal-approvals', absolute: false));
        }

        return redirect()->intended(config('fortify.home'));
    }
}
