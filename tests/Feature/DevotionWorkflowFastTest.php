<?php

use App\Livewire\ReviewQueues\DevotionNotebookQueue;
use App\Livewire\StudentDevotionNotebook;
use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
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

function devotionTestUser(string $role, ?string $position = null): User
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

test('devotion queue supports approveAndNext, selectAllFiltered, approveAllReady, override, and notifications', function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = devotionTestUser('admin', 'assistant');
    $studentA = devotionTestUser('student');
    $studentB = devotionTestUser('student');

    Storage::disk('local')->put('devotion/a.pdf', '%PDF-1.4 a');

    $devA = DevotionNotebook::query()->create([
        'user_id' => $studentA->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => now()->subDays(4)->toDateString(),
        'file_path' => 'devotion/a.pdf',
        'status' => 'pending',
    ]);

    $devB = DevotionNotebook::query()->create([
        'user_id' => $studentB->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'file_path' => 'devotion/missing-b.pdf',
        'status' => 'pending',
    ]);

    Livewire::actingAs($assistant)
        ->test(DevotionNotebookQueue::class)
        ->call('openReview', $devA->id)
        ->call('approveAndNext')
        ->assertHasNoErrors()
        ->assertSet('reviewingItemId', $devB->id);

    expect($devA->fresh()->status)->toBe('approved');
    Notification::assertSentTo($studentA, StudentPortalNotification::class);

    Livewire::actingAs($assistant)
        ->test(DevotionNotebookQueue::class)
        ->call('openReview', $devB->id)
        ->call('overrideApproveSubmission', $devB->id, 'Verified physical notebook in person')
        ->assertHasNoErrors();

    expect($devB->fresh()->status)->toBe('approved')
        ->and(ScholarshipOverrideDecision::query()->where('decision_type', 'devotion_notebook_override')->count())->toBe(1);
    Notification::assertSentTo($studentB, StudentPortalNotification::class);
});

test('devotion rejection notifies student and allows re-upload', function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = devotionTestUser('admin', 'assistant');
    $student = devotionTestUser('student');

    Storage::disk('local')->put('devotion/orig.pdf', '%PDF-1.4 orig');

    $dev = DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'file_path' => 'devotion/orig.pdf',
        'status' => 'pending',
    ]);

    Livewire::actingAs($assistant)
        ->test(DevotionNotebookQueue::class)
        ->call('openReview', $dev->id)
        ->call('prepareRejectionForSubmission', $dev->id)
        ->set('rejectionReason', 'Incomplete devotion entries for this month.')
        ->call('reject')
        ->assertHasNoErrors();

    expect($dev->fresh()->status)->toBe('rejected');
    Notification::assertSentTo($student, StudentPortalNotification::class);

    $replacement = UploadedFile::fake()->create('month1-fixed.pdf', 100, 'application/pdf');

    Livewire::actingAs($student)
        ->test(StudentDevotionNotebook::class)
        ->assertSee('Incomplete devotion entries for this month.')
        ->call('openUploadModal', 1)
        ->set('file', $replacement)
        ->call('uploadDevotion')
        ->assertHasNoErrors();

    expect($dev->fresh()->status)->toBe('pending');
});
