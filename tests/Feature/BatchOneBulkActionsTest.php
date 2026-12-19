<?php

use App\Enums\TeamRole;
use App\Livewire\Administrators;
use App\Livewire\AttendanceLogs;
use App\Livewire\Employees;
use App\Livewire\Permissions;
use App\Livewire\ReviewQueues\AdvanceDutyQueue;
use App\Livewire\ReviewQueues\CaregroupAttendanceQueue;
use App\Livewire\ReviewQueues\FellowshipAttendanceQueue;
use App\Livewire\ReviewQueues\GradeSlipQueue;
use App\Livewire\Roles;
use App\Livewire\UserAccess;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\CaregroupAttendance;
use App\Models\Department;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function batchOneSuperAdmin(): User
{
    $user = User::factory()->create([
        'user_code' => 'B1-SA-'.uniqid(),
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $user->assignRole('superadmin');

    return $user->fresh();
}

function batchOneUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge([
        'user_code' => 'B1-'.strtoupper(substr($role, 0, 3)).'-'.uniqid(),
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ], $attributes));
    $user->assignRole($role);

    return $user->fresh();
}

it('supports bulk activate, deactivate, department assignment, and CSV export in Administrators', function (): void {
    $superAdmin = batchOneSuperAdmin();
    $dept = Department::query()->create(['name' => 'Finance Dept', 'code' => 'FIN-'.uniqid()]);

    $admin1 = batchOneUser('admin', ['status' => 'active']);
    $admin2 = batchOneUser('department_head', ['status' => 'active']);

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->set('selectedAdministratorIds', [$admin1->id, $admin2->id, $superAdmin->id])
        ->call('confirmBulkDeactivateAdministrators')
        ->assertSet('showBulkDeactivateAdministratorsModal', true)
        ->call('proceedBulkDeactivateAdministrators')
        ->assertHasNoErrors();

    expect($admin1->fresh()->status)->toBe('inactive')
        ->and($admin2->fresh()->status)->toBe('inactive')
        ->and($superAdmin->fresh()->status)->toBe('active');

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->set('selectedAdministratorIds', [$admin1->id, $admin2->id])
        ->call('bulkSetAdministratorStatus', 'active')
        ->assertHasNoErrors();

    expect($admin1->fresh()->status)->toBe('active')
        ->and($admin2->fresh()->status)->toBe('active');

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->set('selectedAdministratorIds', [$admin1->id, $admin2->id])
        ->call('openBulkDepartmentModal')
        ->set('bulkDepartmentId', (string) $dept->id)
        ->call('confirmBulkDepartment')
        ->assertHasNoErrors();

    expect($admin1->fresh()->department_id)->toBe($dept->id)
        ->and($admin2->fresh()->department_id)->toBe($dept->id);

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->set('selectedAdministratorIds', [$admin1->id, $admin2->id])
        ->call('exportSelectedAdministrators')
        ->assertFileDownloaded('administrators-selected.csv');
});

it('supports bulk activate, deactivate, department assignment, and CSV export in Employees', function (): void {
    $superAdmin = batchOneSuperAdmin();
    $dept = Department::query()->create(['name' => 'Operations', 'code' => 'OPS-'.uniqid()]);
    $emp1 = batchOneUser('employee', ['status' => 'active']);
    $emp2 = batchOneUser('employee', ['status' => 'active']);

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->set('termScope', 'all')
        ->set('selectedUserIds', [$emp1->id, $emp2->id])
        ->call('confirmBulkDeactivateUsers')
        ->assertSet('showBulkDeactivateUsersModal', true)
        ->call('proceedBulkDeactivateUsers')
        ->assertHasNoErrors();

    expect($emp1->fresh()->status)->toBe('inactive')
        ->and($emp2->fresh()->status)->toBe('inactive');

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->set('termScope', 'all')
        ->set('selectedUserIds', [$emp1->id, $emp2->id])
        ->call('bulkSetUserStatus', 'active')
        ->assertHasNoErrors();

    expect($emp1->fresh()->status)->toBe('active');

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->set('termScope', 'all')
        ->set('selectedUserIds', [$emp1->id, $emp2->id])
        ->call('openBulkDepartmentModal')
        ->set('bulkDepartmentId', (string) $dept->id)
        ->call('confirmBulkDepartment')
        ->assertHasNoErrors();

    expect($emp1->fresh()->department_id)->toBe($dept->id)
        ->and($emp2->fresh()->department_id)->toBe($dept->id);

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->set('termScope', 'all')
        ->set('selectedUserIds', [$emp1->id, $emp2->id])
        ->call('exportSelectedUsers')
        ->assertFileDownloaded('employees-selected.csv');
});

it('supports bulk remove role and remove from team in UserAccess', function (): void {
    $superAdmin = batchOneSuperAdmin();
    $u1 = batchOneUser('admin');
    $u2 = batchOneUser('admin');
    $team = Team::query()->create([
        'name' => 'Ops Team',
        'slug' => 'ops-team-'.uniqid(),
        'type' => 'department',
        'owner_id' => $superAdmin->id,
    ]);

    foreach ([$u1, $u2] as $u) {
        TeamMembership::query()->create([
            'team_id' => $team->id,
            'user_id' => $u->id,
            'role' => TeamRole::Member->value,
        ]);
        $u->update(['current_team_id' => $team->id]);
    }

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->set('selectedUserIds', [$u1->id, $u2->id, $superAdmin->id])
        ->call('openBulkRemoveRoleModal')
        ->set('bulkRemoveRoleName', 'admin')
        ->call('confirmBulkRemoveRole')
        ->assertHasNoErrors();

    expect($u1->fresh()->hasRole('admin'))->toBeFalse()
        ->and($u2->fresh()->hasRole('admin'))->toBeFalse()
        ->and($superAdmin->fresh()->hasRole('superadmin'))->toBeTrue();

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->set('selectedUserIds', [$u1->id, $u2->id, $superAdmin->id])
        ->call('openBulkRemoveTeamModal')
        ->set('bulkRemoveTeamId', (string) $team->id)
        ->call('confirmBulkRemoveTeam')
        ->assertHasNoErrors();

    expect(TeamMembership::query()->where('team_id', $team->id)->whereIn('user_id', [$u1->id, $u2->id])->count())->toBe(0)
        ->and($u1->fresh()->current_team_id)->toBeNull();
});

it('supports bulk void with reason validation and authorization in AttendanceLogs', function (): void {
    $superAdmin = batchOneSuperAdmin();
    $student = batchOneUser('student');
    $term = AcademicTerm::active();

    $log1 = AttendanceLog::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'log_date' => now()->toDateString(),
        'time_in' => now()->subHour(),
        'status' => 'on_time',
    ]);
    $log2 = AttendanceLog::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'log_date' => now()->subDay()->toDateString(),
        'time_in' => now()->subDay(),
        'status' => 'on_time',
    ]);

    Livewire::actingAs($superAdmin)
        ->test(AttendanceLogs::class)
        ->set('termScope', 'all')
        ->set('selectedLogIds', [$log1->id, $log2->id])
        ->call('confirmBulkVoidLogs')
        ->assertSet('showBulkVoidLogsModal', true)
        ->set('bulkVoidReason', 'a')
        ->call('proceedBulkVoidLogs')
        ->assertHasErrors(['bulkVoidReason']);

    expect(AttendanceLog::query()->whereKey([$log1->id, $log2->id])->count())->toBe(2);

    Livewire::actingAs($superAdmin)
        ->test(AttendanceLogs::class)
        ->set('termScope', 'all')
        ->set('selectedLogIds', [$log1->id, $log2->id])
        ->set('bulkVoidReason', 'Duplicate batch scanner entry')
        ->call('proceedBulkVoidLogs')
        ->assertHasNoErrors();

    expect(AttendanceLog::query()->whereKey([$log1->id, $log2->id])->count())->toBe(0);

    $employee = batchOneUser('employee');
    Livewire::actingAs($employee)
        ->test(AttendanceLogs::class)
        ->assertForbidden();
});

it('supports bulk revoke from role in Permissions and bulk permission grant/revoke + selected matrix export in Roles', function (): void {
    $superAdmin = batchOneSuperAdmin();
    $role1 = Role::query()->create(['name' => 'custom_reviewer_a', 'guard_name' => 'web']);
    $role2 = Role::query()->create(['name' => 'custom_reviewer_b', 'guard_name' => 'web']);
    $perm1 = Permission::query()->create(['name' => 'custom.bulk.alpha', 'guard_name' => 'web']);
    $perm2 = Permission::query()->create(['name' => 'custom.bulk.beta', 'guard_name' => 'web']);

    $role1->givePermissionTo([$perm1, $perm2]);

    Livewire::actingAs($superAdmin)
        ->test(Permissions::class)
        ->set('search', 'custom.bulk.')
        ->set('selectedPermissionIds', [$perm1->id, $perm2->id])
        ->call('openBulkRevokeRoleModal')
        ->set('bulkTargetRoleId', (string) $role1->id)
        ->call('confirmBulkRevokeRole')
        ->assertHasNoErrors();

    expect($role1->fresh()->hasPermissionTo($perm1))->toBeFalse()
        ->and($role1->fresh()->hasPermissionTo($perm2))->toBeFalse();

    Livewire::actingAs($superAdmin)
        ->test(Roles::class)
        ->set('search', 'custom_reviewer_')
        ->set('selectedRoleIds', [$role1->id, $role2->id])
        ->call('openBulkPermissionModal', 'grant')
        ->set('bulkPermissionId', (string) $perm1->id)
        ->call('confirmBulkPermission')
        ->assertHasNoErrors();

    expect($role1->fresh()->hasPermissionTo($perm1))->toBeTrue()
        ->and($role2->fresh()->hasPermissionTo($perm1))->toBeTrue();

    Livewire::actingAs($superAdmin)
        ->test(Roles::class)
        ->set('search', 'custom_reviewer_')
        ->set('selectedRoleIds', [$role1->id, $role2->id])
        ->call('openBulkPermissionModal', 'revoke')
        ->set('bulkPermissionId', (string) $perm1->id)
        ->call('confirmBulkPermission')
        ->assertHasNoErrors();

    expect($role1->fresh()->hasPermissionTo($perm1))->toBeFalse()
        ->and($role2->fresh()->hasPermissionTo($perm1))->toBeFalse();

    Livewire::actingAs($superAdmin)
        ->test(Roles::class)
        ->set('search', 'custom_reviewer_')
        ->set('selectedRoleIds', [$role1->id, $role2->id])
        ->call('exportSelectedRbacMatrix')
        ->assertFileDownloaded('rbac-matrix-selected.csv');
});

it('supports bulk approval/verification and rejection across the four remaining review queues', function (): void {
    $superAdmin = batchOneSuperAdmin();
    $student1 = batchOneUser('student');
    $student2 = batchOneUser('student');
    $term = AcademicTerm::active();

    // 1. AdvanceDutyQueue
    $duty1 = GratisHour::query()->create([
        'user_id' => $student1->id,
        'academic_term_id' => $term->id,
        'duty_date' => now()->toDateString(),
        'hours' => 2,
        'duty_type' => 'advance_duty',
        'description' => 'Event setup',
    ]);
    $duty2 = GratisHour::query()->create([
        'user_id' => $student2->id,
        'academic_term_id' => $term->id,
        'duty_date' => now()->toDateString(),
        'hours' => 3,
        'duty_type' => 'advance_duty',
        'description' => 'Stage support',
    ]);

    Livewire::actingAs($superAdmin)
        ->test(AdvanceDutyQueue::class)
        ->set('selectedItemIds', [$duty1->id, $duty2->id])
        ->call('openSimpleBulkApproveModal')
        ->assertSet('showSimpleBulkApproveModal', true)
        ->call('confirmSimpleBulkApprove')
        ->assertHasNoErrors();

    expect($duty1->fresh()->verified_at)->not->toBeNull()
        ->and($duty2->fresh()->verified_at)->not->toBeNull();

    // 2. CaregroupAttendanceQueue
    $cg1 = CaregroupAttendance::query()->create([
        'user_id' => $student1->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->toDateString(),
        'attended' => true,
    ]);
    $cg2 = CaregroupAttendance::query()->create([
        'user_id' => $student2->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->toDateString(),
        'attended' => true,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(CaregroupAttendanceQueue::class)
        ->set('selectedItemIds', [$cg1->id, $cg2->id])
        ->call('openSimpleBulkApproveModal')
        ->call('confirmSimpleBulkApprove')
        ->assertHasNoErrors();

    expect($cg1->fresh()->verified_at)->not->toBeNull()
        ->and($cg2->fresh()->verified_at)->not->toBeNull();

    // 3. FellowshipAttendanceQueue
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Friday Fellowship',
        'scheduled_date' => now()->toDateString(),
        'location' => 'Main Hall',
        'created_by' => $superAdmin->id,
    ]);
    $fa1 = FellowshipAttendance::query()->create([
        'user_id' => $student1->id,
        'academic_term_id' => $term->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
    ]);
    $fa2 = FellowshipAttendance::query()->create([
        'user_id' => $student2->id,
        'academic_term_id' => $term->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(FellowshipAttendanceQueue::class)
        ->set('selectedItemIds', [$fa1->id, $fa2->id])
        ->call('openSimpleBulkApproveModal')
        ->call('confirmSimpleBulkApprove')
        ->assertHasNoErrors();

    expect($fa1->fresh()->verified_at)->not->toBeNull()
        ->and($fa2->fresh()->verified_at)->not->toBeNull();

    // 4. GradeSlipQueue (bulk verify + bulk reject with reason validation)
    $gs1 = GradeSlipSubmission::query()->create([
        'user_id' => $student1->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/gs1.pdf',
        'status' => 'pending',
        'gwa' => 1.50,
    ]);
    $gs2 = GradeSlipSubmission::query()->create([
        'user_id' => $student2->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/gs2.pdf',
        'status' => 'pending',
        'gwa' => 1.75,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(GradeSlipQueue::class)
        ->set('selectedItemIds', [$gs1->id, $gs2->id])
        ->call('openSimpleBulkApproveModal')
        ->call('confirmSimpleBulkApprove')
        ->assertHasNoErrors();

    expect($gs1->fresh()->status)->toBe('verified')
        ->and($gs2->fresh()->status)->toBe('verified');

    $student3 = batchOneUser('student');
    $student4 = batchOneUser('student');

    $gs3 = GradeSlipSubmission::query()->create([
        'user_id' => $student3->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/gs3.pdf',
        'status' => 'pending',
        'gwa' => 2.50,
    ]);
    $gs4 = GradeSlipSubmission::query()->create([
        'user_id' => $student4->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/gs4.pdf',
        'status' => 'pending',
        'gwa' => 2.75,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(GradeSlipQueue::class)
        ->set('selectedItemIds', [$gs3->id, $gs4->id])
        ->call('openSimpleBulkRejectModal')
        ->set('bulkRejectionReason', 'x')
        ->call('proceedSimpleBulkReject')
        ->assertHasErrors(['bulkRejectionReason']);

    Livewire::actingAs($superAdmin)
        ->test(GradeSlipQueue::class)
        ->set('selectedItemIds', [$gs3->id, $gs4->id])
        ->set('bulkRejectionReason', 'Blurry grade slip image')
        ->call('proceedSimpleBulkReject')
        ->assertHasNoErrors();

    expect($gs3->fresh()->status)->toBe('rejected')
        ->and($gs3->fresh()->notes)->toBe('Blurry grade slip image')
        ->and($gs4->fresh()->status)->toBe('rejected')
        ->and($gs4->fresh()->notes)->toBe('Blurry grade slip image');
});
