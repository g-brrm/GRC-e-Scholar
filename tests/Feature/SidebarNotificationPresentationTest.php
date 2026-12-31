<?php

test('desktop sidebar omits the notification bell while other notification entry points remain', function (): void {
    $sidebar = file_get_contents(resource_path('views/layouts/app/sidebar.blade.php'));

    expect($sidebar)
        ->not->toContain('key="desktop-notification-bell"')
        ->toContain('key="mobile-notification-bell"')
        ->toContain('key="desktop-topbar-notification-bell"');
});
