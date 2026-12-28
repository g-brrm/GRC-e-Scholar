<?php

use App\Livewire\Reports;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('superadmin can view department breakdown and exports are audit logged', function (): void {
    $dept = Department::query()->create(['name' => 'College of Computer Studies', 'code' => 'CCS']);
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $scholar = User::factory()->create([
        'status' => 'active',
        'department_id' => $dept->id,
    ]);
    $scholar->syncRoles(['student']);

    Livewire::actingAs($superadmin)
        ->test(Reports::class)
        ->assertSee('Scholarship Reports')
        ->assertSee('Overall Compliance Rate')
        ->assertSee('Avg Review Turnaround')
        ->assertSee('Overdue Reviews')
        ->assertSee('Voucher Redemption Rate')
        ->set('termFilter', 'all')
        ->call('selectTab', 'department_breakdown')
        ->assertSee('College of Computer Studies')
        ->set('perPage', 25)
        ->assertSet('perPage', 25)
        ->call('exportCsv')
        ->assertFileDownloaded();

    $log = AuditLog::query()
        ->where('module', 'reports')
        ->where('action', 'reports.exported')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($superadmin->id)
        ->and($log->context['format'] ?? null)->toBe('csv')
        ->and($log->context['tab'] ?? null)->toBe('department_breakdown');
});

test('department head is auto-scoped to gratis duty scholars assigned to their department in reports', function (): void {
    $deptA = Department::query()->create(['name' => 'Department Alpha', 'code' => 'D-ALPHA']);
    $deptB = Department::query()->create(['name' => 'Department Beta', 'code' => 'D-BETA']);
    $term = \App\Models\AcademicTerm::query()->firstOrCreate(
        [
            'academic_year_start' => 2026,
            'academic_year_end' => 2027,
            'semester' => '1st Semester',
        ],
        ['is_active' => true],
    );

    $deptHead = User::factory()->create([
        'status' => 'active',
        'department_id' => $deptA->id,
    ]);
    $deptHead->syncRoles(['department_head']);

    $scholarA = User::factory()->create(['name' => 'Alpha Scholar', 'status' => 'active', 'department_id' => $deptB->id]);
    $scholarA->syncRoles(['student']);

    $scholarB = User::factory()->create(['name' => 'Beta Scholar', 'status' => 'active', 'department_id' => $deptA->id]);
    $scholarB->syncRoles(['student']);

    \App\Models\EmployeeDutySchedule::query()->create([
        'employee_id' => $deptHead->id,
        'student_id' => $scholarA->id,
        'department_id' => $deptA->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addHour(),
        'ends_at' => now()->addHours(3),
        'status' => 'scheduled',
        'created_by' => $deptHead->id,
    ]);

    \App\Models\EmployeeDutySchedule::query()->create([
        'employee_id' => $deptHead->id,
        'student_id' => $scholarB->id,
        'department_id' => $deptB->id,
        'academic_term_id' => $term->id,
        'starts_at' => now()->addHour(),
        'ends_at' => now()->addHours(3),
        'status' => 'scheduled',
        'created_by' => $deptHead->id,
    ]);

    Livewire::actingAs($deptHead)
        ->test(Reports::class)
        ->set('termFilter', 'all')
        ->set('departmentFilter', (string) $deptB->id)
        ->assertSee('Alpha Scholar')
        ->assertDontSee('Beta Scholar')
        ->assertDontSee('Renewal Approval Rate')
        ->assertDontSee('Vouchers Generated')
        ->assertDontSee('Devotion Notebook');
});
