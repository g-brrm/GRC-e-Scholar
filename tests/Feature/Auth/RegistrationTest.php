<?php

use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('new users can register using a student id format', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Student User',
        'email' => '2024-07-00512',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertDatabaseHas('users', [
        'email' => '2024-07-00512',
    ]);
});

test('registration rejects invalid non-email and non-student-id values', function () {
    $response = $this->from(route('register'))->post(route('register.store'), [
        'name' => 'Invalid User',
        'email' => 'invalid-id-format',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('email')
        ->assertRedirect(route('register', absolute: false));
});
