<?php

use App\Livewire\AcademicYearSemester;
use App\Livewire\AttendanceTerminals;
use App\Livewire\Reports;
use App\Livewire\ReviewQueues\DevotionNotebookQueue;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\DevotionNotebook;
use App\Models\GratisHour;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('reports scopes compliance subqueries to selected academic term', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $activeTerm = AcademicTerm::active() ?? AcademicTerm::query()->firstOrFail();
    $otherTerm = AcademicTerm::query()->create([
        'academic_year_start' => 2024,
        'academic_year_end' => 2025,
        'semester' => '1st Semester',
        'starts_on' => '2024-08-01',
        'ends_on' => '2024-12-15',
        'is_active' => false,
    ]);

    $student = User::factory()->create(['name' => 'Scoped Scholar', 'status' => 'active']);
    $student->syncRoles(['student']);
    $student->academicTerms()->attach($activeTerm->id);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $otherTerm->id,
        'duty_date' => '2024-10-01',
        'hours' => 12,
    ]);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $activeTerm->id,
        'duty_date' => now()->toDateString(),
        'hours' => 3.5,
    ]);

    Livewire::actingAs($superadmin)
        ->test(Reports::class)
        ->set('termFilter', (string) $activeTerm->id)
        ->assertSee('Scoped Scholar')
        ->assertSee('3.5')
        ->assertDontSee('15.5');
});

test('attendance terminals grants gratis access using integer setting and revokes inactive delegates', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $dept = Department::query()->create(['name' => 'IT Dept', 'code' => 'ITD']);
    $employee = User::factory()->create([
        'status' => 'active',
        'department_id' => $dept->id,
    ]);
    $employee->syncRoles(['employee']);

    Livewire::actingAs($superadmin)
        ->test(AttendanceTerminals::class)
        ->call('grantGratisAccess', $employee->id);

    expect($employee->fresh()->hasDirectPermission('attendance.terminal.use'))->toBeTrue();

    $employee->update(['status' => 'inactive']);

    Livewire::actingAs($superadmin)
        ->test(AttendanceTerminals::class)
        ->call('revokeGratisAccess', $employee->id);

    expect($employee->fresh()->hasDirectPermission('attendance.terminal.use'))->toBeFalse();
});

test('devotion queue statusFilter returns approved submissions', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $term = AcademicTerm::active() ?? AcademicTerm::query()->firstOrFail();
    $student = User::factory()->create(['name' => 'Devotion Scholar', 'status' => 'active']);
    $student->syncRoles(['student']);

    DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'status' => 'approved',
    ]);

    Livewire::actingAs($superadmin)
        ->test(DevotionNotebookQueue::class)
        ->set('statusFilter', 'approved')
        ->assertSee('Devotion Scholar');
});

test('academic year semester rejects activating an expired past term', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $pastTerm = AcademicTerm::query()->create([
        'academic_year_start' => 2023,
        'academic_year_end' => 2024,
        'semester' => '1st Semester',
        'starts_on' => '2023-08-01',
        'ends_on' => '2023-12-15',
        'is_active' => false,
    ]);

    Livewire::actingAs($superadmin)
        ->test(AcademicYearSemester::class)
        ->call('setActiveTerm', $pastTerm->id)
        ->assertHasErrors(['term']);

    expect((bool) $pastTerm->fresh()->is_active)->toBeFalse();
});
