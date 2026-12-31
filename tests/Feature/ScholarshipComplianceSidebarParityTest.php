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

it('shows all nineteen grouped modules in the superadmin sidebar', function (): void {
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
        ->assertSee('Scholarship Overview')
        ->assertSee('Scholars')
        ->assertSee('Academic Year &amp; Semester', false)
        ->assertSee('Activity Logs')
        ->assertSee('Teams')
        ->assertSee('Departments')
        ->assertSee('Gratis Duty')
        ->assertSee('Fellowship', false)
        ->assertSee('Attendance Terminals')
        ->assertSee('Attendance Logs')
        ->assertSee('Devotion')
        ->assertSee('Community Service')
        ->assertSee('Updating')
        ->assertSee('Renewal')
        ->assertSee('Vouchers')
        ->assertSee('Reports &amp; Exports', false)
        ->assertSee('Staff & Employees')
        ->assertSee('Roles &amp; Permissions', false);
});

it('allows superadmin direct access to the consolidated fellowship and caregroup module', function (): void {
    $superAdmin = User::factory()->create([
        'first_name' => 'Branch',
        'last_name' => 'Admin',
        'name' => 'Branch Admin',
        'user_code' => 'BRANCH-ADMIN',
    ]);

    $superAdmin->assignRole('superadmin');

    $this->actingAs($superAdmin)
        ->get(route('admin.fellowship-caregroup'))
        ->assertOk()
        ->assertSee('Fellowship', false);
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
        ->toBe([
            'Dashboard',
            'Scholars',
            'Teams',
            'Staff & Employees',
            'Roles & Permissions',
            'Attendance Terminals',
            'Attendance Logs',
            'Gratis Duty',
            'Fellowship',
            'Cell Leader Requests',
            'Devotion',
            'Community Service',
            'Updating',
            'Renewal',
            'Vouchers',
            'Departments',
            'Academic Year & Semester',
            'Reports & Exports',
            'Activity Logs',
        ]);
});

it('routes terminal and schedule management through canonical pages while retaining audit logs', function (): void {
    $superAdmin = User::factory()->create([
        'first_name' => 'Workspace',
        'last_name' => 'Admin',
        'name' => 'Workspace Admin',
        'user_code' => 'WORKSPACE-ADMIN',
    ]);
    $superAdmin->assignRole('superadmin');

    $this->actingAs($superAdmin)
        ->get(route('department-terminal-access'))
        ->assertRedirect('/departments');

    $this->actingAs($superAdmin)
        ->get(route('duty-schedules'))
        ->assertOk()
        ->assertSee('Gratis Duty');

    $this->actingAs($superAdmin)
        ->get(route('admin.activity-logs'))
        ->assertOk()
        ->assertSee('Activity Logs')
        ->assertDontSee('data-workspace-tabs=', false)
        ->assertDontSee('role="tablist"', false);
});

it('routes old caregroup records into the consolidated module', function (): void {
    $admin = User::factory()->create([
        'first_name' => 'Caregroup',
        'last_name' => 'Designer',
        'name' => 'Caregroup Designer',
        'user_code' => 'CAREGROUP-DESIGNER',
    ]);

    assignTestPrimaryRole($admin, 'scholarship_head');

    $this->actingAs($admin)
        ->get(route('admin.caregroup-attendance'))
        ->assertRedirect('/admin/fellowship-caregroup#attendance-records');
});
