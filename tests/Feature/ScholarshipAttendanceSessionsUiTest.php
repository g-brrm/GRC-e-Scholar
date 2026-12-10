<?php

use App\Livewire\ScholarshipAttendanceSessions;
use App\Models\AcademicTerm;
use App\Models\FellowshipSchedule;
use App\Models\ScholarshipAttendanceSession;
use App\Models\ScholarshipSessionScanner;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function scholarshipSessionUiUser(string $role): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('scholarship staff can create a session and assign an authorized scanner', function (): void {
    $head = scholarshipSessionUiUser('scholarship_head');
    $scanner = scholarshipSessionUiUser('cell_group_leader');
    $term = AcademicTerm::active();

    Livewire::actingAs($head)
        ->test(ScholarshipAttendanceSessions::class)
        ->set('context', 'caregroup')
        ->set('academicTermId', (string) $term->id)
        ->set('title', 'Caregroup November 10')
        ->set('meetingDate', '2026-11-10')
        ->set('opensAt', '2026-11-10T08:00')
        ->set('closesAt', '2026-11-10T12:00')
        ->call('save')
        ->assertHasNoErrors();

    $session = ScholarshipAttendanceSession::query()->firstOrFail();

    Livewire::actingAs($head)
        ->test(ScholarshipAttendanceSessions::class)
        ->call('openScannerModal', $session->id)
        ->set('scannerId', (string) $scanner->id)
        ->call('assignScanner')
        ->assertHasNoErrors();

    expect($session->fresh()->context)->toBe('caregroup')
        ->and(ScholarshipSessionScanner::query()
            ->where('scholarship_attendance_session_id', $session->id)
            ->where('user_id', $scanner->id)
            ->exists())->toBeTrue();
});

test('fellowship sessions require a fellowship schedule from the same term', function (): void {
    $assistant = scholarshipSessionUiUser('scholarship_assistant');
    $term = AcademicTerm::active();
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Fellowship November 10',
        'scheduled_date' => '2026-11-10',
    ]);

    Livewire::actingAs($assistant)
        ->test(ScholarshipAttendanceSessions::class)
        ->set('context', 'fellowship')
        ->set('academicTermId', (string) $term->id)
        ->set('fellowshipScheduleId', (string) $schedule->id)
        ->set('title', 'Fellowship November 10')
        ->set('meetingDate', '2026-11-10')
        ->set('opensAt', '2026-11-10T08:00')
        ->set('closesAt', '2026-11-10T12:00')
        ->call('save')
        ->assertHasNoErrors();

    expect(ScholarshipAttendanceSession::query()
        ->where('context', 'fellowship')
        ->where('fellowship_schedule_id', $schedule->id)
        ->exists())->toBeTrue();
});

test('session management is forbidden to employees and students', function (): void {
    foreach (['employee', 'student'] as $role) {
        $user = scholarshipSessionUiUser($role);

        $this->actingAs($user)
            ->get(route('admin.scholarship-attendance-sessions'))
            ->assertForbidden();
    }
});
