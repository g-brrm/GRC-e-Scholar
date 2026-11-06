<?php

use App\Livewire\AdminDevotionNotebooks;
use App\Livewire\AdminGradeSlips;
use App\Livewire\RenewalRequests;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\StudentDevotionNotebook;
use App\Livewire\StudentGradeSlip;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\DevotionNotebook;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function scholarshipSecurityUser(string $role): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $user->assignRole($role);

    return $user->fresh();
}

function scholarshipSecurityRenewalRequest(User $student): RenewalRequest
{
    $termId = AcademicTerm::activeId();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $termId,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    return RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'renewal_window_id' => $window->id,
        'status' => 'submitted',
    ]);
}

test('a finalized renewal request cannot be overwritten by another scholarship staff member', function (): void {
    $head = scholarshipSecurityUser('scholarship_head');
    $assistant = scholarshipSecurityUser('scholarship_assistant');
    $student = scholarshipSecurityUser('student');
    $request = scholarshipSecurityRenewalRequest($student);

    Livewire::actingAs($head)
        ->test(RenewalRequests::class)
        ->set('reviewingRequestId', $request->id)
        ->set('voucher', 'V-001')
        ->set('controlNumber', 'CTRL-001')
        ->call('approveRequest');

    expect($request->fresh()->status)->toBe('approved')
        ->and($request->fresh()->reviewed_by)->toBe($head->id);

    Livewire::actingAs($assistant)
        ->test(RenewalRequests::class)
        ->set('reviewingRequestId', $request->id)
        ->set('notes', 'Attempted overwrite')
        ->call('rejectRequest')
        ->assertHasErrors('reviewingRequestId');

    expect($request->fresh()->status)->toBe('approved')
        ->and($request->fresh()->notes)->toBeNull();

    expect(AuditLog::query()
        ->where('module', 'scholarship')
        ->where('action', 'renewal_approved')
        ->where('user_id', $head->id)
        ->where('target_id', $request->id)
        ->exists())->toBeTrue();
});

test('the renewal approval queue also refuses a stale final decision', function (): void {
    $head = scholarshipSecurityUser('scholarship_head');
    $assistant = scholarshipSecurityUser('scholarship_assistant');
    $student = scholarshipSecurityUser('student');
    $request = scholarshipSecurityRenewalRequest($student);

    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->set('reviewingItemId', $request->id)
        ->set('voucher', 'V-002')
        ->set('controlNumber', 'CTRL-002')
        ->call('approve');

    Livewire::actingAs($assistant)
        ->test(RenewalApprovalQueue::class)
        ->set('reviewingItemId', $request->id)
        ->set('rejectionReason', 'Attempted overwrite')
        ->call('reject')
        ->assertHasErrors('reviewingItemId');

    expect($request->fresh()->status)->toBe('approved')
        ->and($request->fresh()->reviewed_by)->toBe($head->id);
});

test('uploaded scholarship documents are served only through an authorized private route', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $head = scholarshipSecurityUser('scholarship_head');
    $otherStudent = scholarshipSecurityUser('student');
    $documentOwner = scholarshipSecurityUser('student');
    Storage::disk('local')->put('grade-slips/private.pdf', 'private document');

    $submission = GradeSlipSubmission::query()->create([
        'user_id' => $documentOwner->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/private.pdf',
        'status' => 'pending',
        'gwa' => 2.25,
    ]);

    $url = route('scholarship.documents.file', [
        'type' => 'grade-slip',
        'document' => $submission->id,
    ]);

    $this->actingAs($head)
        ->get($url)
        ->assertOk()
        ->assertStreamedContent('private document');

    $this->actingAs($otherStudent)
        ->get($url)
        ->assertForbidden();

    $this->get('/storage/grade-slips/private.pdf')->assertForbidden();
});

test('new student grade slip uploads use private storage', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $student = scholarshipSecurityUser('student');
    $file = UploadedFile::fake()->image('grade-slip.jpg');

    Livewire::actingAs($student)
        ->test(StudentGradeSlip::class)
        ->set('gwa', '2.00')
        ->set('file', $file)
        ->call('submitGradeSlip')
        ->assertHasNoErrors();

    $submission = GradeSlipSubmission::query()->where('user_id', $student->id)->firstOrFail();

    Storage::disk('local')->assertExists($submission->file_path);
    Storage::disk('public')->assertMissing($submission->file_path);
});

test('legacy document review actions are audited and finalized notebooks stay locked', function (): void {
    $head = scholarshipSecurityUser('scholarship_head');
    $student = scholarshipSecurityUser('student');
    $termId = AcademicTerm::activeId();

    $gradeSlip = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/audit.pdf',
        'status' => 'pending',
        'gwa' => 2.25,
    ]);

    Livewire::actingAs($head)
        ->test(AdminGradeSlips::class)
        ->call('openReviewModal', $gradeSlip->id)
        ->set('notes', 'Image is unreadable.')
        ->call('rejectSubmission');

    expect(AuditLog::query()
        ->where('action', 'grade_slip_rejected')
        ->where('user_id', $head->id)
        ->where('target_id', $gradeSlip->id)
        ->whereJsonContains('context->reason', 'Image is unreadable.')
        ->exists())->toBeTrue();

    $notebook = DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'file_path' => 'devotion-notebooks/audit.pdf',
        'status' => 'pending',
    ]);

    Livewire::actingAs($head)
        ->test(AdminDevotionNotebooks::class)
        ->call('openReviewModal', $student->id)
        ->call('approveMonth', $notebook->id);

    expect($notebook->fresh()->status)->toBe('approved')
        ->and(AuditLog::query()
            ->where('action', 'devotion_notebook_approved')
            ->where('user_id', $head->id)
            ->where('target_id', $notebook->id)
            ->exists())->toBeTrue();

    expect(fn () => Livewire::actingAs($head)
        ->test(AdminDevotionNotebooks::class)
        ->call('approveMonth', $notebook->id))
        ->toThrow(ModelNotFoundException::class);
});

test('students cannot reopen approved scholarship documents through Livewire actions', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $student = scholarshipSecurityUser('student');
    $termId = AcademicTerm::activeId();

    $gradeSlip = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/approved.pdf',
        'status' => 'verified',
        'verified_by' => $student->id,
        'verified_at' => now(),
        'gwa' => 2.25,
    ]);

    Livewire::actingAs($student)
        ->test(StudentGradeSlip::class)
        ->call('submitGradeSlip')
        ->assertHasErrors('file');

    expect($gradeSlip->fresh()->status)->toBe('verified');

    $notebook = DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'file_path' => 'devotion-notebooks/approved.pdf',
        'status' => 'approved',
        'verified_by' => $student->id,
        'verified_at' => now(),
    ]);

    Livewire::actingAs($student)
        ->test(StudentDevotionNotebook::class)
        ->set('uploadMonth', 1)
        ->set('file', UploadedFile::fake()->image('devotion.jpg'))
        ->call('uploadDevotion')
        ->assertHasErrors('file');

    expect($notebook->fresh()->status)->toBe('approved');
});
