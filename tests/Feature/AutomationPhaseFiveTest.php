<?php

use App\Models\AcademicTerm;
use App\Models\GratisHour;
use App\Models\ScholarshipAiReview;
use App\Models\StudentDutyAssignment;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\AttendanceTerminalService;
use App\Services\ScholarshipReviewDigestService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('terminal time out auto-verifies a GratisHour for students with an active duty assignment', function (): void {
    $term = AcademicTerm::active();
    $recorder = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($recorder, 'superadmin');

    $student = User::factory()->create([
        'status' => 'active',
        'user_code' => 'DUTY-AUTO-001',
    ]);
    assignTestPrimaryRole($student, 'student');

    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'regular_duty',
        'paper_reference' => 'AUTO-DUTY-001',
        'assigned_by' => $recorder->id,
    ]);

    $this->travel(-2)->hours();
    app(AttendanceTerminalService::class)->recordByEntry('DUTY-AUTO-001', $recorder->id, true);
    $this->travelBack();

    $result = app(AttendanceTerminalService::class)->recordByEntry('DUTY-AUTO-001', $recorder->id, true);

    expect($result['action'])->toBe('TIME OUT');

    $gratis = GratisHour::query()
        ->where('user_id', $student->id)
        ->where('student_duty_assignment_id', $assignment->id)
        ->first();

    expect($gratis)->not->toBeNull()
        ->and($gratis->duty_type)->toBe('regular_duty')
        ->and((float) $gratis->hours)->toBeGreaterThan(1.9)
        ->and($gratis->verified_by)->toBe($recorder->id)
        ->and($gratis->verified_at)->not->toBeNull()
        ->and(GratisHour::query()->where('user_id', $student->id)->count())->toBe(1);
});

test('terminal time out does not create a GratisHour without an active duty assignment', function (): void {
    $term = AcademicTerm::active();
    $recorder = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($recorder, 'superadmin');

    $student = User::factory()->create([
        'status' => 'active',
        'user_code' => 'DUTY-NONE-001',
    ]);
    assignTestPrimaryRole($student, 'student');

    $this->travel(-1)->hours();
    app(AttendanceTerminalService::class)->recordByEntry('DUTY-NONE-001', $recorder->id, true);
    $this->travelBack();

    app(AttendanceTerminalService::class)->recordByEntry('DUTY-NONE-001', $recorder->id, true);

    expect(GratisHour::query()->where('user_id', $student->id)->count())->toBe(0);
});

test('daily review digest reports failed AI triage count only when failures exist', function (): void {
    Notification::fake();

    $reviewer = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($reviewer, 'superadmin');

    $clean = app(ScholarshipReviewDigestService::class)->send();
    expect($clean['ai_failed'])->toBe(0);

    Notification::assertSentTo(
        $reviewer,
        StudentPortalNotification::class,
        fn (StudentPortalNotification $notification): bool => ! str_contains(
            (string) ($notification->toDatabase($reviewer)['message'] ?? ''),
            'Failed AI triage reviews',
        ),
    );

    Notification::fake();

    ScholarshipAiReview::query()->create([
        'reviewable_type' => UpdatingApplication::class,
        'reviewable_id' => 999999,
        'status' => 'failed',
        'provider' => 'groq',
        'model' => 'qwen/qwen3.8-27b',
        'schema_version' => 'v1',
        'input_hash' => hash('sha256', 'failed-digest-test'),
        'error_message' => 'The AI provider did not return a usable review.',
        'reviewed_at' => now(),
    ]);

    $withFailure = app(ScholarshipReviewDigestService::class)->send();
    expect($withFailure['ai_failed'])->toBe(1);

    Notification::assertSentTo(
        $reviewer,
        StudentPortalNotification::class,
        fn (StudentPortalNotification $notification): bool => str_contains(
            (string) ($notification->toDatabase($reviewer)['message'] ?? ''),
            'Failed AI triage reviews: 1.',
        ),
    );
});
