<?php

test('app layout uses the queueing main shell', function () {
    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

    expect($layout)
        ->toContain('<flux:main')
        ->toContain('flex-col');
});

test('shared head partial does not leak Blade source into the response', function (): void {
    $html = view('partials.head', ['title' => 'Test'])->render();

    expect($html)
        ->not->toContain('@php')
        ->not->toContain('@endphp')
        ->not->toContain('{{ \\Illuminate\\Support\\Js::from($themeStorageKey) }}')
        ->toContain('window.appThemeStorageKey =');
});
