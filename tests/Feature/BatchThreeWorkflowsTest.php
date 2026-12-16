<?php

use App\Livewire\AttendanceLogs;
use App\Livewire\DutySchedules;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\GratisHour;
use App\Models\User;
use App\Services\DutyScheduleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('attendance logs can be corrected and voided with mandatory reason and audit log', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $student = User::factory()->create(['status' => 'active']);
    $student->syncRoles(['student']);

    $term = AcademicTerm::active() ?? AcademicTerm::query()->firstOrFail();

    $log = AttendanceLog::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'log_date' => now()->toDateString(),
        'time_in' => now()->subHours(2),
        'time_out' => null,
        'status' => 'on_time',
        'method' => 'qr',
    ]);

    Livewire::actingAs($superadmin)
        ->test(AttendanceLogs::class)
        ->call('openEditLogModal', $log->id)
        ->set('editTimeIn', '08:00')
        ->set('editTimeOut', '12:00')
        ->set('editStatus', 'completed')
        ->set('editReason', 'Scanner offline during timeout')
        ->call('saveLogCorrection');

    expect($log->fresh()->status)->toBe('completed')
        ->and($log->fresh()->time_out)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'attendance_log_corrected')->where('target_id', $log->id)->exists())->toBeTrue();

    Livewire::actingAs($superadmin)
        ->test(AttendanceLogs::class)
        ->call('confirmVoidLog', $log->id)
        ->set('voidReason', 'Duplicate scan entry')
        ->call('proceedVoidLog');

    expect(AttendanceLog::query()->whereKey($log->id)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'attendance_log_voided')->where('target_id', $log->id)->exists())->toBeTrue();
});

test('duty schedule service rejects overlapping shifts for the same scholar across supervisors', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $dept = Department::query()->create(['name' => 'Library', 'code' => 'LIB']);
    $term = AcademicTerm::active() ?? AcademicTerm::query()->firstOrFail();

    $emp1 = User::factory()->create(['status' => 'active', 'department_id' => $dept->id]);
    $emp1->syncRoles(['employee']);

    $emp2 = User::factory()->create(['status' => 'active', 'department_id' => $dept->id]);
    $emp2->syncRoles(['employee']);

    $student = User::factory()->create(['status' => 'active', 'department_id' => $dept->id]);
    $student->syncRoles(['student']);
    $student->academicTerms()->attach($term->id);

    $service = app(DutyScheduleService::class);
    $start = now()->addDay()->setTime(9, 0);
    $end = now()->addDay()->setTime(11, 0);

    $service->create($emp1, $student, [
        'academic_term_id' => $term->id,
        'starts_at' => $start->toDateTimeString(),
        'ends_at' => $end->toDateTimeString(),
    ], $superadmin);

    expect(fn () => $service->create($emp2, $student, [
        'academic_term_id' => $term->id,
        'starts_at' => $start->copy()->addMinutes(30)->toDateTimeString(),
        'ends_at' => $end->copy()->addMinutes(30)->toDateTimeString(),
    ], $superadmin))->toThrow(ValidationException::class);
});

test('gratis duty advance approval and verification record audit logs', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $term = AcademicTerm::active() ?? AcademicTerm::query()->firstOrFail();
    $student = User::factory()->create(['status' => 'active']);
    $student->syncRoles(['student']);

    $entry = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_date' => now()->toDateString(),
        'duty_type' => 'advance_duty',
        'hours' => 4,
    ]);

    Livewire::actingAs($superadmin)
        ->test(DutySchedules::class)
        ->call('approveAdvanceDuty', $entry->id);

    expect($entry->fresh()->verified_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'advance_duty_approved')->where('target_id', $entry->id)->exists())->toBeTrue();
});
