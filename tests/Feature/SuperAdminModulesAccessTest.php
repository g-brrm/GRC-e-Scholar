<?php

use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Livewire\Roles;
use App\Models\User;
use App\Services\BulkPermissionService;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createModuleAccessUser(string $fullName, string $userCode, string $role): User
{
    [$firstName, $lastName] = array_pad(explode(' ', $fullName, 2), 2, 'User');

    $user = User::factory()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'name' => $fullName,
        'user_code' => $userCode,
        'status' => 'active',
        'email_verified_at' => now(),
        'scholarship_position' => $role === 'admin' ? 'scholar_head' : null,
    ]);

    assignTestPrimaryRole($user, $role);

    return $user;
}

test('superadmin can access the complete supported module set', function () {
    $superAdmin = createModuleAccessUser('Access SuperAdmin', 'ACC-0001', 'superadmin');

    $canonicalRoutes = [
        'dashboard.admin',
        'scholarship.scholars',
        'teams',
        'departments',
        'duty-schedules',
        'admin.fellowship-caregroup',
        'attendance-terminals',
        'attendance-logs',
        'admin.queues.devotion-notebooks',
        'community-service',
        'admin.queues.updating-approvals',
        'admin.queues.renewal-approvals',
        'scholarship.vouchers',
        'academic-year-semester',
        'user-management',
        'roles-permissions',
        'system-settings',
    ];

    foreach ($canonicalRoutes as $routeName) {
        $this->actingAs($superAdmin)
            ->get(route($routeName))
            ->assertOk();
    }

    $this->actingAs($superAdmin)->get(route('dashboard'))->assertRedirect(route('dashboard.admin'));
});

test('superadmin may review and access final actions on scholarship queues', function (): void {
    $superAdmin = createModuleAccessUser('Livewire SuperAdmin', 'ACC-0005', 'superadmin');

    Livewire::actingAs($superAdmin)
        ->test(RenewalApprovalQueue::class)
        ->assertStatus(200)
        ->call('approve')
        ->assertStatus(200);

    Livewire::actingAs($superAdmin)
        ->test(UpdatingApprovalQueue::class)
        ->assertStatus(200);
});

test('superadmin role holds full authorized scholarship permissions without head-only gate', function (): void {
    $superAdmin = createModuleAccessUser('Stale Permission SuperAdmin', 'ACC-0006', 'superadmin');

    $superAdmin->givePermissionTo([
        'renewal.requests.approve',
        'vouchers.manage',
        'scholarship.documents.review',
    ]);
    $superAdmin->refresh();
    $superAdminRole = Role::query()->where('name', 'superadmin')->firstOrFail();
    $rolePermissionNames = $superAdminRole->permissions->pluck('name')->all();

    expect($superAdmin->can('renewal.requests.approve'))->toBeTrue()
        ->and($superAdmin->can('vouchers.manage'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('renewal.requests.approve'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('scholarship.documents.review'))->toBeTrue()
        ->and($superAdmin->roles)->toHaveCount(1)
        ->and($superAdmin->hasRole('superadmin'))->toBeTrue()
        ->and($superAdmin->hasRole('admin'))->toBeFalse()
        ->and($superAdmin->can('system_settings.manage'))->toBeTrue()
        ->and($superAdmin->can('academic_terms.manage'))->toBeTrue()
        ->and($superAdmin->can('attendance.logs.view.all'))->toBeTrue();

    expect($rolePermissionNames)->toContain(
        'scholarship.documents.review',
        'scholarship.applications.approve',
        'renewal.requests.approve',
        'vouchers.manage',
    );

    $this->actingAs($superAdmin)
        ->get(route('admin.renewal-requests'))
        ->assertRedirect('/admin/queues/renewal-approvals?panel=history');

    $labels = collect(app(NavigationService::class)->menuFor($superAdmin))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label');

    expect($labels)->toContain(
        'Dashboard', 'Scholars', 'Teams', 'Departments', 'Gratis Duty',
        'Fellowship', 'Attendance Terminals', 'Attendance Logs',
        'Devotion', 'Community Service', 'Updating', 'Renewal', 'Vouchers',
        'Academic Year & Semester', 'Staff & Employees', 'Roles & Permissions',
    );
});

test('retired scholarship roles remain visible but cannot receive permissions or assignments', function (): void {
    $superAdmin = createModuleAccessUser('Retired Role SuperAdmin', 'ACC-0007', 'superadmin');
    $legacyRole = Role::findOrCreate('scholarship_head', 'web');

    Livewire::actingAs($superAdmin)
        ->test(Roles::class)
        ->assertSee('scholarship_head')
        ->assertSee('Retired')
        ->call('openEditModal', $legacyRole->id)
        ->assertHasErrors('role');

    expect(fn () => app(BulkPermissionService::class)
        ->syncRolePermissions($legacyRole->id, []))
        ->toThrow(ValidationException::class);

    $legacyUser = User::factory()->create(['status' => 'active']);
    $legacyUser->assignRole($legacyRole);
    $legacyUser = $legacyUser->fresh();

    expect($legacyUser->primaryRoleName())->toBeNull()
        ->and($legacyUser->hasRole('scholarship_head'))->toBeFalse()
        ->and($legacyUser->can('scholarship.applications.review'))->toBeFalse();
});

test('non superadmin cannot access protected superadmin modules', function () {
    $admin = createModuleAccessUser('Access Admin', 'ACC-0002', 'admin');
    $departmentHead = createModuleAccessUser('Access Department Head', 'ACC-0003', 'department_head');
    $employee = createModuleAccessUser('Access Employee', 'ACC-0004', 'employee');

    $adminAccessibleRoutes = [
        'academic-year-semester',
        'students',
        'employees',
        'cell-group-leaders',
        'pastors',
        'department-terminal-access',
        'attendance-terminal',
        'attendance-logs',
    ];

    foreach ($adminAccessibleRoutes as $routeName) {
        $this->actingAs($admin)
            ->followingRedirects()
            ->get(route($routeName))
            ->assertOk();
    }

    $superAdminOnlyRoutes = [
        'user-access',
        'roles',
        'permissions',
    ];

    foreach ($superAdminOnlyRoutes as $routeName) {
        $this->actingAs($admin)
            ->get(route($routeName))
            ->assertForbidden();
    }

    $departmentHeadAccessibleRoutes = [
        'department-terminal-access',
        'attendance-logs',
        'attendance-terminal',
    ];

    foreach ($departmentHeadAccessibleRoutes as $routeName) {
        $this->actingAs($departmentHead)
            ->followingRedirects()
            ->get(route($routeName))
            ->assertOk();
    }

    $departmentHeadForbiddenRoutes = [
        'system-settings',
        'academic-year-semester',
        'administrators',
        'user-access',
        'roles',
        'permissions',
        'students',
        'employees',
        'cell-group-leaders',
        'pastors',
    ];

    foreach ($departmentHeadForbiddenRoutes as $routeName) {
        $this->actingAs($departmentHead)
            ->get(route($routeName))
            ->assertForbidden();
    }

    $protectedRoutes = [
        'system-settings',
        'academic-year-semester',
        'departments',
        'administrators',
        'user-access',
        'roles',
        'permissions',
        'students',
        'employees',
        'cell-group-leaders',
        'pastors',
        'department-terminal-access',
        'attendance-terminal',
    ];

    foreach ($protectedRoutes as $routeName) {
        $this->actingAs($employee)
            ->get(route($routeName))
            ->assertForbidden();
    }

    $this->actingAs($employee)
        ->get(route('attendance-logs'))
        ->assertForbidden();
});

test('legacy superadmin panel redirects land on real canonical states', function (): void {
    $superAdmin = createModuleAccessUser('Redirect SuperAdmin', 'ACC-REDIR-01', 'superadmin');

    $this->actingAs($superAdmin)
        ->get(route('admin.renewal-windows'))
        ->assertRedirect('/academic-year-semester?tab=renewal-windows');

    $this->actingAs($superAdmin)
        ->get(route('admin.scholarship-periods'))
        ->assertRedirect('/academic-year-semester?tab=updating-periods');

    $this->actingAs($superAdmin)
        ->get(route('admin.queues.advance-duty'))
        ->assertRedirect('/duty-schedules?panel=advance-duty');

    $this->actingAs($superAdmin)
        ->get(route('duty-assignments'))
        ->assertRedirect('/duty-schedules');

    $this->actingAs($superAdmin)
        ->get(route('admin.gratis-hours'))
        ->assertRedirect('/duty-schedules');

    Livewire::actingAs($superAdmin)
        ->withQueryParams(['panel' => 'history'])
        ->test(RenewalApprovalQueue::class)
        ->assertSet('viewMode', 'history');

    $this->actingAs($superAdmin)
        ->get(route('admin.fellowship-caregroup'))
        ->assertOk()
        ->assertSee('Fellowship');
});
