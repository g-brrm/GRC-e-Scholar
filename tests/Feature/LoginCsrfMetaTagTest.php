<?php

it('keeps csrf meta tag in the shared head partial for auth compatibility', function () {
    $headPartial = file_get_contents(resource_path('views/partials/head.blade.php'));

    expect($headPartial)->toContain('<meta name="csrf-token" content="{{ csrf_token() }}">');
});
