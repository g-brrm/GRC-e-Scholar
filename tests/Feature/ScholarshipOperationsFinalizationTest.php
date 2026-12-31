<?php

use App\Livewire\AttendanceTerminal;
use App\Livewire\ScholarshipScholars;
use App\Livewire\Students;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\ImportSession;
use App\Models\User;
use App\Services\AttendanceOverrideService;
use App\Services\AttendanceTerminalService;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function finalizationStudent(array $attributes = []): User
{
    $student = User::factory()->create($attributes + [
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $student->assignRole('student');

    return $student->fresh();
}

function finalizationStaff(): User
{
    $staff = User::factory()->create([
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($staff, 'scholarship_head');

    return $staff->fresh();
}

function finalizationEmployee(): User
{
    $employee = User::factory()->create([
        'user_code' => 'EMP-001',
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $employee->assignRole('employee');

    return $employee->fresh();
}

test('scholar profile stores the workbook fields', function (): void {
    $student = finalizationStudent();

    $student->update([
        'course_program' => 'BSIT',
        'gender' => 'Female',
        'faction' => 'Blue',
        'scholarship_value' => '1',
        'duty_type' => 'Regular',
        'contact_no' => '09171234567',
        'address' => 'Manila',
        'church' => 'GRC',
        'fellowship' => 'Fellowship A',
        'caregroup' => 'Caregroup 1',
        'gratis' => '60',
    ]);

    expect($student->fresh()->only([
        'course_program',
        'gender',
        'faction',
        'scholarship_value',
        'duty_type',
        'contact_no',
        'address',
        'church',
        'fellowship',
        'caregroup',
        'gratis',
    ]))->toMatchArray([
        'course_program' => 'BSIT',
        'gender' => 'Female',
        'faction' => 'Blue',
        'scholarship_value' => '1',
        'duty_type' => 'Regular',
        'contact_no' => '09171234567',
        'address' => 'Manila',
        'church' => 'GRC',
        'fellowship' => 'Fellowship A',
        'caregroup' => 'Caregroup 1',
        'gratis' => '60',
    ]);
});

test('scholar module renders workbook columns and saves editable profile fields while preserving legacy gratis value', function (): void {
    $staff = finalizationStaff();

    $student = finalizationStudent([
        'user_code' => 'SCH-001',
        'first_name' => 'Juan',
        'last_name' => 'Santos',
        'gratis' => '60',
    ]);
    finalizationStudent([
        'user_code' => 'SCH-OPTIONS',
        'year_level' => '2nd',
        'course_program' => 'BSIT',
        'gender' => 'Female',
        'faction' => 'Blue',
        'scholarship_value' => '1',
        'scholarship_type' => 'GRC',
        'duty_type' => 'Regular',
        'church' => 'GRC',
    ]);

    $component = Livewire::actingAs($staff)
        ->test(ScholarshipScholars::class);

    foreach ([
        'Scholar',
        'Course',
        'Scholarship',
        'Status',
        'Actions',
    ] as $header) {
        $component->assertSee($header);
    }

    // The trimmed table keeps student ID, course, year level, and scholarship value
    // inside their parent cells; the remaining fields live in the scholar modal.
    $component
        ->assertSee('SCH-001')
        ->assertSee($student->name);

    $component
        ->call('openEditModal', $student->id)
        ->assertSet('studentId', 'SCH-001')
        ->set('studentId', 'SCH-002')
        ->set('firstName', 'Maria')
        ->set('middleName', 'C.')
        ->set('lastName', 'Dela Cruz')
        ->set('email', 'maria@example.test')
        ->set('yearLevel', '2nd')
        ->set('courseProgram', 'BSIT')
        ->set('gender', 'Female')
        ->set('faction', 'Blue')
        ->set('scholarshipValue', '1')
        ->set('scholarshipType', 'GRC')
        ->set('dutyType', 'Regular')
        ->set('contactNo', '09171234567')
        ->set('address', 'Manila')
        ->set('church', 'GRC')
        ->set('fellowship', 'Fellowship A')
        ->set('caregroup', 'Caregroup 1')
        ->set('status', 'active')
        ->call('saveScholar')
        ->assertHasNoErrors();

    expect($student->fresh()->only([
        'user_code',
        'name',
        'email',
        'year_level',
        'course_program',
        'gender',
        'faction',
        'scholarship_value',
        'scholarship_type',
        'duty_type',
        'contact_no',
        'address',
        'church',
        'fellowship',
        'caregroup',
        'gratis',
    ]))->toMatchArray([
        'user_code' => 'SCH-002',
        'name' => 'Maria C. Dela Cruz',
        'email' => 'maria@example.test',
        'year_level' => '2nd',
        'course_program' => 'BSIT',
        'gender' => 'Female',
        'faction' => 'Blue',
        'scholarship_value' => '1',
        'scholarship_type' => 'GRC',
        'duty_type' => 'Regular',
        'contact_no' => '09171234567',
        'address' => 'Manila',
        'church' => 'GRC',
        'fellowship' => 'Fellowship A',
        'caregroup' => 'Caregroup 1',
        'gratis' => '60',
    ]);
});

test('embedded student import polling refreshes the student component root without invoking an action', function (): void {
    $staff = finalizationStaff();

    $html = Livewire::actingAs($staff)
        ->test(ScholarshipScholars::class)
        ->html();

    expect($html)->toMatch(
        '/<div\b(?=[^>]*\bwire:name="students")(?=[^>]*\bwire:poll\.2s="\$refresh")[^>]*>/s'
    )->not->toContain('pollImportProgress');
});

test('student refresh synchronizes active import progress without a polling action', function (): void {
    $staff = finalizationStaff();
    $session = ImportSession::query()->create([
        'session_uuid' => fake()->uuid(),
        'user_id' => $staff->id,
        'role_name' => 'student',
        'original_filename' => 'students.xlsx',
        'total_rows' => 50,
        'total_chunks' => 2,
        'status' => 'processing',
    ]);

    $component = Livewire::actingAs($staff)
        ->test(Students::class)
        ->assertSet('activeImportSessionUuid', $session->session_uuid)
        ->assertSet('activeImportProcessedChunks', 0);

    $session->update([
        'processed_chunks' => 1,
        'created_count' => 25,
    ]);

    $component
        ->call('$refresh')
        ->assertSet('activeImportProcessedChunks', 1)
        ->assertSet('activeImportCreatedCount', 25);
});

test('scholar records keep existing student ids and reject duplicate emails', function (): void {
    $staff = finalizationStaff();
    $student = finalizationStudent([
        'user_code' => 'SCH-010',
        'email' => 'sch010@example.test',
    ]);
    $otherStudent = finalizationStudent(['email' => 'sch011@example.test']);

    Livewire::actingAs($staff)
        ->test(ScholarshipScholars::class)
        ->call('openEditModal', $student->id)
        ->set('studentId', '')
        ->call('saveScholar')
        ->assertHasErrors('studentId');

    Livewire::actingAs($staff)
        ->test(ScholarshipScholars::class)
        ->call('openEditModal', $student->id)
        ->set('email', $otherStudent->email)
        ->call('saveScholar')
        ->assertHasErrors('email');

    expect($student->fresh()->user_code)->toBe('SCH-010')
        ->and($student->fresh()->email)->toBe('sch010@example.test');
});

test('scholar staff can create and update a daily attendance override', function (): void {
    $staff = finalizationStaff();
    $student = finalizationStudent(['user_code' => 'SCH-003']);

    $service = app(AttendanceOverrideService::class);
    $service->save($student, $staff, [
        'log_date' => '2026-11-08',
        'time_in' => '08:30',
        'reason' => 'Scanner unavailable at department station',
    ]);
    $service->save($student, $staff, [
        'log_date' => '2026-11-08',
        'time_in' => '08:45',
        'time_out' => '17:00',
        'reason' => 'Corrected after attendance review',
    ]);

    $log = AttendanceLog::query()->where('user_id', $student->id)->first();

    expect(AttendanceLog::query()->where('user_id', $student->id)->count())->toBe(1)
        ->and($log)->not->toBeNull()
        ->and($log->method)->toBe(AttendanceLog::METHOD_MANUAL_OVERRIDE)
        ->and($log->recorded_by)->toBe($staff->id)
        ->and($log->override_reason)->toBe('Corrected after attendance review')
        ->and($log->time_in?->setTimezone('Asia/Manila')->format('H:i'))->toBe('08:45')
        ->and($log->time_out?->setTimezone('Asia/Manila')->format('H:i'))->toBe('17:00');

    expect(AuditLog::query()
        ->where('action', 'attendance_overridden')
        ->where('target_id', $log->id)
        ->exists())->toBeTrue();
});

test('attendance override requires a reason', function (): void {
    $staff = finalizationStaff();
    $student = finalizationStudent(['user_code' => 'SCH-004']);

    expect(fn (): AttendanceLog => app(AttendanceOverrideService::class)->save($student, $staff, [
        'log_date' => '2026-11-08',
        'time_in' => '08:30',
    ]))->toThrow(ValidationException::class);
});

test('attendance override fails without an active academic term', function (): void {
    $staff = finalizationStaff();
    $student = finalizationStudent(['user_code' => 'SCH-005']);
    AcademicTerm::query()->update(['is_active' => false]);

    expect(fn (): AttendanceLog => app(AttendanceOverrideService::class)->save($student, $staff, [
        'log_date' => '2026-11-08',
        'time_in' => '08:30',
        'reason' => 'Scanner unavailable',
    ]))->toThrow(RuntimeException::class, 'No active academic term.');

    expect(AttendanceLog::query()->where('user_id', $student->id)->count())->toBe(0);
});

test('scholar records can submit an attendance correction', function (): void {
    $staff = finalizationStaff();
    $student = finalizationStudent(['user_code' => 'SCH-006']);

    Livewire::actingAs($staff)
        ->test(ScholarshipScholars::class)
        ->call('openAttendanceOverrideModal', $student->id)
        ->set('overrideLogDate', '2026-11-08')
        ->set('overrideTimeIn', '08:30')
        ->set('overrideReason', 'Department scanner was unavailable')
        ->call('saveAttendanceOverride')
        ->assertHasNoErrors();

    expect(AttendanceLog::query()
        ->where('user_id', $student->id)
        ->where('method', AttendanceLog::METHOD_MANUAL_OVERRIDE)
        ->exists())->toBeTrue();
});

test('attendance correction loads the selected date values', function (): void {
    $staff = finalizationStaff();
    $student = finalizationStudent(['user_code' => 'SCH-012']);

    app(AttendanceOverrideService::class)->save($student, $staff, [
        'log_date' => '2026-11-08',
        'time_in' => '08:30',
        'time_out' => '17:00',
        'reason' => 'Scanner unavailable',
    ]);

    Livewire::actingAs($staff)
        ->test(ScholarshipScholars::class)
        ->call('openAttendanceOverrideModal', $student->id)
        ->set('overrideLogDate', '2026-11-08')
        ->assertSet('overrideTimeIn', '08:30')
        ->assertSet('overrideTimeOut', '17:00');
});

test('fallback attendance station accepts students only and keeps the general terminal open', function (): void {
    $staff = finalizationStaff();
    $student = finalizationStudent(['user_code' => 'SCH-007']);
    $employee = finalizationEmployee();

    $this->actingAs($staff)
        ->get(route('scholarship.attendance.station'))
        ->assertOk()
        ->assertSee('Scholarship Attendance Station')
        ->assertSee('Student ID')
        ->assertDontSee('Camera Source')
        ->assertDontSee('Scan Student or Employee ID');

    app(AttendanceTerminalService::class)->recordByEntry($student->user_code, $staff->id, true);

    expect(fn (): array => app(AttendanceTerminalService::class)->recordByEntry($employee->user_code, $staff->id, true))
        ->toThrow(RuntimeException::class, 'Only student accounts can use the scholarship attendance station.');

    Livewire::actingAs($staff)
        ->test(AttendanceTerminal::class)
        ->set('userCode', $employee->user_code)
        ->call('processEntry')
        ->assertHasNoErrors()
        ->assertSet('lookup.action', 'TIME IN');

    expect(AttendanceLog::query()->where('user_id', $employee->id)->exists())->toBeTrue();
});

test('attendance station mode cannot be changed by a client update', function (): void {
    $staff = finalizationStaff();

    expect(fn (): mixed => Livewire::actingAs($staff)
        ->test(AttendanceTerminal::class)
        ->set('manualOnly', true))
        ->toThrow(Exception::class, 'Cannot update locked property: [manualOnly]');
});

test('fallback station rejects ambiguous normalized student ids', function (): void {
    $staff = finalizationStaff();
    finalizationStudent(['user_code' => 'SCH-013']);
    finalizationStudent(['user_code' => 'SCH013']);

    expect(fn (): array => app(AttendanceTerminalService::class)->recordByEntry('SCH 013', $staff->id, true))
        ->toThrow(RuntimeException::class, 'User code not found.');

    expect(AttendanceLog::query()->count())->toBe(0);
});

test('scholarship heads see the current operations menu without technical administration', function (): void {
    $labels = collect(app(NavigationService::class)->menuFor(finalizationStaff()))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label')
        ->all();

    expect($labels)->toBe([
        'Dashboard',
        'Scholars',
        'Teams',
        'Staff & Employees',
        'Attendance Terminals',
        'Attendance Logs',
        'Gratis Duty',
        'Fellowship',
        'Cell Leader Requests',
        'Devotion',
        'Community Service',
        'Updating',
        'Renewal',
        'Vouchers',
        'Departments',
        'Academic Year & Semester',
        'Reports & Exports',
    ]);
});
