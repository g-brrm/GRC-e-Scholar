<?php

use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('adds scholarship compliance modules to the sidebar', function (): void {
    $superAdmin = User::factory()->create([
        'first_name' => 'Sidebar',
        'last_name' => 'Admin',
        'name' => 'Sidebar Admin',
        'user_code' => 'SIDEBAR-ADMIN',
    ]);

    $superAdmin->assignRole('superadmin');

    $this->actingAs($superAdmin)
        ->get(route('dashboard.admin'))
        ->assertOk()
        ->assertSee('Scholarship Compliance')
        ->assertSee('Cell Group Leaders')
        ->assertSee('Pastors')
        ->assertSee('title="Devotion Notebook Records"', false)
        ->assertSee('title="Caregroup Attendance Records"', false)
        ->assertSee(route('cell-group-leaders'))
        ->assertSee(route('pastors'));
});

it('distinguishes compliance records from approval queues in navigation', function (): void {
    $superAdmin = User::factory()->create([
        'first_name' => 'Sidebar',
        'last_name' => 'Superadmin',
        'name' => 'Sidebar Superadmin',
        'user_code' => 'SIDEBAR-SUPERADMIN',
    ]);

    $superAdmin->assignRole('superadmin');

    $labels = collect(app(NavigationService::class)->menuFor($superAdmin))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label')
        ->all();

    expect($labels)
        ->toContain('Gratis Management')
        ->toContain('Devotion Records')
        ->toContain('Grade Slip Records')
        ->toContain('Caregroup Records')
        ->toContain('Fellowship Verify')
        ->toContain('Caregroup Verify')
        ->toContain('Devotion Queue')
        ->toContain('Grade Slip Queue')
        ->toContain('Renewal Queue')
        ->not->toContain('Devotion Notebook Records')
        ->not->toContain('Devotion Notebooks');
});

it('keeps caregroup records as an empty design workspace while the page is rebuilt', function (): void {
    $superAdmin = User::factory()->create([
        'first_name' => 'Caregroup',
        'last_name' => 'Designer',
        'name' => 'Caregroup Designer',
        'user_code' => 'CAREGROUP-DESIGNER',
    ]);

    $superAdmin->assignRole('superadmin');

    $this->actingAs($superAdmin)
        ->get(route('admin.caregroup-attendance'))
        ->assertOk()
        ->assertSee('Caregroup Attendance Records')
        ->assertSee('Caregroup attendance workspace')
        ->assertDontSee('Search student name, code, email')
        ->assertDontSee('Record Meeting')
        ->assertDontSee('Select a Student');
});
