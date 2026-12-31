<?php

use App\Livewire\RenewalWindows;
use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RoleAccountsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createScholarshipRoleUser(string $role, string $code): User
{
    $user = User::factory()->create([
        'name' => "Test {$role}",
        'first_name' => 'Test',
        'last_name' => str_replace('_', ' ', $role),
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

/**
 * @param  array<int, array>  $items
 * @return array<int, string>
 */
function flattenNavigationLabels(array $items): array
{
    return collect($items)
        ->flatMap(fn (array $item): array => [
            $item['label'],
            ...flattenNavigationLabels($item['children'] ?? []),
        ])
        ->values()
        ->all();
}

test('Admin positions share scholarship operations while only Head receives final authority', function (): void {
    expect(Role::query()->whereIn('name', ['scholarship_head', 'scholarship_assistant'])->count())->toBe(0);

    $head = createScholarshipRoleUser('scholarship_head', 'SCH-HEAD-001');
    $assistant = createScholarshipRoleUser('scholarship_assistant', 'SCH-ASST-001');

    $operationalPermissions = [
        'academic_terms.manage',
        'users.students.manage',
        'users.cell_group_leaders.manage',
        'users.pastors.manage',
        'teams.manage',
        'attendance.terminal.assign.department',
        'attendance_terminal.manage',
        'attendance_logs.manage',
        'attendance.logs.view.all',
        'renewal.window.manage',
        'renewal.requests.review',
        'fellowship.schedules.manage',
        'fellowship.attendance.manage',
        'gratis.hours.manage',
        'gratis.hours.verify',
        'devotion.notebooks.review',
        'grade.slips.verify',
        'caregroup.attendance.verify',
        'duty.advance.approve',
        'scholarship.attendance.sessions.manage',
    ];

    foreach ([$head, $assistant] as $user) {
        expect($user->can('scholarship.dashboard.access'))->toBeTrue()
            ->and($user->can('scholarship.scholars.view'))->toBeTrue()
            ->and($user->can('scholarship.documents.review'))->toBeTrue()
            ->and($user->can('renewal.window.view'))->toBeTrue()
            ->and($user->can('renewal.requests.review'))->toBeTrue()
            ->and($user->can('users.employees.manage'))->toBeTrue()
            ->and($user->can('admin.panel.access'))->toBeTrue()
            ->and($user->can('roles.manage'))->toBeFalse()
            ->and($user->can('permissions.manage'))->toBeFalse();

        foreach ($operationalPermissions as $permission) {
            expect($user->can($permission))->toBeTrue("{$user->scholarship_position}: {$permission}");
        }
    }

    expect($head->can('renewal.window.manage'))->toBeTrue()
        ->and($head->can('scholarship.scanners.manage'))->toBeTrue()
        ->and($head->can('renewal.requests.approve'))->toBeTrue()
        ->and($head->canManageVoucherLifecycle())->toBeTrue()
        ->and($assistant->can('renewal.window.manage'))->toBeTrue()
        ->and($assistant->can('scholarship.scanners.manage'))->toBeTrue()
        ->and($assistant->can('renewal.requests.approve'))->toBeFalse()
        ->and($assistant->canManageVoucherLifecycle())->toBeFalse();
});

test('role accounts use one admin role with an explicit scholarship position', function (): void {
    $this->seed(RoleAccountsSeeder::class);

    foreach ([
        'scholar_head' => 'role.scholarship-head@grc-attendance.local',
        'assistant' => 'role.scholarship-assistant@grc-attendance.local',
    ] as $role => $email) {
        $user = User::query()->where('email', $email)->first();

        expect($user)->not->toBeNull()
            ->and($user->roles)->toHaveCount(1)
            ->and($user->hasRole('admin'))->toBeTrue()
            ->and($user->scholarship_position)->toBe($role)
            ->and($user->status)->toBe('active')
            ->and($user->onboarding_completed_at)->not->toBeNull();
    }
});

test('pastors can manage fellowship schedules and scanner assignments without approval authority', function (): void {
    $pastor = createScholarshipRoleUser('pastor', 'SCH-NAV-PASTOR-MANAGER');

    expect($pastor->can('fellowship.schedules.manage'))->toBeTrue()
        ->and($pastor->can('scholarship.scanners.manage'))->toBeTrue()
        ->and($pastor->can('renewal.requests.approve'))->toBeFalse()
        ->and($pastor->can('vouchers.manage'))->toBeFalse();

    $this->actingAs($pastor)
        ->get(route('admin.fellowship-schedules'))
        ->assertRedirect('/admin/fellowship-caregroup');

    $this->actingAs($pastor)
        ->get(route('admin.fellowship-caregroup'))
        ->assertOk();

    $this->actingAs($pastor)
        ->get(route('scholarship.scanners'))
        ->assertRedirect('/admin/fellowship-caregroup#attendance-records');

    $labels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($pastor))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    expect($labels)
        ->toContain('Fellowship Schedules')
        ->toContain('Scanner Assignments');
});

test('Admin positions land on the canonical admin dashboard', function (): void {
    foreach (['scholarship_head', 'scholarship_assistant'] as $index => $role) {
        $user = createScholarshipRoleUser($role, 'SCH-ROLE-00'.($index + 1));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('scholarship.dashboard'));

        $this->actingAs($user)
            ->get(route('admin.scholarship-periods'))
            ->assertRedirect('/academic-year-semester?tab=updating-periods');

        $this->actingAs($user)
            ->get(route('admin.scholarship-attendance-sessions'))
            ->assertRedirect('/admin/fellowship-caregroup#attendance-records');

        $this->actingAs($user)
            ->get(route('dashboard.admin'))
            ->assertOk();
    }
});

test('every scholarship role lands on its permitted dashboard and receives role-specific navigation', function (): void {
    $destinations = [
        'superadmin' => ['dashboard.admin', 'Staff & Employees'],
        'scholarship_head' => ['scholarship.dashboard', 'Scholars'],
        'scholarship_assistant' => ['scholarship.dashboard', 'Scholars'],
        'employee' => ['employee.dashboard', 'Gratis Duty'],
        'cell_group_leader' => ['admin.queues.caregroup-attendance', 'Caregroup'],
        'pastor' => ['admin.queues.renewal-approvals', 'Fellowship'],
        'student' => ['student.dashboard', 'Applications'],
    ];

    foreach ($destinations as $role => [$destination, $navigationLabel]) {
        $user = createScholarshipRoleUser($role, 'SCH-DASHBOARD-'.strtoupper(substr(md5($role), 0, 8)));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route($destination));

        $this->actingAs($user)
            ->followingRedirects()
            ->get(route($destination))
            ->assertOk();

        $labels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($user))
            ->flatMap(fn (array $group): array => $group['items'])
            ->all());

        expect($labels)->toContain($navigationLabel);
    }
});

test('superadmins see all eighteen grouped blueprint modules', function (): void {
    $superAdmin = createScholarshipRoleUser('superadmin', 'SCH-NAV-SUPER-001');

    $menu = collect(app(NavigationService::class)->menuFor($superAdmin))->keyBy('heading');
    $labels = flattenNavigationLabels($menu
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    $items = $menu->flatMap(fn (array $group): array => $group['items'])->all();

    expect($menu->flatMap(fn (array $group): array => $group['items'])->pluck('label')->all())->toBe([
        'Dashboard', 'Scholars', 'Teams', 'Staff & Employees', 'Roles & Permissions',
        'Attendance Terminals', 'Attendance Logs', 'Gratis Duty', 'Fellowship',
        'Devotion', 'Community Service', 'Updating', 'Renewal', 'Vouchers',
        'Departments', 'Academic Year & Semester',
        'Reports & Exports', 'Activity Logs',
    ])
        ->and(count($items))->toBe(18)
        ->and(collect($items)->contains(fn (array $item): bool => isset($item['children'])))->toBeFalse()
        ->and($labels)->toContain('Scholars', 'Renewal', 'Updating', 'Vouchers', 'Devotion');
});

test('superadmins have renewal approval and voucher issuance authority while unpositioned admin remains blocked', function (): void {
    $superAdmin = createScholarshipRoleUser('superadmin', 'SCH-AUTH-SUPER-001');
    $plainAdmin = User::factory()->create([
        'email' => 'plain-admin-auth@grc-attendance.local',
        'user_code' => 'SCH-AUTH-PLAIN-001',
        'scholarship_position' => null,
        'status' => 'active',
    ]);
    $plainAdmin->syncRoles(['admin']);

    expect($superAdmin->can('renewal.requests.approve'))->toBeTrue()
        ->and($superAdmin->can('vouchers.manage'))->toBeTrue()
        ->and($plainAdmin->can('renewal.requests.approve'))->toBeFalse()
        ->and($plainAdmin->can('vouchers.manage'))->toBeFalse();

    $this->actingAs($superAdmin)->get(route('admin.queues.renewal-approvals'))->assertOk();
});

test('Admin Head receives the short flat scholarship navigation', function (): void {
    $admin = createScholarshipRoleUser('scholarship_head', 'SCH-NAV-ADMIN-001');

    $menu = collect(app(NavigationService::class)->menuFor($admin))->keyBy('heading');
    $labels = flattenNavigationLabels($menu->flatMap(
        fn (array $group): array => $group['items'] ?? []
    )->all());

    expect($menu->keys()->all())->toBe([
        'Overview',
        'People & Access',
        'Attendance & Duty',
        'Fellowship & Compliance',
        'Scholarship Workflow',
        'System Setup & Audit',
    ])
        ->and($labels)->toContain('Dashboard', 'Scholars', 'Attendance Terminals')
        ->and($labels)->not->toContain('System Settings', 'Activity Logs', 'Roles', 'Permissions', 'Vouchers');
});

test('scholarship operators see one grouped operational module list', function (): void {
    $head = createScholarshipRoleUser('scholarship_head', 'SCH-NAV-HEAD-001');
    $assistant = createScholarshipRoleUser('scholarship_assistant', 'SCH-NAV-ASST-001');

    foreach ([$head, $assistant] as $user) {
        $menu = collect(app(NavigationService::class)->menuFor($user))->keyBy('heading');
        $labels = flattenNavigationLabels($menu->flatMap(
            fn (array $group): array => $group['items'] ?? []
        )->all());

        expect($menu->keys()->all())
            ->toContain(
                'Overview',
                'People & Access',
                'Attendance & Duty',
                'Fellowship & Compliance',
                'Scholarship Workflow',
                'System Setup & Audit',
            )
            ->not->toContain('Administration')
            ->and($labels)->toContain(
                'Dashboard',
                'Scholars',
                'Attendance Terminals',
            )
            ->and($labels)->not->toContain(
                'Gratis Duty',
                'Requirements',
                'Applications',
                'Vouchers',
                'Fellowship Management',
                'Caregroup Management',
                'Grades & Documents',
                'Updating Queue',
                'Renewal Queue',
            );

        foreach ($menu as $group) {
            foreach ($group['items'] as $item) {
                expect($item['children'] ?? [])->toBe([]);
            }
        }
    }

    $employee = createScholarshipRoleUser('employee', 'SCH-NAV-EMP-001');
    $employeeLabels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($employee))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    expect($employeeLabels)
        ->toContain('Gratis Duty', 'Attendance')
        ->not->toContain('Scholarship Periods', 'Updating Queue');

    $cellLeader = createScholarshipRoleUser('cell_group_leader', 'SCH-NAV-CELL-001');
    $cellLabels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($cellLeader))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    expect($cellLabels)->toContain('Caregroup', 'Devotion');

    $pastor = createScholarshipRoleUser('pastor', 'SCH-NAV-PASTOR-001');
    $pastorLabels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($pastor))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    expect($pastorLabels)->toContain('Fellowship');

    $this->actingAs($pastor)
        ->followingRedirects()
        ->get(route('admin.queues.fellowship-attendance'))
        ->assertOk();

    $student = createScholarshipRoleUser('student', 'SCH-NAV-STUDENT-001');
    $studentLabels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($student))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    expect($studentLabels)->toContain('My Compliance', 'Applications', 'Attendance & QR', 'My Vouchers');
});

test('superadmin sidebar contains all blueprint route families', function (): void {
    $superAdmin = createScholarshipRoleUser('superadmin', 'SCH-NAV-BRANCH-001');

    $menu = collect(app(NavigationService::class)->menuFor($superAdmin))->keyBy('heading');

    $items = $menu->flatMap(
        fn (array $group): array => $group['items'] ?? []
    )->all();
    $labels = flattenNavigationLabels($items);

    expect($labels)->toContain(
        'Dashboard', 'Scholars', 'Teams', 'Departments', 'Gratis Duty',
        'Fellowship', 'Attendance Terminals', 'Attendance Logs',
        'Devotion', 'Community Service', 'Updating', 'Renewal', 'Vouchers',
        'Academic Year & Semester', 'Staff & Employees', 'Roles & Permissions',
    );
});

test('scholarship sidebar exposes the shared operational modules', function (): void {
    $head = createScholarshipRoleUser('scholarship_head', 'SCH-SIDEBAR-001');
    $assistant = createScholarshipRoleUser('scholarship_assistant', 'SCH-SIDEBAR-002');

    $headLabels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($head))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    $assistantLabels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($assistant))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    $sharedLabels = [
        'Dashboard',
        'Scholars',
        'Attendance Terminals',
    ];

    expect($headLabels)->toContain(...$sharedLabels)
        ->not->toContain('Students', 'Employees')
        ->not->toContain('Gratis Duty', 'Requirements', 'Applications', 'Vouchers', 'Administration', 'Renewal Requests', 'Document Review', 'Fellowship Records', 'System Settings', 'Administrators', 'User Access', 'Departments', 'Roles & Permissions', 'Fellowship Schedules');

    expect($assistantLabels)->toContain(...$sharedLabels)
        ->not->toContain('Students', 'Employees')
        ->not->toContain('Gratis Duty', 'Requirements', 'Applications', 'Vouchers', 'Administration', 'Renewal Requests', 'Document Review', 'Fellowship Records', 'System Settings', 'Administrators', 'User Access', 'Departments', 'Roles & Permissions', 'Scanner Assignments', 'Fellowship Schedules');
});

test('scholarship roles can open the Updating approval queue', function (): void {
    foreach (['scholarship_head', 'scholarship_assistant'] as $role) {
        $user = createScholarshipRoleUser($role, 'SCH-UPDATING-'.strtoupper(substr($role, -4)));

        $this->actingAs($user)
            ->get(route('admin.queues.updating-approvals'))
            ->assertOk()
            ->assertSee('Updating Approval Queue');
    }
});

test('role boundaries keep students out while scholarship admins retain rules-only settings access', function (): void {
    $student = createScholarshipRoleUser('student', 'SCH-BOUNDARY-001');
    $assistant = createScholarshipRoleUser('scholarship_assistant', 'SCH-BOUNDARY-002');
    $head = createScholarshipRoleUser('scholarship_head', 'SCH-BOUNDARY-003');

    $this->actingAs($student)
        ->get(route('scholarship.scholars'))
        ->assertForbidden();

    Livewire::actingAs($assistant)
        ->test(RenewalWindows::class)
        ->call('openCreateModal')
        ->assertSet('showModal', true);

    foreach ([$assistant, $head] as $staff) {
        $this->actingAs($staff)
            ->get(route('system-settings'))
            ->assertOk()
            ->assertSee('Scholarship Requirement Rules')
            ->assertDontSee('Application & Interface Configuration');
    }
});
