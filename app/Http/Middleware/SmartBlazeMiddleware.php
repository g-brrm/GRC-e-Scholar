<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Mvaliolahi\Blaze\Services\BlazeService;
use Symfony\Component\HttpFoundation\Response;

class SmartBlazeMiddleware
{
    public function __construct(private BlazeService $service) {}

    public function handle(Request $request, Closure $next, string $type = 'public'): Response
    {
        if (! $this->isBlazeEnabled()) {
            return $next($request);
        }

        $filename = $this->service->createIdentifierAndCacheFilename($request, $type);

        if ($this->service->existCacheFile($filename) && ! $this->shouldBypassCache($request, $filename)) {
            $response = response($this->service->retrieveCacheFile($filename));
            $this->setCacheHeaders($response);

            return $response;
        }

        $response = $next($request);

        if ($this->shouldCreateCache($request, $response)) {
            $this->setCacheHeaders($response);

            $content = (string) $response->getContent();

            if (app()->isLocal()) {
                $content = $this->appendToTitleTag($content, " - {$type}");
            }

            $this->service->createCacheFile($filename, $content);
        }

        return $response;
    }

    private function shouldCreateCache(Request $request, Response $response): bool
    {
        if (! $this->isBlazeEnabled()) {
            return false;
        }

        if (app()->isLocal()) {
            return false;
        }

        return $response->isSuccessful() && $request->isMethod('get') && ! $request->ajax();
    }

    private function shouldBypassCache(Request $request, string $cacheFile): bool
    {
        if (! $this->isBlazeEnabled()) {
            return true;
        }

        if (app()->isLocal()) {
            return true;
        }

        if (! $request->isMethod('get') || $request->ajax()) {
            return true;
        }

        if ($this->isHotReloadRunning()) {
            return true;
        }

        if ($this->isCacheStale($cacheFile)) {
            File::delete($cacheFile);

            return true;
        }

        return false;
    }

    private function isHotReloadRunning(): bool
    {
        return File::exists(public_path('hot'));
    }

    private function isCacheStale(string $cacheFile): bool
    {
        $cacheModifiedAt = @filemtime($cacheFile);

        if (! is_int($cacheModifiedAt)) {
            return true;
        }

        foreach ($this->freshnessMarkers() as $marker) {
            if (! File::exists($marker)) {
                continue;
            }

            $markerModifiedAt = @filemtime($marker);

            if (is_int($markerModifiedAt) && $markerModifiedAt > $cacheModifiedAt) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function freshnessMarkers(): array
    {
        return [
            public_path('build/manifest.json'),
            resource_path('css/app.css'),
            resource_path('js/app.js'),
        ];
    }

    public function appendToTitleTag(string $html, string $appendText): string
    {
        return str_replace('</title>', $appendText.'</title>', $html);
    }

    private function setCacheHeaders(Response $response): void
    {
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
    }

    private function isBlazeEnabled(): bool
    {
        return filter_var((string) env('BLAZE_ENABLED', false), FILTER_VALIDATE_BOOL);
    }
}
