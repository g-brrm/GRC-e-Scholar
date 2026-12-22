<?php

use App\Livewire\ReviewQueues\GradeSlipQueue;
use App\Livewire\StudentGradeSlip;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use App\Models\ScholarshipOverrideDecision;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function gradeSlipTestUser(string $role, ?string $position = null): User
{
    $tag = uniqid();
    $user = User::factory()->create([
        'email' => "{$role}-{$tag}@grc-attendance.local",
        'user_code' => strtoupper(substr($role, 0, 3)).'-'.strtoupper(substr($tag, -5)),
        'scholarship_position' => $position,
        'status' => 'active',
    ]);
    $user->syncRoles([$role]);

    return $user->fresh();
}

test('grade slip queue route is accessible to grade.slips.verify users and supports inline reject, approveAndNext, override, and notifications', function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = gradeSlipTestUser('admin', 'assistant');
    $studentA = gradeSlipTestUser('student');
    $studentB = gradeSlipTestUser('student');

    Storage::disk('local')->put('grade-slips/a.pdf', '%PDF-1.4 a');

    $subA = GradeSlipSubmission::query()->create([
        'user_id' => $studentA->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->subDays(4)->toDateString(),
        'file_path' => 'grade-slips/a.pdf',
        'status' => 'pending',
        'gwa' => 1.50,
    ]);

    $subB = GradeSlipSubmission::query()->create([
        'user_id' => $studentB->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/missing-b.pdf',
        'status' => 'pending',
        'gwa' => 1.75,
    ]);

    // Route directly renders GradeSlipQueue
    $this->actingAs($assistant)
        ->get(route('admin.queues.grade-slips'))
        ->assertOk();

    // Approve & Next on subA verifies it, notifies studentA, and opens subB
    Livewire::actingAs($assistant)
        ->test(GradeSlipQueue::class)
        ->call('openReview', $subA->id)
        ->call('approveAndNext')
        ->assertHasNoErrors()
        ->assertSet('reviewingItemId', $subB->id);

    expect($subA->fresh()->status)->toBe('verified');
    Notification::assertSentTo($studentA, StudentPortalNotification::class);

    // subB has missing file -> override with written reason
    Livewire::actingAs($assistant)
        ->test(GradeSlipQueue::class)
        ->call('openReview', $subB->id)
        ->call('overrideApproveDocument', null, 'Verified registrar printout')
        ->assertHasNoErrors();

    expect($subB->fresh()->status)->toBe('verified')
        ->and(ScholarshipOverrideDecision::query()->where('decision_type', 'grade_slip_override')->count())->toBe(1);
    Notification::assertSentTo($studentB, StudentPortalNotification::class);
});

test('grade slip rejection reason is shown to student and student can resubmit', function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = gradeSlipTestUser('admin', 'assistant');
    $student = gradeSlipTestUser('student');

    Storage::disk('local')->put('grade-slips/orig.pdf', '%PDF-1.4 orig');

    $sub = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/orig.pdf',
        'status' => 'pending',
        'gwa' => 1.60,
    ]);

    Livewire::actingAs($assistant)
        ->test(GradeSlipQueue::class)
        ->call('openReview', $sub->id)
        ->call('prepareRejection')
        ->set('rejectionReason', 'Blurry or unreadable grade slip image/PDF.')
        ->call('reject')
        ->assertHasNoErrors();

    expect($sub->fresh()->status)->toBe('rejected')
        ->and($sub->fresh()->notes)->toBe('Blurry or unreadable grade slip image/PDF.');
    Notification::assertSentTo($student, StudentPortalNotification::class);

    $replacement = UploadedFile::fake()->create('clear-slip.pdf', 100, 'application/pdf');

    Livewire::actingAs($student)
        ->test(StudentGradeSlip::class)
        ->assertSee('Blurry or unreadable grade slip image/PDF.')
        ->set('gwa', '1.60')
        ->set('file', $replacement)
        ->call('reSubmitGradeSlip')
        ->assertHasNoErrors();

    expect($sub->fresh()->status)->toBe('pending');
});
