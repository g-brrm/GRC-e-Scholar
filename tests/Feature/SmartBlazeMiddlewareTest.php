<?php

use Illuminate\Support\Facades\Route;

test('blaze runtime integration is disabled', function () {
    expect(Route::has('blaze.csrf'))->toBeFalse();
    expect(app('router')->getMiddleware())->not->toHaveKey('blaze.smart');
});
