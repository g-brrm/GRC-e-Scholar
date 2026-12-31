<?php

use App\Livewire\DutySchedules;
use App\Livewire\StudentDashboard;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\EmployeeDutySchedule;
use App\Models\GratisHour;
use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function dutySchedulesUiUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes + [
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('employees can publish schedules using their User Management department', function (): void {
    $department = Department::query()->create([
        'name' => 'Scholarship Duty',
        'code' => 'SCH-DUTY',
    ]);
    $employee = dutySchedulesUiUser('employee', ['department_id' => $department->id]);
    $student = dutySchedulesUiUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $shiftStart = now()->addDay()->setTime(9, 0);
    $shiftEnd = $shiftStart->copy()->setTime(12, 0);

    Livewire::actingAs($employee)
        ->test(DutySchedules::class)
        ->set('academicTermId', (string) $term->id)
        ->set('studentId', (string) $student->id)
        ->set('employeeId', (string) $employee->id)
        ->set('startsAt', $shiftStart->format('Y-m-d\TH:i'))
        ->set('endsAt', $shiftEnd->format('Y-m-d\TH:i'))
        ->set('notes', 'Morning scholarship duty')
        ->call('save')
        ->assertHasNoErrors();

    $schedule = EmployeeDutySchedule::query()->firstOrFail();

    Livewire::actingAs($student)
        ->test(StudentDashboard::class)
        ->assertSee('Morning scholarship duty');

    expect($schedule->department_id)->toBe($department->id)
        ->and($schedule->status)->toBe('scheduled');
});

test('superadmins can access the Gratis Duty planning module', function (): void {
    $superAdmin = dutySchedulesUiUser('superadmin');

    $this->actingAs($superAdmin)
        ->get(route('duty-schedules'))
        ->assertOk()
        ->assertSee('Gratis Duty');

    Livewire::actingAs($superAdmin)
        ->test(DutySchedules::class)
        ->assertStatus(200);
});

test('duty track required fields are validated against their modal bindings', function (): void {
    $superAdmin = dutySchedulesUiUser('superadmin');
    $student = dutySchedulesUiUser('student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $component = Livewire::actingAs($superAdmin)
        ->test(DutySchedules::class)
        ->set('filterTermId', (string) $term->id)
        ->call('openTrackModal', $student->id)
        ->set('trackDutyType', 'regular_duty')
        ->set('trackBatchId', '')
        ->call('saveTrack')
        ->assertHasErrors(['trackBatchId' => 'required']);

    $component
        ->set('trackDutyType', 'advance_duty')
        ->set('trackPaperReference', '')
        ->call('saveTrack')
        ->assertHasErrors(['trackPaperReference' => 'required']);
});

test('advance duty requests render inline inside the unified Gratis Duty table', function (): void {
    $superAdmin = dutySchedulesUiUser('superadmin');
    $department = Department::query()->create(['name' => 'Unified Duty', 'code' => 'UNI-DUTY']);
    $student = dutySchedulesUiUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $advanceEntry = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'hours' => 4,
        'duty_type' => 'advance_duty',
        'description' => 'Weekend advance shift',
    ]);

    $menuRoutes = collect(app(NavigationService::class)->menuFor($superAdmin))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('route');

    expect($menuRoutes)->toContain('duty-schedules')
        ->and($menuRoutes)->not->toContain('admin.queues.advance-duty');

    $this->actingAs($superAdmin)
        ->followingRedirects()
        ->get(route('admin.queues.advance-duty'))
        ->assertOk()
        ->assertSee('Gratis Duty')
        ->assertSee($student->name);

    Livewire::actingAs($superAdmin)
        ->test(DutySchedules::class)
        ->assertStatus(200)
        ->assertSee($student->name)
        ->assertSee('4.0h pending')
        ->assertDontSee('href="#advance-duty-requests"', false)
        ->call('approveAdvanceDuty', $advanceEntry->id)
        ->assertHasNoErrors();

    expect($advanceEntry->fresh()->verified_at)->not->toBeNull();
});

test('duty schedule cancel action renders without a duplicate department assignment panel', function (): void {
    $head = dutySchedulesUiUser('scholarship_head');
    $department = Department::query()->create(['name' => 'Menu Duty', 'code' => 'MENU-DUTY']);
    $employee = dutySchedulesUiUser('employee');
    $student = dutySchedulesUiUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();

    $schedule = EmployeeDutySchedule::query()->create([
        'employee_id' => $employee->id,
        'student_id' => $student->id,
        'department_id' => $department->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addDay()->setTime(9, 0),
        'ends_at' => now()->addDay()->setTime(12, 0),
        'status' => 'scheduled',
        'created_by' => $head->id,
    ]);

    Livewire::actingAs($head)
        ->test(DutySchedules::class)
        ->assertSee('Actions')
        ->assertSee('View')
        ->assertSee('Edit')
        ->assertSee('Cancel')
        ->assertDontSee('Active department assignments')
        ->assertDontSee('Revoke')
        ->assertSee('wire:click="openViewModal('.$schedule->id.')"', false)
        ->assertSee('wire:click="openEditModal('.$schedule->id.')"', false)
        ->assertSee('wire:click="confirmCancelSchedule('.$schedule->id.')"', false)
        ->assertSee('data-flux-menu-item', false);
});

test('cancelled duty shifts can be viewed but cannot be edited or cancelled again', function (): void {
    $superAdmin = dutySchedulesUiUser('superadmin');
    $department = Department::query()->create(['name' => 'Cancelled Duty', 'code' => 'CANCEL-DUTY']);
    $employee = dutySchedulesUiUser('employee', ['department_id' => $department->id]);
    $student = dutySchedulesUiUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $schedule = EmployeeDutySchedule::query()->create([
        'employee_id' => $employee->id,
        'student_id' => $student->id,
        'department_id' => $department->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addDay()->setTime(9, 0),
        'ends_at' => now()->addDay()->setTime(12, 0),
        'status' => 'cancelled',
        'created_by' => $superAdmin->id,
        'cancelled_by' => $superAdmin->id,
        'cancelled_at' => now(),
    ]);

    Livewire::actingAs($superAdmin)
        ->test(DutySchedules::class)
        ->assertSee('View')
        ->assertDontSee('Edit')
        ->assertSee('wire:click="openViewModal('.$schedule->id.')"', false)
        ->assertDontSee('wire:click="openEditModal('.$schedule->id.')"', false)
        ->assertDontSee('wire:click="cancelSchedule('.$schedule->id.')"', false);
});

test('employees can view and cancel their planned shifts but cannot edit them', function (): void {
    $department = Department::query()->create(['name' => 'Employee Duty', 'code' => 'EMP-DUTY']);
    $employee = dutySchedulesUiUser('employee', ['department_id' => $department->id]);
    $student = dutySchedulesUiUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $schedule = EmployeeDutySchedule::query()->create([
        'employee_id' => $employee->id,
        'student_id' => $student->id,
        'department_id' => $department->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addDay()->setTime(9, 0),
        'ends_at' => now()->addDay()->setTime(12, 0),
        'status' => 'scheduled',
        'created_by' => $employee->id,
    ]);

    Livewire::actingAs($employee)
        ->test(DutySchedules::class)
        ->assertSee('wire:click="openViewModal('.$schedule->id.')"', false)
        ->assertDontSee('wire:click="openEditModal('.$schedule->id.')"', false)
        ->assertSee('wire:click="confirmCancelSchedule('.$schedule->id.')"', false)
        ->call('openEditModal', $schedule->id)
        ->assertForbidden();
});

test('superadmins can view and update a planned duty shift from its row actions', function (): void {
    $superAdmin = dutySchedulesUiUser('superadmin');
    $department = Department::query()->create(['name' => 'Editable Duty', 'code' => 'EDIT-DUTY']);
    $employee = dutySchedulesUiUser('employee', ['department_id' => $department->id]);
    $student = dutySchedulesUiUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $startsAt = now()->addDays(2)->setTime(9, 0)->seconds(0);
    $schedule = EmployeeDutySchedule::query()->create([
        'employee_id' => $employee->id,
        'student_id' => $student->id,
        'department_id' => $department->id,
        'academic_term_id' => $term->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addHours(3),
        'status' => 'scheduled',
        'notes' => 'Original shift note',
        'created_by' => $superAdmin->id,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(DutySchedules::class)
        ->call('openViewModal', $schedule->id)
        ->assertSet('showDetailsModal', true)
        ->assertSee($student->name)
        ->assertSee('Original shift note')
        ->call('closeDetailsModal')
        ->call('openEditModal', $schedule->id)
        ->assertSet('showModal', true)
        ->assertSet('editingScheduleId', $schedule->id)
        ->assertSet('startsAt', $startsAt->copy()->setTimezone('Asia/Manila')->format('Y-m-d\\TH:i'))
        ->set('notes', 'Updated shift note')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('editingScheduleId', null);

    expect($schedule->fresh()->notes)->toBe('Updated shift note')
        ->and($schedule->fresh()->status)->toBe('scheduled');
});

test('students cannot open the duty scheduling management screen', function (): void {
    $student = dutySchedulesUiUser('student');

    $this->actingAs($student)
        ->get(route('duty-schedules'))
        ->assertForbidden();
});

test('row action cell keeps approve, verify, and add shift inside the dropdown menu', function (): void {
    $superAdmin = dutySchedulesUiUser('superadmin');
    $department = Department::query()->create(['name' => 'Quick Actions', 'code' => 'QUICK-ACT']);
    $employee = dutySchedulesUiUser('employee', ['department_id' => $department->id]);
    $student = dutySchedulesUiUser('student', ['department_id' => $department->id]);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $advanceEntry = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'hours' => 3,
        'duty_type' => 'advance_duty',
        'description' => 'Pending advance duty',
    ]);

    $regularEntry = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'hours' => 2,
        'duty_type' => 'regular',
        'description' => 'Pending regular gratis hour',
    ]);

    $schedule = EmployeeDutySchedule::query()->create([
        'employee_id' => $employee->id,
        'student_id' => $student->id,
        'department_id' => $department->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addDay()->setTime(9, 0),
        'ends_at' => now()->addDay()->setTime(12, 0),
        'status' => 'scheduled',
        'created_by' => $superAdmin->id,
    ]);

    $component = Livewire::actingAs($superAdmin)->test(DutySchedules::class);
    $html = $component->html();

    // Extract the actions cell for this row and split before the dropdown menu
    $actionsPos = strpos($html, 'data-col="actions"');
    expect($actionsPos)->not->toBeFalse();

    $actionsCell = substr($html, $actionsPos);
    $menuPos = strpos($actionsCell, 'data-flux-menu');
    expect($menuPos)->not->toBeFalse();

    $beforeMenu = substr($actionsCell, 0, $menuPos);
    $insideMenu = substr($actionsCell, $menuPos);

    expect($beforeMenu)
        ->toContain('Actions')
        ->not->toContain('wire:click="approveAdvanceDuty('.$advanceEntry->id.')"')
        ->not->toContain('Approve')
        ->not->toContain('wire:click="verifyGratisHour('.$regularEntry->id.')"')
        ->not->toContain('Verify')
        ->not->toContain('wire:click="openCreateShiftForStudent('.$student->id.')"')
        ->not->toContain('Add Shift');

    expect($insideMenu)
        ->toContain('data-flux-menu-item')
        ->toContain('wire:click="openScholarDrawer('.$student->id.')"')
        ->toContain('wire:click="openCreateShiftForStudent('.$student->id.')"')
        ->toContain('Add shift')
        ->toContain('wire:click="openTrackModal('.$student->id.')"')
        ->toContain('wire:click="approveAdvanceDuty('.$advanceEntry->id.')"')
        ->toContain('Approve advance duty')
        ->toContain('wire:click="confirmRejectAdvanceDuty('.$advanceEntry->id.')"')
        ->toContain('wire:click="verifyGratisHour('.$regularEntry->id.')"')
        ->toContain('Verify hours')
        ->toContain('wire:click="openViewModal('.$schedule->id.')"')
        ->toContain('wire:click="openEditModal('.$schedule->id.')"')
        ->toContain('wire:click="confirmCancelSchedule('.$schedule->id.')"');
});
