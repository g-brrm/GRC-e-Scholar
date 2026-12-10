<?php

use App\Livewire\ScholarshipAttendanceTerminal;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GratisHour;
use App\Models\ScholarshipAttendanceSession;
use App\Models\ScholarshipSessionAttendance;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\ScholarshipAttendanceService;
use App\Services\UserQrCodeService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function sessionAttendanceUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function openAttendanceSession(array $attributes = []): ScholarshipAttendanceSession
{
    return ScholarshipAttendanceSession::query()->create($attributes + [
        'academic_term_id' => AcademicTerm::activeId(),
        'context' => 'caregroup',
        'title' => 'Caregroup Session',
        'meeting_date' => now()->toDateString(),
        'opens_at' => now()->subMinutes(10),
        'closes_at' => now()->addMinutes(10),
        'status' => 'open',
    ]);
}

/**
 * @param  array<int, array>  $items
 * @return array<int, string>
 */
function sessionNavigationLabels(array $items): array
{
    return collect($items)
        ->flatMap(fn (array $item): array => [
            $item['label'],
            ...sessionNavigationLabels($item['children'] ?? []),
        ])
        ->values()
        ->all();
}

test('the existing student QR identity records scoped Caregroup and Fellowship attendance', function (): void {
    $head = sessionAttendanceUser('scholarship_head');
    $cellLeader = sessionAttendanceUser('cell_group_leader');
    $pastor = sessionAttendanceUser('pastor');
    $student = sessionAttendanceUser('student', ['user_code' => 'STU-001']);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $caregroup = openAttendanceSession();
    $fellowshipSchedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Fellowship Session',
        'scheduled_date' => now()->toDateString(),
    ]);
    $fellowship = openAttendanceSession([
        'context' => 'fellowship',
        'title' => 'Fellowship Session',
        'fellowship_schedule_id' => $fellowshipSchedule->id,
        'meeting_date' => null,
    ]);
    $service = app(ScholarshipAttendanceService::class);
    $service->assignScanner($caregroup, $cellLeader, $head);
    $service->assignScanner($fellowship, $pastor, $head);

    $payload = app(UserQrCodeService::class)->makePayload($student);
    $caregroupAttendance = $service->record($payload, $caregroup, $cellLeader);
    $fellowshipAttendance = $service->record($student->user_code, $fellowship, $pastor);

    expect($caregroupAttendance->user_id)->toBe($student->id)
        ->and($fellowshipAttendance->user_id)->toBe($student->id)
        ->and(CaregroupAttendance::query()->where('user_id', $student->id)->count())->toBe(1)
        ->and(FellowshipAttendance::query()->where('user_id', $student->id)->count())->toBe(1)
        ->and(ScholarshipSessionAttendance::query()->count())->toBe(2)
        ->and(GratisHour::query()->count())->toBe(0);
});

test('session attendance requires assignment, prevents duplicate scans, and rejects inactive students', function (): void {
    $head = sessionAttendanceUser('scholarship_head');
    $scanner = sessionAttendanceUser('cell_group_leader');
    $student = sessionAttendanceUser('student', ['user_code' => 'STU-002']);
    $inactiveStudent = sessionAttendanceUser('student', ['status' => 'inactive', 'user_code' => 'STU-003']);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $inactiveStudent->academicTerms()->attach($term->id);
    $session = openAttendanceSession();
    $service = app(ScholarshipAttendanceService::class);
    $service->assignScanner($session, $scanner, $head);
    $payload = app(UserQrCodeService::class)->makePayload($student);
    $service->record($payload, $session, $scanner);

    expect(fn (): ScholarshipSessionAttendance => $service->record($payload, $session, $scanner))
        ->toThrow(ValidationException::class);

    expect(fn (): ScholarshipSessionAttendance => $service->record(
        app(UserQrCodeService::class)->makePayload($inactiveStudent),
        $session,
        $scanner,
    ))->toThrow(ValidationException::class);

    $unassigned = sessionAttendanceUser('cell_group_leader');

    expect(fn (): ScholarshipSessionAttendance => $service->record($student->user_code, $session, $unassigned))
        ->toThrow(ValidationException::class);
});

test('session attendance requires term enrollment and a current active scanner', function (): void {
    $head = sessionAttendanceUser('scholarship_head');
    $scanner = sessionAttendanceUser('cell_group_leader');
    $student = sessionAttendanceUser('student', ['user_code' => 'STU-005']);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $otherTerm = AcademicTerm::query()->create([
        'academic_year_start' => 2031,
        'academic_year_end' => 2032,
        'semester' => '1st Semester',
        'starts_on' => '2031-06-01',
        'ends_on' => '2031-10-31',
        'is_active' => false,
    ]);
    $service = app(ScholarshipAttendanceService::class);
    $crossTermSession = openAttendanceSession([
        'academic_term_id' => $otherTerm->id,
    ]);
    $service->assignScanner($crossTermSession, $scanner, $head);

    expect(fn (): ScholarshipSessionAttendance => $service->record($student->user_code, $crossTermSession, $scanner))
        ->toThrow(ValidationException::class);

    $session = openAttendanceSession();
    $service->assignScanner($session, $scanner, $head);
    $scanner->update(['status' => 'inactive']);

    expect(fn (): ScholarshipSessionAttendance => $service->record($student->user_code, $session, $scanner))
        ->toThrow(ValidationException::class);
});

test('assigned scanners can use the mobile scholarship terminal component', function (): void {
    $head = sessionAttendanceUser('scholarship_head');
    $scanner = sessionAttendanceUser('cell_group_leader');
    $student = sessionAttendanceUser('student', ['user_code' => 'STU-004']);
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $session = openAttendanceSession();
    $service = app(ScholarshipAttendanceService::class);
    $service->assignScanner($session, $scanner, $head);

    Livewire::actingAs($scanner)
        ->test(ScholarshipAttendanceTerminal::class)
        ->set('sessionId', $session->id)
        ->set('qrPayload', $student->user_code)
        ->call('scan')
        ->assertHasNoErrors()
        ->assertSet('qrPayload', '');

    expect(ScholarshipSessionAttendance::query()->where('user_id', $student->id)->exists())->toBeTrue();
});

test('scholarship scanner roles can discover a camera-capable session terminal', function (): void {
    foreach (['employee', 'cell_group_leader', 'pastor'] as $role) {
        $user = sessionAttendanceUser($role, [
            'email_verified_at' => now(),
            'onboarding_completed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('scholarship.attendance.terminal'))
            ->assertOk()
            ->assertSee('Start camera scanner')
            ->assertSee('Camera access requires HTTPS or localhost.')
            ->assertSee('Manual Student ID input')
            ->assertSee('Student ID')
            ->assertSee('Enter student ID')
            ->assertSee('id="scholarship-attendance-session"', false)
            ->assertSee('id="scholarship-attendance-camera"', false)
            ->assertSee('h-11 w-full');

        $labels = sessionNavigationLabels(collect(app(NavigationService::class)->menuFor($user))
            ->flatMap(fn (array $group): array => $group['items'])
            ->all());

        expect($labels)->toContain('Scholarship Attendance Terminal');
    }

    $student = sessionAttendanceUser('student', [
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('scholarship.attendance.terminal'))
        ->assertForbidden();
});
