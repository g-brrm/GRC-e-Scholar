<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('user with password_decision_required is redirected to onboarding after login', function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());

    $user = User::factory()->needsOnboarding()->create([
        'password' => 'password',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('onboarding', absolute: false));

    $this->assertAuthenticated();
});

test('user without password_decision_required is redirected to default home after login', function () {
    $user = User::factory()->create([
        'password' => 'password',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(config('fortify.home'));

    $this->assertAuthenticated();
});

test('login via user_code also respects onboarding gate', function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());

    $user = User::factory()->needsOnboarding()->create([
        'user_code' => 'GRC0726-001',
        'password' => 'password',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'GRC0726-001',
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('onboarding', absolute: false));

    $this->assertAuthenticated();
});
