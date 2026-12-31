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

test('academic year semester activates a valid inactive term through the confirmation modal', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    AcademicTerm::query()->update(['is_active' => false]);

    $term = AcademicTerm::query()->create([
        'academic_year_start' => 2098,
        'academic_year_end' => 2099,
        'semester' => '1st Semester',
        'starts_on' => today()->subDay(),
        'ends_on' => today()->addDay(),
        'is_active' => false,
    ]);

    Livewire::actingAs($superadmin)
        ->test(AcademicYearSemester::class)
        ->call('confirmActivateTerm', $term->id)
        ->assertSet('showActivateTermModal', true)
        ->assertSet('pendingActivateTermId', $term->id)
        ->call('proceedActivateTerm')
        ->assertSet('showActivateTermModal', false)
        ->assertHasNoErrors()
        ->assertDispatched(
            'toast',
            message: 'Active academic term switched to AY 2098-2099 · 1st Semester.',
            type: 'success',
        );

    expect((bool) $term->fresh()->is_active)->toBeTrue()
        ->and(AcademicTerm::query()->where('is_active', true)->count())->toBe(1);
});

test('academic year semester rejects activating an expired past term through the confirmation modal', function (): void {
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
        ->call('confirmActivateTerm', $pastTerm->id)
        ->assertSet('showActivateTermModal', true)
        ->call('proceedActivateTerm')
        ->assertSet('showActivateTermModal', false)
        ->assertHasNoErrors()
        ->assertDispatched(
            'toast',
            message: 'An expired academic term cannot be set as active. Extend its end date first.',
            type: 'warning',
        );

    expect((bool) $pastTerm->fresh()->is_active)->toBeFalse();
});

test('academic year semester marks expired inactive terms instead of offering set active', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    AcademicTerm::query()->update(['is_active' => false]);

    AcademicTerm::query()->create([
        'academic_year_start' => 2023,
        'academic_year_end' => 2024,
        'semester' => '2nd Semester',
        'starts_on' => '2023-01-01',
        'ends_on' => today()->subDay(),
        'is_active' => false,
    ]);

    Livewire::actingAs($superadmin)
        ->test(AcademicYearSemester::class)
        ->set('search', '2023')
        ->assertSee('Expired')
        ->assertDontSee('Set Active');
});
