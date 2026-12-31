<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('current sidebar modules color both label and icon red in both themes', function (): void {
    $css = file_get_contents(resource_path('css/queueing-reference.css'));
    $start = (int) strpos($css, '/* Sidebar item active/highlight');
    $length = (int) strpos($css, '.light .neu-sidebar-item:hover') - $start;
    $activeState = substr($css, $start, $length);

    expect($activeState)
        ->toContain('[data-content] {')
        ->toContain('[data-flux-icon], svg) {')
        ->toContain('color: #ab0a0a !important;')
        ->toContain('color: #f87171 !important;')
        ->not->toContain('#71717a')
        ->not->toContain('#a1a1aa')
        ->not->toContain('inset 3px 0');
});

test('dashboard sidebar state follows the resolved dashboard destination', function (): void {
    $sidebar = file_get_contents(resource_path('views/layouts/app/sidebar.blade.php'));
    $dashboardItem = substr($sidebar, (int) strpos($sidebar, '<flux:sidebar.item'), (int) strpos($sidebar, '</flux:sidebar.item>') - (int) strpos($sidebar, '<flux:sidebar.item'));

    expect($dashboardItem)
        ->toContain(':data-sidebar-current-paths="$dashboardCurrentPaths"')
        ->not->toContain('wire:current="is-current-sidebar-item"');

    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($user, 'admin');

    $this->actingAs($user)
        ->get(route('dashboard.admin'))
        ->assertOk()
        ->assertSee('data-sidebar-current-paths="/dashboard|/admin-dashboard|/department-head/dashboard|/cell-leader/dashboard|/pastor/dashboard|/scholarship-dashboard|/student/dashboard|/employee/dashboard"', false);
});
