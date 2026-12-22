<?php

use App\Livewire\CommunityService;
use App\Livewire\ScholarshipScholars;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\CommunityServiceAssignment;
use App\Models\CommunityServiceSession;
use App\Models\User;
use App\Services\AttendanceTerminalService;
use App\Services\CommunityServiceService;
use App\Support\SystemSettings;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function communityServiceManager(): User
{
    $manager = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($manager, 'scholarship_head');

    return $manager->fresh();
}

function communityServiceStudent(AcademicTerm $term, string $code = 'CS-STUDENT-001'): User
{
    $student = User::factory()->create([
        'user_code' => $code,
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($student, 'student');
    $student->academicTerms()->attach($term->id);

    return $student->fresh();
}

test('assigning Community Service is idempotent for an active student and term', function (): void {
    $manager = communityServiceManager();
    $term = AcademicTerm::query()->where('is_active', true)->firstOrFail();
    $student = communityServiceStudent($term);
    $service = app(CommunityServiceService::class);

    $service->assign($student, $term, 8, 'Missed duty hours', $manager);
    $service->assign($student, $term, 10, 'Updated penalty reason', $manager);

    expect(CommunityServiceAssignment::query()
        ->where('student_id', $student->id)
        ->where('academic_term_id', $term->id)
        ->where('status', CommunityServiceAssignment::STATUS_ACTIVE)
        ->count())->toBe(1)
        ->and(CommunityServiceAssignment::query()->where('student_id', $student->id)->firstOrFail())
        ->required_hours->toBe('10.00');
});

test('the existing Gratis scanner routes an active CS student into a CS session', function (): void {
    $manager = communityServiceManager();
    $scanner = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($scanner, 'admin');

    $term = AcademicTerm::query()->where('is_active', true)->firstOrFail();
    $student = communityServiceStudent($term, 'CS-STUDENT-002');
    app(CommunityServiceService::class)->assign($student, $term, 1.5, 'Community outreach penalty', $manager);

    $startedAt = now();
    Carbon::setTestNow($startedAt);

    $timeIn = app(AttendanceTerminalService::class)->recordByEntry($student->user_code, $scanner->id, true);

    expect($timeIn['record_type'])->toBe('community_service')
        ->and($timeIn['action'])->toBe('TIME IN')
        ->and($timeIn['attendance_log'])->toBeNull()
        ->and((float) $timeIn['rendered_hours'])->toBe(0.0)
        ->and(CommunityServiceSession::query()->where('status', CommunityServiceSession::STATUS_OPEN)->count())->toBe(1)
        ->and(AttendanceLog::query()->where('user_id', $student->id)->count())->toBe(0);

    Carbon::setTestNow($startedAt->copy()->addHours(2));
    $timeOut = app(AttendanceTerminalService::class)->recordByEntry($student->user_code, $scanner->id, true);
    $assignment = CommunityServiceAssignment::query()->where('student_id', $student->id)->firstOrFail();
    $session = CommunityServiceSession::query()->where('community_service_assignment_id', $assignment->id)->firstOrFail();

    expect($timeOut['action'])->toBe('TIME OUT')
        ->and((float) $timeOut['rendered_hours'])->toBe(1.5)
        ->and((float) $session->rendered_hours)->toBe(1.5)
        ->and($session->status)->toBe(CommunityServiceSession::STATUS_COMPLETED)
        ->and($assignment->fresh()->status)->toBe(CommunityServiceAssignment::STATUS_COMPLETED);
});

test('the scanner keeps regular attendance behavior when the student has no active CS assignment', function (): void {
    $scanner = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($scanner, 'admin');

    $term = AcademicTerm::query()->where('is_active', true)->firstOrFail();
    $student = communityServiceStudent($term, 'DUTY-STUDENT-001');
    $result = app(AttendanceTerminalService::class)->recordByEntry($student->user_code, $scanner->id, true);

    expect($result['action'])->toBe('TIME IN')
        ->and($result['record_type'] ?? 'attendance')->not->toBe('community_service')
        ->and($result['attendance_log'])->toBeInstanceOf(AttendanceLog::class)
        ->and(AttendanceLog::query()->where('user_id', $student->id)->count())->toBe(1)
        ->and(CommunityServiceSession::query()->count())->toBe(0);
});

test('the scanner refuses to overlap an open Gratis Duty session with CS', function (): void {
    $manager = communityServiceManager();
    $scanner = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($scanner, 'admin');

    $term = AcademicTerm::query()->where('is_active', true)->firstOrFail();
    $student = communityServiceStudent($term, 'DUTY-CS-OVERLAP-001');
    AttendanceLog::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'log_date' => now()->setTimezone(SystemSettings::string('app.display_timezone', 'Asia/Manila'))->toDateString(),
        'time_in' => now(),
        'recorded_by' => $scanner->id,
        'method' => 'manual_id_entry',
    ]);
    app(CommunityServiceService::class)->assign($student, $term, 4, 'Overlap guard', $manager);

    expect(AcademicTerm::activeId())->toBe($term->id)
        ->and(AttendanceLog::query()
            ->where('user_id', $student->id)
            ->where('academic_term_id', $term->id)
            ->whereDate('log_date', now()->setTimezone(SystemSettings::string('app.display_timezone', 'Asia/Manila'))->toDateString())
            ->whereNotNull('time_in')
            ->whereNull('time_out')
            ->exists())->toBeTrue();

    expect(fn (): array => app(AttendanceTerminalService::class)->recordByEntry($student->user_code, $scanner->id, true))
        ->toThrow(ValidationException::class, 'open Gratis Duty session');

    expect(CommunityServiceSession::query()->count())->toBe(0)
        ->and(AttendanceLog::query()->where('user_id', $student->id)->whereNull('time_out')->count())->toBe(1);
});

test('the Scholars single and bulk actions create CS assignments', function (): void {
    $manager = communityServiceManager();
    $term = AcademicTerm::query()->where('is_active', true)->firstOrFail();
    $single = communityServiceStudent($term, 'CS-SINGLE-001');
    $bulk = communityServiceStudent($term, 'CS-BULK-001');

    Livewire::actingAs($manager)
        ->test(ScholarshipScholars::class)
        ->call('openCommunityServiceModal', $single->id)
        ->set('communityServiceHours', '4')
        ->set('communityServiceReason', 'Single assignment')
        ->call('saveCommunityService')
        ->set('selectedScholarIds', [$bulk->id])
        ->call('openBulkCommunityServiceModal')
        ->set('bulkCommunityServiceHours', '6')
        ->set('bulkCommunityServiceReason', 'Bulk assignment')
        ->call('saveBulkCommunityService');

    expect(CommunityServiceAssignment::query()->where('student_id', $single->id)->value('required_hours'))->toBe('4.00')
        ->and(CommunityServiceAssignment::query()->where('student_id', $bulk->id)->value('required_hours'))->toBe('6.00')
        ->and(CommunityServiceAssignment::query()->where('student_id', $single->id)->value('reason'))->toBe('Single assignment')
        ->and(CommunityServiceAssignment::query()->where('student_id', $bulk->id)->value('reason'))->toBe('Bulk assignment');

    Livewire::actingAs($manager)
        ->test(CommunityService::class)
        ->assertSee('CS-SINGLE-001')
        ->assertSee('Single assignment')
        ->assertSee('0.00 / 4.00 hrs')
        ->assertSee('Quick reason')
        ->assertSee('Missed required duty hours.');

    Livewire::actingAs($manager)
        ->test(ScholarshipScholars::class)
        ->assertSee('Assign Community Service')
        ->assertSee('Missed required duty hours.');
});
