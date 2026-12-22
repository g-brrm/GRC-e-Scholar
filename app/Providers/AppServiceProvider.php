<?php

namespace App\Providers;

use App\Contracts\PrivateDocumentStorage;
use App\Contracts\ScholarshipAiTriageClient;
use App\Services\FilesystemPrivateDocumentStorage;
use App\Services\GoogleDrivePrivateDocumentStorage;
use App\Services\GroqScholarshipAiTriageClient;
use App\Support\ViteHotFile;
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
        $this->app->singleton(ScholarshipAiTriageClient::class, function (): ScholarshipAiTriageClient {
            return new GroqScholarshipAiTriageClient(config('services.groq'));
        });

        $this->app->singleton(PrivateDocumentStorage::class, function (): PrivateDocumentStorage {
            if (config('services.google_drive.enabled')) {
                return new GoogleDrivePrivateDocumentStorage(config('services.google_drive'));
            }

            if (app()->environment(['local', 'testing'])) {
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
        $this->ignoreHotFileForRemoteRequests();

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

    /**
     * Fall back to the compiled build manifest when the Vite dev server is
     * bound to loopback but the request arrives through a tunnel or LAN
     * address, where http://127.0.0.1:5173 is unreachable.
     */
    protected function ignoreHotFileForRemoteRequests(): void
    {
        $hotFile = public_path('hot');

        if (! is_file($hotFile)) {
            return;
        }

        $hotUrl = trim((string) file_get_contents($hotFile));

        if (ViteHotFile::isReachableFrom(request()->getHost(), $hotUrl)) {
            return;
        }

        Vite::useHotFile(public_path('hot.remote-disabled'));
    }

    /**
     * Keep generated absolute URLs on the host the visitor actually used.
     * Without this, tunnel and LAN visitors get http://localhost:8000 links
     * (mixed content on an https tunnel) even though the page itself loads.
     */
    protected function configureTunnelAwareRootUrl(): void
    {
        if (app()->runningInConsole() || ! app()->isLocal()) {
            return;
        }

        $request = request();
        $publicHost = (string) $request->headers->get('x-forwarded-host', '');

        if ($publicHost === '') {
            $publicHost = $request->getHost();
        }

        if (ViteHotFile::isLocalOnlyHost($publicHost)) {
            return;
        }

        $forwardedProto = (string) $request->headers->get('x-forwarded-proto', $request->getScheme());
        $scheme = in_array($forwardedProto, ['http', 'https'], true) ? $forwardedProto : $request->getScheme();

        URL::forceRootUrl($scheme.'://'.$request->getHttpHost());
        URL::forceScheme($scheme);
    }
}
