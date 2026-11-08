<?php

namespace App\Providers;

use App\Contracts\PrivateDocumentStorage;
use App\Services\FilesystemPrivateDocumentStorage;
use App\Services\GoogleDrivePrivateDocumentStorage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PrivateDocumentStorage::class, function (): PrivateDocumentStorage {
            if (config('services.google_drive.enabled')) {
                return new GoogleDrivePrivateDocumentStorage(config('services.google_drive'));
            }

            if (app()->environment('testing')) {
                return new FilesystemPrivateDocumentStorage;
            }

            throw new \RuntimeException('Private scholarship document storage is not configured. Enable the office Google Drive adapter before accepting uploads.');
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        $this->configureTunnelAwareRootUrl();

        Vite::createAssetPathsUsing(static function (string $path): string {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            return '/'.ltrim($path, '/');
        });

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configureTunnelAwareRootUrl(): void
    {
        if (app()->runningInConsole() || ! app()->isLocal()) {
            return;
        }

        $request = request();
        $forwardedHost = (string) $request->headers->get('x-forwarded-host', '');

        if ($forwardedHost === '') {
            return;
        }

        $isTunnelHost = str_contains($forwardedHost, 'ngrok')
            || str_contains($forwardedHost, 'loca.lt')
            || str_contains($forwardedHost, 'localtunnel.me');

        if (! $isTunnelHost) {
            return;
        }

        $forwardedProto = (string) $request->headers->get('x-forwarded-proto', $request->getScheme());
        $scheme = in_array($forwardedProto, ['http', 'https'], true) ? $forwardedProto : $request->getScheme();

        URL::forceRootUrl($scheme.'://'.$forwardedHost);
        URL::forceScheme($scheme);
    }
}
