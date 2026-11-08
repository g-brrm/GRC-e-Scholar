<?php

use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * @param  array<int, array>  $items
 * @return array<int, string>
 */
function sidebarNavigationLabels(array $items): array
{
    return collect($items)
        ->flatMap(fn (array $item): array => [
            $item['label'],
            ...sidebarNavigationLabels($item['children'] ?? []),
        ])
        ->values()
        ->all();
}

it('gives superadmin the scholarship and technical management sidebar', function (): void {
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
        ->assertSee('Scholarship Operations')
        ->assertSee('System Administration')
        ->assertSee('System Settings')
        ->assertSee('People &amp; Access', false)
        ->assertSee('Roles')
        ->assertSee('Administrators')
        ->assertSee('Fellowship Management')
        ->assertSee('Grades &amp; Documents', false)
        ->assertSee('Renewal Queue');
});

it('renders scholarship branches in the superadmin sidebar', function (): void {
    $superAdmin = User::factory()->create([
        'first_name' => 'Branch',
        'last_name' => 'Admin',
        'name' => 'Branch Admin',
        'user_code' => 'BRANCH-ADMIN',
    ]);

    $superAdmin->assignRole('superadmin');

    $this->actingAs($superAdmin)
        ->get(route('dashboard.admin'))
        ->assertOk()
        ->assertSee('data-navigation-branch="Fellowship Management"', false)
        ->assertSee('Fellowship Verify')
        ->assertSee('Caregroup Management');
});

it('exposes technical administration in superadmin navigation', function (): void {
    $superAdmin = User::factory()->create([
        'first_name' => 'Sidebar',
        'last_name' => 'Superadmin',
        'name' => 'Sidebar Superadmin',
        'user_code' => 'SIDEBAR-SUPERADMIN',
    ]);

    $superAdmin->assignRole('superadmin');

    $labels = collect(app(NavigationService::class)->menuFor($superAdmin))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all();
    $labels = sidebarNavigationLabels($labels);

    expect($labels)
        ->toContain('System Settings', 'Administrators', 'Employees', 'User Access', 'Roles', 'Permissions', 'Gratis Management', 'Devotion Records', 'Grade Slip Records', 'Caregroup Records', 'Fellowship Verify', 'Renewal Queue');
});

it('keeps caregroup records as an empty design workspace for scholarship admins', function (): void {
    $admin = User::factory()->create([
        'first_name' => 'Caregroup',
        'last_name' => 'Designer',
        'name' => 'Caregroup Designer',
        'user_code' => 'CAREGROUP-DESIGNER',
    ]);

    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.caregroup-attendance'))
        ->assertOk()
        ->assertSee('Caregroup Attendance Records')
        ->assertSee('Caregroup attendance workspace')
        ->assertDontSee('Search student name, code, email')
        ->assertDontSee('Record Meeting')
        ->assertDontSee('Select a Student');
});
