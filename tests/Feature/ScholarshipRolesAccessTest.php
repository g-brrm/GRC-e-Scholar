<?php

use App\Livewire\RenewalWindows;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\ScholarshipVoucherService;
use Database\Seeders\RoleAccountsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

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

    $user->assignRole($role);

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

test('scholarship roles have the shared operational modules without generic admin access', function (): void {
    expect(Role::query()->whereIn('name', ['scholarship_head', 'scholarship_assistant'])->count())->toBe(2);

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
        'renewal.requests.approve',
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
            ->and($user->can('renewal.requests.approve'))->toBeTrue()
            ->and($user->can('users.employees.manage'))->toBeFalse()
            ->and($user->can('admin.panel.access'))->toBeFalse()
            ->and($user->can('roles.manage'))->toBeFalse()
            ->and($user->can('permissions.manage'))->toBeFalse();

        foreach ($operationalPermissions as $permission) {
            expect($user->can($permission))->toBeTrue();
        }
    }

    expect($head->can('renewal.window.manage'))->toBeTrue()
        ->and($head->can('scholarship.scanners.manage'))->toBeTrue()
        ->and($assistant->can('renewal.window.manage'))->toBeTrue()
        ->and($assistant->can('scholarship.scanners.manage'))->toBeFalse();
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
        ->assertOk();

    $this->actingAs($pastor)
        ->get(route('scholarship.scanners'))
        ->assertOk();

    $labels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($pastor))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    expect($labels)
        ->toContain('Fellowship Schedules')
        ->toContain('Scanner Assignments');
});

test('scholarship roles land on the dedicated dashboard and not the generic admin dashboard', function (): void {
    foreach (['scholarship_head', 'scholarship_assistant'] as $index => $role) {
        $user = createScholarshipRoleUser($role, 'SCH-ROLE-00'.($index + 1));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect('/scholarship-dashboard');

        $this->actingAs($user)
            ->get('/scholarship-dashboard')
            ->assertOk()
            ->assertSee('Scholarship Dashboard');

        $this->actingAs($user)
            ->get(route('admin.scholarship-periods'))
            ->assertOk()
            ->assertSee('Scholarship Periods');

        $this->actingAs($user)
            ->get(route('admin.scholarship-attendance-sessions'))
            ->assertOk()
            ->assertSee('Attendance Sessions');

        $this->actingAs($user)
            ->get(route('dashboard.admin'))
            ->assertForbidden();
    }
});

test('every scholarship role lands on its permitted dashboard and receives role-specific navigation', function (): void {
    $destinations = [
        'superadmin' => ['dashboard.admin', 'System Settings'],
        'scholarship_head' => ['scholarship.dashboard', 'Student Records'],
        'scholarship_assistant' => ['scholarship.dashboard', 'Student Records'],
        'employee' => ['employee.dashboard', 'Gratis Duty'],
        'cell_group_leader' => ['admin.queues.caregroup-attendance', 'Caregroup'],
        'pastor' => ['admin.queues.renewal-approvals', 'Fellowship'],
        'student' => ['student.dashboard', 'Renewal'],
    ];

    foreach ($destinations as $role => [$destination, $navigationLabel]) {
        $user = createScholarshipRoleUser($role, 'SCH-DASHBOARD-'.strtoupper(substr(md5($role), 0, 8)));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route($destination));

        $this->actingAs($user)
            ->get(route($destination))
            ->assertOk();

        $labels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($user))
            ->flatMap(fn (array $group): array => $group['items'])
            ->all());

        expect($labels)->toContain($navigationLabel);
    }
});

test('superadmins see full scholarship and technical management navigation as direct modules', function (): void {
    $superAdmin = createScholarshipRoleUser('superadmin', 'SCH-NAV-SUPER-001');

    $menu = collect(app(NavigationService::class)->menuFor($superAdmin))->keyBy('heading');
    $labels = flattenNavigationLabels($menu
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    expect($menu->keys()->all())
        ->toContain(
            'Overview',
            'Scholar Management',
            'Department & Duty Management',
            'Attendance Management',
            'Scholarship Requirements',
            'Updating',
            'Renewal',
            'Configuration',
            'People & Access',
        )
        ->and($labels)->toContain(
            'Dashboard',
            'Academic Year & Semester',
            'System Settings',
            'Teams',
            'Administrators',
            'Employees',
            'User Access',
            'Roles',
            'Permissions',
            'Scholars',
            'Fellowship & Caregroup',
            'Fellowship Schedules',
            'Fellowship Verify',
            'Caregroup Records',
            'Caregroup Verify',
            'Gratis Management',
            'Attendance Terminal',
            'Attendance Logs',
            'Scholarship Periods',
            'Updating Queue',
            'Renewal Management',
            'Renewal Records',
            'Renewal Queue',
            'Vouchers',
        )
        ->and($labels)->not->toContain(
            'Scholarship Operations',
            'System Administration',
            'Attendance Management',
            'Fellowship',
            'Caregroup',
            'Gratis & Scanning',
        )
        ->and($labels)->not->toContain('Beadle Credit Queue');
});

test('superadmins retain renewal approval and voucher issuance authority', function (): void {
    $superAdmin = createScholarshipRoleUser('superadmin', 'SCH-AUTH-SUPER-001');
    $student = createScholarshipRoleUser('student', 'SCH-AUTH-STUDENT-001');
    $window = RenewalWindow::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'renewal_window_id' => $window->id,
        'status' => 'approved',
        'submitted_at' => now(),
        'reviewed_by' => $student->id,
        'reviewed_at' => now(),
    ]);

    expect($superAdmin->can('renewal.requests.approve'))->toBeTrue()
        ->and($superAdmin->can('vouchers.manage'))->toBeTrue()
        ->and(fn () => app(ScholarshipVoucherService::class)->issueFor($request, $superAdmin))
        ->not->toThrow(HttpException::class);
});

test('admins see the complete operational module navigation as direct modules', function (): void {
    $admin = createScholarshipRoleUser('admin', 'SCH-NAV-ADMIN-001');

    $menu = collect(app(NavigationService::class)->menuFor($admin))->keyBy('heading');
    $labels = flattenNavigationLabels($menu->flatMap(
        fn (array $group): array => $group['items'] ?? []
    )->all());

    expect($menu->keys()->all())
        ->toHaveCount(count(array_unique($menu->keys()->all())))
        ->toContain(
            'Overview',
            'Scholar Management',
            'Department & Duty Management',
            'Attendance Management',
            'Scholarship Requirements',
            'Updating',
            'Renewal',
            'Configuration',
        )
        ->and($labels)->toContain(
            'Scholars',
            'Departments',
            'Department Terminal Access',
            'Duty Schedules',
            'Advance Duty Queue',
            'Fellowship & Caregroup',
            'Fellowship Schedules',
            'Fellowship Verify',
            'Attendance Sessions',
            'Scanner Assignments',
            'Caregroup Records',
            'Caregroup Verify',
            'Gratis Management',
            'Attendance Terminal',
            'Scholarship Attendance Terminal',
            'Attendance Logs',
            'Devotion Records',
            'Devotion Queue',
            'Grade Slip Records',
            'Grade Slip Queue',
            'Scholarship Periods',
            'Updating Queue',
            'Renewal Management',
            'Renewal Records',
            'Renewal Queue',
            'Vouchers',
            'Academic Year & Semester',
            'Teams',
        )
        ->and($labels)->not->toContain(
            'Devotion Management',
            'Grades & Documents',
            'Employee Work',
            'My Department',
            'Beadle Credit Queue',
        );
});

test('scholarship operators see one flat operational module list', function (): void {
    $head = createScholarshipRoleUser('scholarship_head', 'SCH-NAV-HEAD-001');
    $assistant = createScholarshipRoleUser('scholarship_assistant', 'SCH-NAV-ASST-001');

    foreach ([$head, $assistant] as $user) {
        $menu = collect(app(NavigationService::class)->menuFor($user))->keyBy('heading');
        $labels = flattenNavigationLabels($menu->flatMap(
            fn (array $group): array => $group['items'] ?? []
        )->all());

        expect($menu->keys()->all())
            ->toContain('Overview', 'Scholarship Operations')
            ->not->toContain('Administration')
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
        ->get(route('admin.queues.fellowship-attendance'))
        ->assertOk();

    $student = createScholarshipRoleUser('student', 'SCH-NAV-STUDENT-001');
    $studentLabels = flattenNavigationLabels(collect(app(NavigationService::class)->menuFor($student))
        ->flatMap(fn (array $group): array => $group['items'])
        ->all());

    expect($studentLabels)->toContain('Updating', 'Renewal', 'My QR Code');
});

test('superadmin navigation exposes scholarship and technical modules directly', function (): void {
    $superAdmin = createScholarshipRoleUser('superadmin', 'SCH-NAV-BRANCH-001');

    $menu = collect(app(NavigationService::class)->menuFor($superAdmin))->keyBy('heading');

    expect($menu->keys()->all())
        ->toContain(
            'Overview',
            'Scholar Management',
            'Department & Duty Management',
            'Attendance Management',
            'Scholarship Requirements',
            'Updating',
            'Renewal',
            'Configuration',
            'People & Access',
        );

    $labels = flattenNavigationLabels($menu->flatMap(
        fn (array $group): array => $group['items'] ?? []
    )->all());

    expect($labels)->toContain('Scholars', 'Attendance Terminal', 'Renewal Queue', 'System Settings');
    expect($labels)->not->toContain('Scholar Management', 'Attendance Management', 'Configuration');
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
        'Student Records',
        'Attendance',
    ];

    expect($headLabels)->toContain(...$sharedLabels)
        ->not->toContain('Students', 'Employees')
        ->not->toContain('Scholars', 'Gratis Duty', 'Requirements', 'Applications', 'Vouchers', 'Administration', 'Renewal Requests', 'Document Review', 'Fellowship Records', 'System Settings', 'Administrators', 'User Access', 'Departments', 'Roles', 'Permissions', 'Fellowship Schedules');

    expect($assistantLabels)->toContain(...$sharedLabels)
        ->not->toContain('Students', 'Employees')
        ->not->toContain('Scholars', 'Gratis Duty', 'Requirements', 'Applications', 'Vouchers', 'Administration', 'Renewal Requests', 'Document Review', 'Fellowship Records', 'System Settings', 'Administrators', 'User Access', 'Departments', 'Roles', 'Permissions', 'Scanner Assignments', 'Fellowship Schedules');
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

test('role boundaries keep students out of staff modules and staff out of superadmin modules', function (): void {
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
            ->get(route('employees'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('system-settings'))
            ->assertForbidden();
    }
});
