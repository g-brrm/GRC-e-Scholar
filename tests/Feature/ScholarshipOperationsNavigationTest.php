<?php

use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function operationsNavigationUser(string $role, string $code): User
{
    $user = User::factory()->create([
        'name' => "Navigation {$role}",
        'first_name' => 'Navigation',
        'last_name' => $role,
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function navigationHasChildren(array $menu): bool
{
    return collect($menu)->contains(function (array $group): bool {
        return collect($group['items'] ?? [])->contains(function (array $item): bool {
            return ($item['children'] ?? []) !== [];
        });
    });
}

function operationsNavigationLabelsDeep(array $items): array
{
    return collect($items)
        ->flatMap(fn (array $item): array => [
            $item['label'] ?? null,
            ...operationsNavigationLabelsDeep($item['children'] ?? []),
        ])
        ->filter()
        ->values()
        ->all();
}

test('scholarship operators receive the admin operations menu', function (): void {
    foreach (['scholarship_head', 'scholarship_assistant'] as $index => $role) {
        $user = operationsNavigationUser($role, 'NAV-FLAT-'.($index + 1));
        $menu = app(NavigationService::class)->menuFor($user);
        $labels = collect($menu)
            ->flatMap(fn (array $group): array => collect($group['items'] ?? [])->pluck('label')->all())
            ->all();

        expect(navigationHasChildren($menu))->toBeFalse()
            ->and(collect($menu)->pluck('heading')->all())->toBe([
                'Overview',
                'Scholarship Operations',
                'System Management',
            ])
            ->and($labels)->toBe([
                'Dashboard',
                'Scholars',
                'Teams',
                'Departments',
                'Gratis Duty',
                'Fellowship',
                'Attendance Terminals',
                'Attendance Logs',
                'Devotion',
                'Community Service',
                'Updating',
                'Renewal',
                'Vouchers',
                'Academic Year & Semester',
                'User Management',
            ]);
    }
});

test('unpositioned admins receive non-scholarship admin modules without roles and permissions', function (): void {
    $user = operationsNavigationUser('admin', 'NAV-FLAT-MANAGEMENT-1');
    $menu = app(NavigationService::class)->menuFor($user);
    $items = collect($menu)
        ->flatMap(fn (array $group): array => $group['items'] ?? [])
        ->all();
    $labels = operationsNavigationLabelsDeep($items);

    expect(navigationHasChildren($menu))->toBeFalse()
        ->and(collect($menu)->pluck('heading')->all())->toBe([
            'Overview',
            'Scholarship Operations',
            'System Management',
        ])
        ->and($labels)->toContain('Dashboard', 'Teams', 'Departments', 'Attendance Terminals', 'Attendance Logs', 'User Management', 'Academic Year & Semester')
        ->and($labels)->not->toContain('Scholars', 'Roles & Permissions', 'System Settings');
});

test('superadmins receive seventeen flat links for the agreed modules', function (): void {
    $user = operationsNavigationUser('superadmin', 'NAV-FLAT-MANAGEMENT-2');
    $menu = app(NavigationService::class)->menuFor($user);
    $items = collect($menu)
        ->flatMap(fn (array $group): array => $group['items'] ?? [])
        ->all();
    expect(collect($menu)->pluck('heading')->all())->toBe([
        'Overview',
        'Scholarship Operations',
        'System Management',
    ])
        ->and(navigationHasChildren($menu))->toBeFalse()
        ->and(collect($items)->pluck('label')->all())->toBe([
            'Dashboard',
            'Scholars',
            'Teams',
            'Departments',
            'Gratis Duty',
            'Fellowship',
            'Attendance Terminals',
            'Attendance Logs',
            'Devotion',
            'Community Service',
            'Updating',
            'Renewal',
            'Vouchers',
            'Academic Year & Semester',
            'User Management',
            'Roles & Permissions',
        ])
        ->and(count($items))->toBe(16)
        ->and(collect($items)->every(fn (array $item): bool => filled($item['route'] ?? null)))->toBeTrue()
        ->and(collect($items)->flatMap(fn (array $item): array => [$item['route'], ...($item['routes'] ?? [])])->every(fn (string $route): bool => Route::has($route)))->toBeTrue()
        ->and(operationsNavigationLabelsDeep($items))->toBe(collect($items)->pluck('label')->all());
});

test('superadmin can open the attendance terminal launcher', function (): void {
    $superadmin = operationsNavigationUser('superadmin', 'NAV-ATTENDANCE-SCANNER');
    $menu = app(NavigationService::class)->menuFor($superadmin);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items'] ?? []);
    $this->actingAs($superadmin)
        ->get(route('attendance-terminal'))
        ->assertOk();

    expect($items->pluck('label')->all())->toContain('Attendance Terminals')
        ->and(Route::has('scholarship.attendance.terminal'))->toBeTrue()
        ->and(Route::has('attendance-terminals'))->toBeTrue();
});

test('flat role navigation keeps student and scanner surfaces role-specific', function (): void {
    $student = operationsNavigationUser('student', 'NAV-STUDENT-001');
    $studentLabels = collect(app(NavigationService::class)->menuFor($student))
        ->flatMap(fn (array $group): array => collect($group['items'] ?? [])->pluck('label')->all())
        ->all();

    expect($studentLabels)
        ->toContain('My QR Code', 'Updating', 'Renewal', 'My Vouchers')
        ->not->toContain('Applications', 'System Settings');

    $employee = operationsNavigationUser('employee', 'NAV-EMPLOYEE-001');
    $employeeLabels = collect(app(NavigationService::class)->menuFor($employee))
        ->flatMap(fn (array $group): array => collect($group['items'] ?? [])->pluck('label')->all())
        ->all();

    expect($employeeLabels)
        ->toContain('Attendance', 'Gratis Duty', 'My QR')
        ->not->toContain('Requirements', 'Applications', 'Vouchers');
});

test('the voucher landing page is visible only to scholarship reviewers', function (): void {
    $head = operationsNavigationUser('scholarship_head', 'NAV-VOUCHER-HEAD');
    $assistant = operationsNavigationUser('scholarship_assistant', 'NAV-VOUCHER-ASST');
    $student = operationsNavigationUser('student', 'NAV-VOUCHER-STUDENT');

    foreach ([$head, $assistant] as $reviewer) {
        $this->actingAs($reviewer)
            ->get(route('scholarship.vouchers'))
            ->assertOk()
            ->assertSee('Scholarship Vouchers');
    }

    $this->actingAs($student)
        ->get(route('scholarship.vouchers'))
        ->assertForbidden();
});
