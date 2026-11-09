<?php

use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;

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

    $user->assignRole($role);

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

test('scholarship operators receive a flat operational menu', function (): void {
    foreach (['scholarship_head', 'scholarship_assistant'] as $index => $role) {
        $user = operationsNavigationUser($role, 'NAV-FLAT-'.($index + 1));
        $menu = app(NavigationService::class)->menuFor($user);
        $labels = collect($menu)
            ->flatMap(fn (array $group): array => collect($group['items'] ?? [])->pluck('label')->all())
            ->all();

        expect(navigationHasChildren($menu))->toBeFalse()
            ->and($labels)->toContain(
                'Dashboard',
                'Student Records',
                'Attendance',
            )
            ->and($labels)->not->toContain(
                'Scholars',
                'Gratis Duty',
                'Requirements',
                'Applications',
                'Vouchers',
                'Administration',
                'Fellowship Management',
                'Caregroup Management',
                'Grades & Documents',
            );
    }
});

test('management roles receive a flat one-click module navigation', function (): void {
    foreach (['admin', 'superadmin'] as $index => $role) {
        $user = operationsNavigationUser($role, 'NAV-FLAT-MANAGEMENT-'.($index + 1));
        $menu = app(NavigationService::class)->menuFor($user);
        $labels = collect($menu)
            ->flatMap(fn (array $group): array => collect($group['items'] ?? [])->pluck('label')->all())
            ->all();
        $expectedLabels = [
            'Dashboard',
            'Scholars',
            'Fellowship & Caregroup',
            'Fellowship Schedules',
            'Caregroup Records',
            'Attendance Terminal',
            'Academic Year & Semester',
        ];

        if ($role === 'superadmin') {
            $expectedLabels[] = 'Administrators';
        }

        $expectedHeadings = [
            'Overview',
            'Scholar Management',
            'Department & Duty Management',
            'Attendance Management',
            'Scholarship Requirements',
            'Updating',
            'Renewal',
            'Configuration',
        ];

        if ($role === 'superadmin') {
            $expectedHeadings[] = 'People & Access';
        }

        expect(navigationHasChildren($menu))->toBeFalse()
            ->and(collect($menu)->pluck('heading')->all())
            ->toContain(...$expectedHeadings)
            ->and($labels)->toContain(...$expectedLabels)
            ->not->toContain(
                'Modules',
                'Scholarship Operations',
                'System Administration',
                'Fellowship',
                'Gratis & Scanning',
            )
            ->and(collect($menu)->flatMap(fn (array $group): array => $group['items'] ?? [])->every(fn (array $item): bool => filled($item['route'] ?? null)))
            ->toBeTrue();
    }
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
