<?php

namespace App\Http\Middleware;

use App\Services\SecurityAuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingComplete
{
    /**
     * If the authenticated user hasn't finished onboarding, redirect them
     * to the onboarding wizard. Exempt onboarding, logout, and Livewire
     * transport/asset requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && (! $user->isActive() || ($user->locked_until?->isFuture() ?? false))) {
            app(SecurityAuditService::class)->record(
                'auth',
                'session_denied_'.($user->isActive() ? 'locked' : 'inactive'),
                null,
                $user,
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is not available.',
            ]);
        }

        if ($user !== null && $user->needsOnboarding()) {
            $path = $request->path();

            if (! str_starts_with($path, 'onboarding') && ! str_starts_with($path, 'logout') && ! str_starts_with($path, 'livewire-')) {
                return redirect()->route('onboarding');
            }
        }

        return $next($request);
    }
}
