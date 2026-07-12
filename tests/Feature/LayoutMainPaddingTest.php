<?php

test('app layout uses reduced main top padding', function () {
    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

    expect($layout)->toContain('<flux:main class="pt-3 lg:pt-4">');
});
