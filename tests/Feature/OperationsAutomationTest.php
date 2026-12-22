<?php

use App\Models\AcademicTerm;
use App\Models\CommunityServiceAssignment;
use App\Models\ScholarshipAttendanceSession;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\CommunityServiceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Cache::flush();
});

test('community service scan completion notifies the student after commit', function (): void {
    Notification::fake();

    $admin = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($admin, 'scholarship_head');
    $student = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($student, 'student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $assignment = CommunityServiceAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'required_hours' => 1.00,
        'reason' => 'Test completion notification',
        'status' => CommunityServiceAssignment::STATUS_ACTIVE,
        'assigned_by' => $admin->id,
        'assigned_at' => now(),
    ]);

    $service = app(CommunityServiceService::class);

    $this->travelTo(now()->setTime(9, 0));
    $service->recordScan($student, $admin, $term->id);

    $this->travelTo(now()->setTime(10, 0));
    $service->recordScan($student, $admin, $term->id);

    expect($assignment->fresh()->status)->toBe(CommunityServiceAssignment::STATUS_COMPLETED)
        ->and($assignment->fresh()->completed_at)->not->toBeNull();

    Notification::assertSentTo(
        $student,
        StudentPortalNotification::class,
        fn (StudentPortalNotification $notification): bool => $notification->toDatabase($student)['title'] === 'Community Service Completed',
    );
});

test('close ended attendance sessions command closes only expired open sessions', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $term = AcademicTerm::active();

    $ended = ScholarshipAttendanceSession::query()->create([
        'academic_term_id' => $term->id,
        'context' => 'fellowship',
        'title' => 'Ended Session',
        'meeting_date' => now()->toDateString(),
        'opens_at' => now()->subHours(3),
        'closes_at' => now()->subMinutes(5),
        'status' => 'open',
        'created_by' => $admin->id,
    ]);

    $stillOpen = ScholarshipAttendanceSession::query()->create([
        'academic_term_id' => $term->id,
        'context' => 'fellowship',
        'title' => 'Still Open Session',
        'meeting_date' => now()->toDateString(),
        'opens_at' => now()->subHour(),
        'closes_at' => now()->addHour(),
        'status' => 'open',
        'created_by' => $admin->id,
    ]);

    Artisan::call('scholarship:close-ended-sessions');

    expect($ended->fresh()->status)->toBe('closed')
        ->and($stillOpen->fresh()->status)->toBe('open');
});

test('voucher pre-expiry reminder notifies once per expiring issued voucher', function (): void {
    Notification::fake();

    $student = User::factory()->create(['status' => 'active']);
    $term = AcademicTerm::active();
    $window = \App\Models\RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDays(15),
        'closes_at' => now()->addDays(15),
        'is_active' => true,
    ]);
    $request = \App\Models\RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
        'submitted_at' => now()->subDays(12),
        'reviewed_at' => now()->subDays(10),
    ]);

    ScholarshipVoucherIssue::query()->create([
        'renewal_request_id' => $request->id,
        'issue_number' => 1,
        'code_hash' => hash('sha256', 'GRC-EXP-SOON-001'),
        'code_ciphertext' => 'GRC-EXP-SOON-001',
        'code_reference' => 'EXP-001',
        'status' => 'issued',
        'issued_at' => now()->subDays(10),
        'expires_at' => now()->addDays(2),
    ]);

    Artisan::call('scholarship:vouchers:remind-expiring');
    Artisan::call('scholarship:vouchers:remind-expiring');

    Notification::assertSentToTimes($student, StudentPortalNotification::class, 1);
});
