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

    $user->assignRole($role);

    return $user->fresh();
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
        'beadle.credits.approve',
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

test('role accounts include scholarship head and assistant accounts', function (): void {
    $this->seed(RoleAccountsSeeder::class);

    foreach ([
        'scholarship_head' => 'role.scholarship-head@grc-attendance.local',
        'scholarship_assistant' => 'role.scholarship-assistant@grc-attendance.local',
    ] as $role => $email) {
        $user = User::query()->where('email', $email)->first();

        expect($user)->not->toBeNull()
            ->and($user->hasRole($role))->toBeTrue()
            ->and($user->status)->toBe('active')
            ->and($user->onboarding_completed_at)->not->toBeNull();
    }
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
            ->get(route('dashboard.admin'))
            ->assertForbidden();
    }
});

test('scholarship sidebar exposes the shared operational modules', function (): void {
    $head = createScholarshipRoleUser('scholarship_head', 'SCH-SIDEBAR-001');
    $assistant = createScholarshipRoleUser('scholarship_assistant', 'SCH-SIDEBAR-002');

    $headLabels = collect(app(NavigationService::class)->menuFor($head))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label')
        ->all();

    $assistantLabels = collect(app(NavigationService::class)->menuFor($assistant))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label')
        ->all();

    $sharedLabels = [
        'Dashboard',
        'Students',
        'Academic Year & Semester',
        'Cell Group Leaders',
        'Pastors',
        'Fellowship Schedules',
        'Gratis Management',
        'Devotion Records',
        'Grade Slip Records',
        'Caregroup Records',
        'Fellowship Verify',
        'Caregroup Verify',
        'Devotion Queue',
        'Grade Slip Queue',
        'Advance Duty Queue',
        'Beadle Credit Queue',
        'Renewal Queue',
        'Department Terminal Access',
        'Attendance Terminal',
        'Attendance Logs',
        'Renewal Management',
        'Renewal Records',
        'Teams',
    ];

    expect($headLabels)->toContain(...$sharedLabels)
        ->not->toContain('Employees')
        ->toContain('Scanner Assignments')
        ->not->toContain('Scholars', 'Renewal Requests', 'Document Review', 'Fellowship Records', 'System Settings', 'Administrators', 'User Access', 'Departments', 'Roles', 'Permissions');

    expect($assistantLabels)->toContain(...$sharedLabels)
        ->not->toContain('Employees')
        ->not->toContain('Scholars', 'Renewal Requests', 'Document Review', 'Fellowship Records', 'System Settings', 'Administrators', 'User Access', 'Departments', 'Roles', 'Permissions', 'Scanner Assignments');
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
