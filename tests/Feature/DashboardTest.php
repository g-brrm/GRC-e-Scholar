<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response
        ->assertRedirect(route('dashboard.admin'));

    $this->get(route('dashboard.admin'))
        ->assertOk()
        ->assertSee('System Overview')
        ->assertSee('Today', false)
        ->assertSee('Attendance trend chart');
});

test('authenticated users without dashboard access receive forbidden response', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertForbidden();
});

test('guests are redirected to login from academic year and semester page', function () {
    $response = $this->get(route('academic-year-semester'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the academic year and semester page', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user);

    $response = $this->get(route('academic-year-semester'));
    $response
        ->assertOk()
        ->assertSee('Academic Terms');
});
