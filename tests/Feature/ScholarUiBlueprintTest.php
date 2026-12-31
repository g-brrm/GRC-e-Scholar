<?php

use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function scholarBlueprintSuperAdmin(string $code): User
{
    $user = User::factory()->create(['user_code' => $code]);
    $user->assignRole('superadmin');

    return $user;
}

test('superadmin navigation exposes the nineteen grouped blueprint modules', function (): void {
    $superAdmin = scholarBlueprintSuperAdmin('BLUEPRINT-NAV-1');
    $groups = app(NavigationService::class)->menuFor($superAdmin);
    $items = collect($groups)->flatMap(fn (array $group): array => $group['items']);

    expect($items->pluck('label')->all())->toBe([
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
    ])->and($items->every(fn (array $item): bool => filled($item['route'] ?? null)))
        ->toBeTrue()
        ->and($items->contains(fn (array $item): bool => isset($item['children'])))->toBeFalse();
});

test('superadmin can load every supported canonical management module', function (string $route, string $heading): void {
    $superAdmin = scholarBlueprintSuperAdmin('BLUEPRINT-ROUTE-'.str_replace('.', '-', $route));

    $this->actingAs($superAdmin)
        ->get(route($route))
        ->assertOk()
        ->assertSee($heading);
})->with([
    ['dashboard.admin', 'Scholarship Overview'],
    ['scholarship.scholars', 'Scholars'],
    ['teams', 'Teams'],
    ['departments', 'Departments'],
    ['duty-schedules', 'Gratis Duty'],
    ['admin.fellowship-caregroup', 'Fellowship'],
    ['attendance-terminals', 'Attendance Terminals'],
    ['attendance-logs', 'Attendance Log Entries'],
    ['admin.queues.devotion-notebooks', 'Devotion'],
    ['community-service', 'Community Service'],
    ['admin.queues.updating-approvals', 'Updating'],
    ['admin.queues.renewal-approvals', 'Renewal'],
    ['scholarship.vouchers', 'Scholarship Vouchers'],
    ['academic-year-semester', 'Academic Terms'],
    ['user-management', 'Staff & Employees'],
    ['roles-permissions', 'Roles & Permissions'],
    ['system-settings', 'System Settings'],
    ['admin.activity-logs', 'Activity Logs'],
]);

test('legacy role and permission urls redirect to the single combined page', function (string $route): void {
    $superAdmin = scholarBlueprintSuperAdmin('BLUEPRINT-ALIAS-'.strtoupper($route));

    $this->actingAs($superAdmin)
        ->get(route($route))
        ->assertRedirect(route('roles-permissions'));
})->with(['roles', 'permissions']);

test('roles and permissions render vertically without section navigation', function (): void {
    $superAdmin = scholarBlueprintSuperAdmin('BLUEPRINT-ROLES-PERMISSIONS');

    $this->actingAs($superAdmin)
        ->get(route('roles-permissions'))
        ->assertOk()
        ->assertSee('Role List')
        ->assertSee('Permission List')
        ->assertDontSee('Back to Roles')
        ->assertDontSee('role="tablist"', false);
});

test('system settings expose supported app, rule, integration, and Updating period controls', function (): void {
    $superAdmin = scholarBlueprintSuperAdmin('BLUEPRINT-SETTINGS');

    $this->actingAs($superAdmin)
        ->get(route('system-settings'))
        ->assertOk()
        ->assertSee('Application Name')
        ->assertSee('Display Timezone')
        ->assertSee('Gratis Hours')
        ->assertSee('Fellowship Count')
        ->assertSee('Caregroup Count')
        ->assertSee('Devotion Months')
        ->assertSee('Maximum GWA')
        ->assertSee('Existing Gratis QR flow')
        ->assertSee('Google Drive private storage')
        ->assertSee('Each Updating cycle remains a one-week window');
});
