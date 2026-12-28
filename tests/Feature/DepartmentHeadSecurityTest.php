<?php

use App\Livewire\AttendanceLogs;
use App\Livewire\AttendanceTerminals;
use App\Livewire\DepartmentHeadDashboard;
use App\Livewire\DutySchedules;
use App\Livewire\Reports;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\EmployeeDutySchedule;
use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('removes terminal delegation permission from department_head and redirects them directly to the scan terminal', function (): void {
    $dept = Department::query()->create(['name' => 'Alpha Office', 'code' => 'ALPHA']);

    $head = User::factory()->create([
        'name' => 'Head Alpha',
        'department_id' => $dept->id,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $head->assignRole('department_head');

    $departmentHeadRole = Role::findByName('department_head', 'web');
    expect($departmentHeadRole->hasPermissionTo('attendance.terminal.assign.department'))->toBeFalse();

    $this->actingAs($head);

    Livewire::test(AttendanceTerminals::class)
        ->assertRedirect(route('attendance-terminal'));

    $navLabels = collect(app(NavigationService::class)->menuFor($head))
        ->flatMap(fn (array $group): array => $group['items'] ?? [])
        ->pluck('route', 'label')
        ->all();

    expect($navLabels)->toBe([
        'Dashboard' => 'dashboard',
        'Scan Terminal' => 'attendance-terminal',
        'Gratis Duty' => 'duty-schedules',
        'Duty Logs' => 'attendance-logs',
        'Reports & Exports' => 'admin.reports',
    ]);
});

it('blocks self-revoking gratis terminal access even when an actor has delegation permission', function (): void {
    $dept = Department::query()->create(['name' => 'Alpha Office', 'code' => 'ALPHA']);

    $head = User::factory()->create([
        'name' => 'Head Alpha',
        'department_id' => $dept->id,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $head->assignRole('department_head');
    $head->givePermissionTo(['attendance.terminal.assign.department', 'attendance.terminal.use']);

    $this->actingAs($head);

    Livewire::test(AttendanceTerminals::class)
        ->call('confirmRevokeGratisAccess', $head->id, $head->name)
        ->assertForbidden();

    Livewire::test(AttendanceTerminals::class)
        ->call('revokeGratisAccess', $head->id)
        ->assertForbidden();

    expect($head->fresh()->hasDirectPermission('attendance.terminal.use'))->toBeTrue();
});

it('scopes department_head in Reports and forbids managing duty track assignments', function (): void {
    $dept = Department::query()->create(['name' => 'Alpha Office', 'code' => 'ALPHA']);
    $otherDept = Department::query()->create(['name' => 'Beta Office', 'code' => 'BETA']);
    $term = AcademicTerm::query()->firstOrCreate(
        [
            'academic_year_start' => 2026,
            'academic_year_end' => 2027,
            'semester' => '1st Semester',
        ],
        ['is_active' => true],
    );

    $head = User::factory()->create([
        'name' => 'Head Alpha',
        'department_id' => $dept->id,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $head->assignRole('department_head');

    $scholar = User::factory()->create([
        'name' => 'Duty Scholar',
        'department_id' => $dept->id,
        'status' => 'active',
    ]);
    $scholar->assignRole('student');

    $otherScholar = User::factory()->create([
        'name' => 'Other Dept Scholar',
        'department_id' => $otherDept->id,
        'status' => 'active',
    ]);
    $otherScholar->assignRole('student');

    EmployeeDutySchedule::query()->create([
        'employee_id' => $head->id,
        'student_id' => $scholar->id,
        'department_id' => $dept->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addHour(),
        'ends_at' => now()->addHours(3),
        'status' => 'scheduled',
        'created_by' => $head->id,
    ]);

    $this->actingAs($head);

    Livewire::test(Reports::class)
        ->assertOk()
        ->set('termFilter', 'all')
        ->set('departmentFilter', (string) $otherDept->id)
        ->assertSee('Duty Scholar')
        ->assertDontSee('Other Dept Scholar');

    Livewire::test(DutySchedules::class)
        ->call('openTrackModal', $scholar->id)
        ->assertForbidden();

    Livewire::test(DutySchedules::class)
        ->set('trackStudentId', $scholar->id)
        ->call('saveTrack')
        ->assertForbidden();
});

it('scopes DepartmentHeadDashboard and AttendanceLogs to duty schedules in the department and fails closed when unassigned', function (): void {
    $deptA = Department::query()->create(['name' => 'Alpha Office', 'code' => 'ALPHA']);
    $deptB = Department::query()->create(['name' => 'Beta Office', 'code' => 'BETA']);
    $term = AcademicTerm::query()->firstOrCreate(
        [
            'academic_year_start' => 2026,
            'academic_year_end' => 2027,
            'semester' => '1st Semester',
        ],
        ['is_active' => true],
    );

    $headA = User::factory()->create([
        'name' => 'Head Alpha',
        'department_id' => $deptA->id,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $headA->assignRole('department_head');

    $orphanHead = User::factory()->create([
        'name' => 'Orphan Head',
        'department_id' => null,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $orphanHead->assignRole('department_head');

    $scholarA = User::factory()->create([
        'name' => 'Alpha Duty Scholar',
        'department_id' => $deptB->id, // Different academic dept, but on duty in Dept A!
        'status' => 'active',
    ]);
    $scholarA->assignRole('student');

    $scholarB = User::factory()->create([
        'name' => 'Beta Duty Scholar',
        'department_id' => $deptA->id, // Same academic dept as Head A, but on duty in Dept B!
        'status' => 'active',
    ]);
    $scholarB->assignRole('student');

    EmployeeDutySchedule::query()->create([
        'employee_id' => $headA->id,
        'student_id' => $scholarA->id,
        'department_id' => $deptA->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addMinutes(30),
        'ends_at' => now()->addHours(2),
        'status' => 'scheduled',
        'created_by' => $headA->id,
    ]);

    EmployeeDutySchedule::query()->create([
        'employee_id' => $headA->id,
        'student_id' => $scholarB->id,
        'department_id' => $deptB->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addMinutes(30),
        'ends_at' => now()->addHours(2),
        'status' => 'scheduled',
        'created_by' => $headA->id,
    ]);

    AttendanceLog::query()->create([
        'user_id' => $scholarA->id,
        'academic_term_id' => $term->id,
        'recorded_by' => $headA->id,
        'log_date' => now()->toDateString(),
        'time_in' => now()->subMinutes(10),
        'status' => 'on_time',
    ]);

    AttendanceLog::query()->create([
        'user_id' => $scholarB->id,
        'academic_term_id' => $term->id,
        'recorded_by' => $headA->id,
        'log_date' => now()->toDateString(),
        'time_in' => now()->subMinutes(10),
        'status' => 'on_time',
    ]);

    $this->actingAs($headA);

    Livewire::test(DepartmentHeadDashboard::class)
        ->assertOk()
        ->assertSee('Alpha Duty Scholar')
        ->assertDontSee('Beta Duty Scholar')
        ->assertSee('Open Scan Terminal');

    Livewire::test(AttendanceLogs::class)
        ->assertOk()
        ->assertSee('Alpha Duty Scholar')
        ->assertDontSee('Beta Duty Scholar');

    $this->actingAs($orphanHead);

    Livewire::test(DepartmentHeadDashboard::class)
        ->assertOk()
        ->assertSee('No department assigned')
        ->assertDontSee('Alpha Duty Scholar');

    Livewire::test(AttendanceLogs::class)
        ->assertOk()
        ->assertDontSee('Alpha Duty Scholar')
        ->assertDontSee('Beta Duty Scholar');
});

it('grants audit.logs.view to superadmin but not admin', function (): void {
    $superadminRole = Role::findByName('superadmin', 'web');
    $adminRole = Role::findByName('admin', 'web');

    expect($superadminRole->hasPermissionTo('audit.logs.view'))->toBeTrue();
    expect($adminRole->hasPermissionTo('audit.logs.view'))->toBeFalse();
});
