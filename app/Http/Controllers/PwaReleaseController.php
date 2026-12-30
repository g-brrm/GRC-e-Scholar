<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PwaReleaseController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'version' => (string) config('app.version', '0.9.0'),
            'minimum_supported_version' => filled(config('pwa.minimum_supported_version'))
                ? (string) config('pwa.minimum_supported_version')
                : null,
            'message' => (string) config(
                'pwa.update_message',
                'A newer version of GRC e-Scholar is available.'
            ),
        ])->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}
