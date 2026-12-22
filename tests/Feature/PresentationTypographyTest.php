<?php

test('application surfaces use one SF-compatible sans font system', function (): void {
    $fontStack = '-apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", system-ui, "Segoe UI", "Helvetica Neue", Arial, sans-serif';

    $appCss = file_get_contents(resource_path('css/app.css'));
    $queueingCss = file_get_contents(resource_path('css/queueing-reference.css'));
    $portalLayout = file_get_contents(resource_path('views/layouts/portal.blade.php'));
    $qrView = file_get_contents(resource_path('views/users/qr-code.blade.php'));
    $exportView = file_get_contents(resource_path('views/exports/attendance-logs-print.blade.php'));
    $headView = file_get_contents(resource_path('views/partials/head.blade.php'));
    $welcomeView = file_get_contents(resource_path('views/welcome.blade.php'));
    $attendanceTerminalsView = file_get_contents(resource_path('views/livewire/attendance-terminals.blade.php'));

    expect($appCss)
        ->toContain($fontStack)
        ->toContain('ui-sidebar[data-flux-sidebar]')
        ->toContain('ui-sidebar[data-flux-sidebar] .font-medium')
        ->toContain('font-weight: 600 !important;')
        ->not->toContain('IBM Plex Sans');

    expect($queueingCss)
        ->toContain($fontStack)
        ->not->toContain('IBM Plex Sans');

    expect($portalLayout)
        ->not->toContain('fonts.bunny.net')
        ->not->toContain('Outfit')
        ->not->toContain('Space Grotesk');

    expect($qrView)
        ->toContain($fontStack)
        ->not->toContain('@fonts')
        ->not->toContain('IBM Plex Sans');

    expect($exportView)->toContain($fontStack);
    expect($headView)->not->toContain('@fonts');
    expect($welcomeView)
        ->toContain($fontStack)
        ->not->toContain('@fonts');
    expect($attendanceTerminalsView)->not->toContain('font-mono text-xs');
});
