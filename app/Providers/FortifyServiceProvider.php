<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Models\User;
use App\Services\LoginSecurityService;
use App\Services\SecurityAuditService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    private const DUMMY_PASSWORD_HASH = '$2y$12$vv8NhtPdo9LwR0FCygIPsOLbUK22CHvzG8WsO8SlMo0f5KVb1jZSm';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureAuthentication();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::verifyEmailView(fn () => view('pages::auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $identifier = Str::lower(trim((string) $request->input(Fortify::username())));

            if (! str_contains($identifier, '@')) {
                $identifier = User::normalizeUserCode($identifier);
            }

            $throttleKey = Str::transliterate($identifier.'|'.$request->ip());

            return Limit::perMinute((int) config('security.login.max_attempts', 5))->by($throttleKey);
        });
    }

    /**
     * Configure custom authentication.
     *
     * Allows login via email OR user_code (student/employee ID).
     * This is required because the login form accepts both.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): ?User {
            $input = trim((string) $request->input(Fortify::username()));

            if ($input === '') {
                return null;
            }

            $password = (string) $request->input('password');
            $security = app(LoginSecurityService::class);
            $normalizedEmail = Str::lower($input);

            $emailMatches = User::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])
                ->limit(2)
                ->get();

            if ($emailMatches->count() > 1) {
                app(SecurityAuditService::class)->record('auth', 'login_denied_ambiguous_identifier');

                return null;
            }

            $user = $emailMatches->first();

            if ($user === null) {
                $normalized = User::normalizeUserCode($input);

                $codeMatches = User::query()
                    ->whereRaw("LOWER(REPLACE(REPLACE(user_code, ' ', ''), '-', '')) = ?", [$normalized])
                    ->limit(2)
                    ->get();

                if ($codeMatches->count() > 1) {
                    app(SecurityAuditService::class)->record('auth', 'login_denied_ambiguous_identifier');

                    return null;
                }

                $user = $codeMatches->first();
            }

            $passwordMatches = Hash::check(
                $password,
                $user?->password ?? self::DUMMY_PASSWORD_HASH,
            );

            if ($user === null) {
                return null;
            }

            if ($security->isLocked($user)) {
                $security->recordDenied($user, 'locked');

                return null;
            }

            if (! $passwordMatches) {
                $security->recordFailedAttempt($user, $request->ip());

                return null;
            }

            if (! $user->isActive()) {
                $security->recordDenied($user, 'inactive');

                return null;
            }

            $security->recordSuccessfulLogin($user, $request->ip());

            return $user;
        });
    }
}
