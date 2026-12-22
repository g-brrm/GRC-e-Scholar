<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\AdminDevotionNotebooks;
use App\Livewire\AdminGradeSlips;
use App\Livewire\RenewalRequests;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\StudentDevotionNotebook;
use App\Livewire\StudentGradeSlip;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\StudentComplianceService;
use Database\Seeders\RolesAndPermissionsSeeder;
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
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function scholarshipSecurityRenewalRequest(User $student): RenewalRequest
{
    $termId = AcademicTerm::activeId();
    $verifier = scholarshipSecurityUser('scholarship_head');
    $rules = ScholarshipRuleSet::createPublished(
        $termId,
        ScholarshipApplicationPurpose::Renewal->value,
        [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
            'configuration' => ['approval_policy' => 'confirmed'],
        ],
        $verifier->id,
    );
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $termId,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $termId,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-SECURITY-001',
    ]);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'duty_type' => 'advance_duty',
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $termId,
            'title' => 'Security Test Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);

        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'meeting_date' => now()->subDays($index + 10)->toDateString(),
            'attended' => true,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 4) as $month) {
        DevotionVerification::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'month_number' => $month,
            'status' => 'verified',
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'source' => 'cell_leader',
        ]);
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/security-test.pdf',
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'gwa' => 2.25,
    ]);

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => $rules->snapshot(),
        'submitted_at' => now(),
    ]);

    RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'old_cor',
        'original_name' => 'old-cor.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => 'security-test',
        'provider' => 'filesystem',
        'provider_key' => 'renewal-documents/security-test.pdf',
        'status' => 'verified',
        'submitted_by' => $student->id,
        'reviewed_by' => $verifier->id,
        'reviewed_at' => now(),
    ]);

    RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'gradeslip',
        'original_name' => 'gradeslip.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => 'security-gradeslip',
        'provider' => 'filesystem',
        'provider_key' => 'renewal-documents/security-gradeslip.pdf',
        'status' => 'verified',
        'submitted_by' => $student->id,
        'reviewed_by' => $verifier->id,
        'reviewed_at' => now(),
    ]);

    $request->forceFill([
        'compliance_snapshot' => app(StudentComplianceService::class)->evaluationSnapshot(
            $student,
            $termId,
            ScholarshipApplicationPurpose::Renewal->value,
            $rules,
        ),
    ])->save();

    return $request->fresh();
}

test('legacy grade slips do not satisfy the Renewal gradeslip evidence requirement', function (): void {
    $student = scholarshipSecurityUser('student');
    $termId = AcademicTerm::activeId();

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/legacy-only.pdf',
        'status' => 'verified',
        'verified_at' => now(),
        'gwa' => 2.25,
    ]);

    expect(collect(app(StudentComplianceService::class)->renewalChecklist($student, $termId))
        ->firstWhere('key', 'grade_slip')['isComplete'])->toBeFalse();
});

test('Pastors and Cell Leaders cannot view confidential Renewal documents by review permissions alone', function (): void {
    $student = scholarshipSecurityUser('student');
    $request = scholarshipSecurityRenewalRequest($student);
    $document = $request->renewalDocuments()->where('type', 'old_cor')->firstOrFail();
    $url = route('scholarship.documents.file', [
        'type' => 'renewal-document',
        'document' => $document->id,
    ]);

    foreach (['pastor', 'cell_group_leader'] as $role) {
        $reviewer = scholarshipSecurityUser($role);

        $this->actingAs($reviewer)->get($url)->assertForbidden();
    }
});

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

    Livewire::actingAs($head)
        ->test(AdminDevotionNotebooks::class)
        ->call('approveMonth', $notebook->id)
        ->assertStatus(404);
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
