<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function dashboardPresentationUser(string $role, string $code): User
{
    $user = User::factory()->create([
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    $user->assignRole($role);

    return $user->fresh();
}

test('admin dashboard uses the shared queueing presentation shell', function (): void {
    $response = $this->actingAs(dashboardPresentationUser('admin', 'DASH-ADMIN'))
        ->get(route('dashboard.admin'));

    $response
        ->assertOk()
        ->assertSee('data-dashboard-shell="admin"', false)
        ->assertSee('dash-header', false)
        ->assertSee('data-flux-heading', false)
        ->assertSee('data-flux-card', false)
        ->assertSee('data-flux-separator', false)
        ->assertSee('Attendance Overview');
});

test('employee dashboard uses the shared queueing presentation shell', function (): void {
    $response = $this->actingAs(dashboardPresentationUser('employee', 'DASH-EMPLOYEE'))
        ->get(route('employee.dashboard'));

    $response
        ->assertOk()
        ->assertSee('data-dashboard-shell="employee"', false)
        ->assertSee('dash-header', false)
        ->assertSee('data-flux-heading', false)
        ->assertSee('data-flux-card', false)
        ->assertSee('data-flux-separator', false)
        ->assertSee('Terminal Readiness');
});

test('student dashboard uses the shared queueing presentation shell', function (): void {
    $response = $this->actingAs(dashboardPresentationUser('student', 'DASH-STUDENT'))
        ->get(route('student.dashboard'));

    $response
        ->assertOk()
        ->assertSee('data-dashboard-shell="student"', false)
        ->assertSee('dash-header', false)
        ->assertSee('data-flux-heading', false)
        ->assertSee('data-flux-card', false)
        ->assertSee('data-flux-separator', false)
        ->assertSee('Compliance Overview');
});
