<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::middleware(['auth'])->group(function () {
    Route::livewire('settings', 'pages::settings.index')
        ->name('settings.index');

    Route::livewire('settings/profile', 'pages::settings.profile')
        ->name('profile.edit');

    Route::livewire('settings/notifications', 'pages::settings.notifications')
        ->name('notifications.edit');

    Route::livewire('settings/activity-logs', 'pages::settings.activity-logs')
        ->name('activity-logs.show');

    Route::livewire('settings/version-history', 'pages::settings.version-history')
        ->name('version-history.show');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')
        ->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('security.edit');
});
