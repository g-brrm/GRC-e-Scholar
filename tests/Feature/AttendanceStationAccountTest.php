<?php

use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\User;
use App\Services\AttendanceTerminalService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function attendanceStationAccount(?Department $department, string $code = 'GRC1226-901'): User
{
    $station = User::factory()->create([
        'user_code' => $code,
        'department_id' => $department?->id,
        'onboarding_completed_at' => now(),
    ]);
    $station->assignRole('attendance_station');

    return $station->fresh();
}

function attendanceStationStudent(Department $department, string $code): User
{
    $student = User::factory()->create([
        'user_code' => $code,
        'department_id' => $department->id,
        'onboarding_completed_at' => now(),
    ]);
    $student->assignRole('student');

    return $student->fresh();
}

test('attendance station accounts are redirected to a top-nav-only station shell', function (): void {
    $station = attendanceStationAccount(null);

    $this->actingAs($station)
        ->get(route('dashboard'))
        ->assertRedirect(route('scholarship.attendance.station'));

    $this->actingAs($station)
        ->get(route('scholarship.attendance.station'))
        ->assertOk()
        ->assertSee('Log out')
        ->assertDontSee('Manual Attendance Station')
        ->assertDontSee('Dashboard')
        ->assertDontSee('data-shell="admin"', false);

    $this->actingAs($station)
        ->get(route('attendance-terminal'))
        ->assertForbidden();
});

test('attendance station records students from any department and allows exactly two entries', function (): void {
    $department = Department::query()->create(['name' => 'Station Department', 'code' => 'STATION']);
    $otherDepartment = Department::query()->create(['name' => 'Other Department', 'code' => 'OTHER']);
    $station = attendanceStationAccount(null, 'GRC1226-902');
    $student = attendanceStationStudent($department, 'SCH-STATION-001');
    $otherStudent = attendanceStationStudent($otherDepartment, 'SCH-STATION-002');
    $service = app(AttendanceTerminalService::class);

    $otherStudentTimeIn = $service->recordByEntry($otherStudent->user_code, $station->id, true);

    expect($otherStudentTimeIn['action'])->toBe('TIME IN');

    $startedAt = now();
    Carbon::setTestNow($startedAt);
    $timeIn = $service->recordByEntry($student->user_code, $station->id, true);

    Carbon::setTestNow($startedAt->copy()->addMinutes(30));
    $timeOut = $service->recordByEntry($student->user_code, $station->id, true);

    Carbon::setTestNow($startedAt->copy()->addMinutes(31));

    expect($timeIn['action'])->toBe('TIME IN')
        ->and($timeOut['action'])->toBe('TIME OUT')
        ->and(AttendanceLog::query()->where('user_id', $student->id)->count())->toBe(1)
        ->and(AttendanceLog::query()->where('user_id', $student->id)->value('time_out'))->not->toBeNull();

    expect(fn (): array => $service->recordByEntry($student->user_code, $station->id, true))
        ->toThrow(RuntimeException::class, 'Attendance for today is already complete.');
});
