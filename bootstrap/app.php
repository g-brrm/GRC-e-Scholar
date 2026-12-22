<?php

// Bacon QR Code requires iconv; mbstring is the available UTF-8 conversion fallback here.
if (! function_exists('iconv') && function_exists('mb_convert_encoding')) {
    function iconv(string $fromEncoding, string $toEncoding, string $string): string|false
    {
        try {
            return mb_convert_encoding($string, $toEncoding, $fromEncoding);
        } catch (ValueError) {
            return false;
        }
    }
}

use App\Http\Middleware\DenySuperAdminScholarshipOperations;
use App\Http\Middleware\DisableBrowserCache;
use App\Http\Middleware\EnsureOnboardingComplete;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withEvents(discover: [__DIR__.'/../app/Listeners'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'onboarding' => EnsureOnboardingComplete::class,
            'deny.superadmin.scholarship' => DenySuperAdminScholarshipOperations::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        // Apply onboarding gate to ALL environments — redirects users who
        // haven't completed onboarding to the wizard. It safely short-circuits
        // for unauthenticated users and /onboarding /logout paths.
        $middleware->web(append: [
            EnsureOnboardingComplete::class,
        ]);

        if (env('APP_ENV') === 'local') {
            $middleware->web(append: [
                DisableBrowserCache::class,
            ]);

            $middleware->trustProxies(
                at: '*',
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO
                    | Request::HEADER_X_FORWARDED_PREFIX
                    | Request::HEADER_X_FORWARDED_AWS_ELB,
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
