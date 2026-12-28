<?php

use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function endToEndRoleUser(string $role, string $code, ?string $position = null): User
{
    $user = User::factory()->create([
        'name' => "E2E {$code}",
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'scholarship_position' => $position,
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

/**
 * @param  array<int, array<string, mixed>>  $menu
 * @return array<int, array<string, mixed>>
 */
function endToEndNavigationLeaves(array $menu): array
{
    return collect($menu)
        ->flatMap(fn (array $group): array => $group['items'] ?? [])
        ->flatMap(function (array $item): array {
            if (($item['children'] ?? []) === []) {
                return [$item];
            }

            return $item['children'];
        })
        ->values()
        ->all();
}

test('every visible navigation leaf resolves to a registered route', function (): void {
    $roles = [
        ['superadmin', 'E2E-SUPER-001'],
        ['admin', 'E2E-HEAD-001', 'scholar_head'],
        ['admin', 'E2E-ASST-001', 'assistant'],
        ['admin', 'E2E-PLAIN-001'],
        ['department_head', 'E2E-DEPT-001'],
        ['student', 'E2E-STUDENT-001'],
        ['employee', 'E2E-EMPLOYEE-001'],
        ['attendance_station', 'E2E-STATION-001'],
        ['cell_group_leader', 'E2E-CELL-001'],
        ['pastor', 'E2E-PASTOR-001'],
    ];

    foreach ($roles as $roleSpec) {
        [$role, $code] = $roleSpec;
        $position = $roleSpec[2] ?? null;
        $user = endToEndRoleUser($role, $code, $position ?? null);
        $menu = app(NavigationService::class)->menuFor($user);

        expect(endToEndNavigationLeaves($menu))
            ->each->toHaveKey('route');

        foreach (endToEndNavigationLeaves($menu) as $item) {
            expect(Route::has($item['route']))
                ->toBeTrue("Visible route [{$item['route']}] is not registered for [{$role}].");
        }
    }
});

test('dashboard redirects each supported primary role to its authorized destination', function (): void {
    $destinations = [
        ['superadmin', 'E2E-DASH-SUPER-001', null, 'dashboard.admin'],
        ['admin', 'E2E-DASH-HEAD-001', 'scholar_head', 'scholarship.dashboard'],
        ['admin', 'E2E-DASH-ASST-001', 'assistant', 'scholarship.dashboard'],
        ['admin', 'E2E-DASH-PLAIN-001', null, 'dashboard.admin'],
        ['department_head', 'E2E-DASH-DEPT-001', null, 'department_head.dashboard'],
        ['student', 'E2E-DASH-STUDENT-001', null, 'student.dashboard'],
        ['employee', 'E2E-DASH-EMPLOYEE-001', null, 'employee.dashboard'],
        ['attendance_station', 'E2E-DASH-STATION-001', null, 'scholarship.attendance.station'],
        ['cell_group_leader', 'E2E-DASH-CELL-001', null, 'admin.queues.caregroup-attendance'],
        ['pastor', 'E2E-DASH-PASTOR-001', null, 'admin.queues.renewal-approvals'],
    ];

    foreach ($destinations as [$role, $code, $position, $destination]) {
        $this->actingAs(endToEndRoleUser($role, $code, $position))
            ->get(route('dashboard'))
            ->assertRedirect(route($destination));
    }
});

test('superadmin sees technical administration while scholarship assistants do not', function (): void {
    $superAdminLabels = collect(app(NavigationService::class)
        ->menuFor(endToEndRoleUser('superadmin', 'E2E-TECH-SUPER-001')))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label')
        ->all();

    expect($superAdminLabels)
        ->toContain('Roles & Permissions', 'Activity Logs')
        ->not->toContain('System Settings');

    $assistantLabels = collect(app(NavigationService::class)
        ->menuFor(endToEndRoleUser('admin', 'E2E-TECH-ASST-001', 'assistant')))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label')
        ->all();

    expect($assistantLabels)
        ->not->toContain('Roles & Permissions', 'System Settings', 'Activity Logs');
});
