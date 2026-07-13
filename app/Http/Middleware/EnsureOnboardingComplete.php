<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingComplete
{
    /**
     * If the authenticated user hasn't finished onboarding, redirect them
     * to the onboarding wizard. Exempt /onboarding and /logout routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->needsOnboarding()) {
            $path = $request->path();

            if (! str_starts_with($path, 'onboarding') && ! str_starts_with($path, 'logout')) {
                return redirect()->route('onboarding');
            }
        }

        return $next($request);
    }
}
