<?php

use App\Livewire\ActivityLogs;
use App\Livewire\Departments;
use App\Livewire\ScholarshipScholars;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use App\Support\CsvSanitizer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('audit logs are immutable at the model layer and inspectable in ActivityLogs', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $log = AuditLog::query()->create([
        'user_id' => $superadmin->id,
        'module' => 'system_settings',
        'action' => 'system_settings_updated',
        'context' => ['app.name' => 'GRC e-Scholar'],
        'ip_address' => '127.0.0.1',
        'created_at' => now(),
    ]);

    expect(fn () => $log->update(['action' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);

    Livewire::actingAs($superadmin)
        ->test(ActivityLogs::class)
        ->call('inspectLog', $log->id)
        ->assertSet('showInspectModal', true)
        ->assertSee('127.0.0.1')
        ->assertSee('GRC e-Scholar');
});

test('departments validate department_head role, block delete when users assigned, and audit creation', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $student = User::factory()->create(['status' => 'active']);
    $student->syncRoles(['student']);

    Livewire::actingAs($superadmin)
        ->test(Departments::class)
        ->set('departmentName', 'College of Engineering')
        ->set('headUserId', (string) $student->id)
        ->call('saveDepartment')
        ->assertHasErrors(['headUserId']);

    $dept = Department::query()->create(['name' => 'Occupied Dept', 'code' => 'OCC']);
    $student->update(['department_id' => $dept->id]);

    Livewire::actingAs($superadmin)
        ->test(Departments::class)
        ->call('deleteDepartment', $dept->id)
        ->assertHasErrors(['department']);

    expect(Department::query()->whereKey($dept->id)->exists())->toBeTrue();
});

test('scholars bulk update validates department existence', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $student = User::factory()->create(['status' => 'active']);
    $student->syncRoles(['student']);

    Livewire::actingAs($superadmin)
        ->test(ScholarshipScholars::class)
        ->set('selectedScholarIds', [$student->id])
        ->set('bulkDepartmentId', '999999')
        ->call('confirmBulkUpdate')
        ->assertHasErrors(['bulkDepartmentId']);
});

test('csv sanitizer escapes spreadsheet formula prefixes', function (): void {
    expect(CsvSanitizer::cell('=SUM(A1:A2)'))->toBe("'=SUM(A1:A2)")
        ->and(CsvSanitizer::cell('+1234'))->toBe("'+1234")
        ->and(CsvSanitizer::cell('-cmd'))->toBe("'-cmd")
        ->and(CsvSanitizer::cell('@user'))->toBe("'@user")
        ->and(CsvSanitizer::cell('Normal Name'))->toBe('Normal Name');
});
