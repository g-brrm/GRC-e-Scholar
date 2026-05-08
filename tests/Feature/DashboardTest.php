<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response
        ->assertOk()
        ->assertSee('Attendance Trend (Last 14 Days)')
        ->assertSee('Attendance trend chart');
});

test('guests are redirected to login from academic year and semester page', function () {
    $response = $this->get(route('academic-year-semester'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the academic year and semester page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('academic-year-semester'));
    $response
        ->assertOk()
        ->assertSee('Academic Terms')
        ->assertSee('New academic term');
});
