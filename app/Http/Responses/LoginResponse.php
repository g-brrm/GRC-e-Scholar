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

        if ($user?->hasRole('student') && $user->can('portal.student.access')) {
            return redirect()->intended(route('student.dashboard', absolute: false));
        }

        if ($user?->hasRole('employee') && $user->can('portal.employee.access')) {
            return redirect()->intended(route('employee.dashboard', absolute: false));
        }

        if (
            $user?->can('admin.panel.access')
            || $user?->hasAnyRole(['superadmin', 'admin', 'department_head'])
        ) {
            return redirect()->intended(route('dashboard.admin', absolute: false));
        }

        return redirect()->intended(config('fortify.home'));
    }
}
