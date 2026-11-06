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
        if ($user?->hasRole('student') && $user->can('portal.student.access')) {
            return redirect()->to(route('student.dashboard', absolute: false));
        }

        if ($user?->hasRole('employee') && $user->can('portal.employee.access')) {
            return redirect()->to(route('employee.dashboard', absolute: false));
        }

        if ($user?->hasAnyRole(['scholarship_head', 'scholarship_assistant']) && $user->can('scholarship.dashboard.access')) {
            return redirect()->to(route('scholarship.dashboard', absolute: false));
        }

        if (
            $user?->can('admin.panel.access')
            || $user?->hasAnyRole(['superadmin', 'admin', 'department_head'])
        ) {
            return redirect()->intended(route('dashboard.admin', absolute: false));
        }

        if ($user?->hasRole('cell_group_leader') && $user->can('caregroup.attendance.verify')) {
            return redirect()->to(route('admin.queues.caregroup-attendance', absolute: false));
        }

        if ($user?->hasRole('pastor') && $user->can('renewal.requests.review')) {
            return redirect()->to(route('admin.queues.renewal-approvals', absolute: false));
        }

        return redirect()->intended(config('fortify.home'));
    }
}
