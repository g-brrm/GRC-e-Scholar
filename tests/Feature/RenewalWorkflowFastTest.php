<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\StudentRenewal;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipOverrideDecision;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\StudentComplianceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function renewalTestUser(string $role, ?string $position = null): User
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

function seedRenewalCompliance(User $student, AcademicTerm $term, User $reviewer, bool $withGradeSlip = true): array
{
    $rules = ScholarshipRuleSet::createPublished(
        $term->id,
        ScholarshipApplicationPurpose::Renewal->value,
        [
            'gratis_required_hours' => 1,
            'fellowship_required_count' => 1,
            'caregroup_required_count' => 1,
            'devotion_required_months' => 1,
            'maximum_gwa' => 2.50,
            'configuration' => ['approval_policy' => 'confirmed'],
        ],
        $reviewer->id,
    );

    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDays(5),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);

    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'purpose' => ScholarshipApplicationPurpose::Renewal->value,
        'opens_at' => $window->opens_at,
        'closes_at' => $window->closes_at,
        'is_active' => true,
        'created_by' => $reviewer->id,
    ]);

    $student->academicTerms()->syncWithoutDetaching([$term->id]);

    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-FAST-'.$student->id,
    ]);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'duty_date' => now()->toDateString(),
        'duty_type' => $assignment->hourEntryType(),
        'hours' => 2,
        'verified_by' => $reviewer->id,
        'verified_at' => now(),
    ]);

    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Renewal Fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
        'location' => 'Main Hall',
    ]);

    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $reviewer->id,
        'verified_at' => now(),
    ]);

    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->toDateString(),
        'attended' => true,
        'verified_by' => $reviewer->id,
        'verified_at' => now(),
    ]);

    if ($withGradeSlip) {
        GradeSlipSubmission::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'submission_date' => now()->toDateString(),
            'file_path' => 'grade-slips/verified.pdf',
            'status' => 'verified',
            'verified_by' => $reviewer->id,
            'verified_at' => now(),
            'gwa' => 1.50,
        ]);
    }

    return [$rules, $window, $cycle];
}

test('renewal modal detects unavailable files, allows request re-upload notification, and supports superadmin/admin override with audit', function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = renewalTestUser('admin', 'assistant');
    $plainAdmin = renewalTestUser('admin', null);
    $student = renewalTestUser('student');

    [$rules, $window, $cycle] = seedRenewalCompliance($student, $term, $assistant);
    $snapshot = app(StudentComplianceService::class)->evaluationSnapshot(
        $student,
        $term->id,
        ScholarshipApplicationPurpose::Renewal->value,
        $rules,
    );

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => $snapshot,
        'submitted_at' => now()->subDays(4),
    ]);

    $missingGradeslip = RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'gradeslip',
        'original_name' => 'missing-gradeslip.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => hash('sha256', 'missing-gradeslip'),
        'provider' => 'filesystem',
        'provider_key' => 'renewal-documents/missing-gradeslip.pdf',
        'status' => 'pending',
        'submitted_by' => $student->id,
    ]);

    $missingOldCor = RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'old_cor',
        'original_name' => 'missing-cor.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => hash('sha256', 'missing'),
        'provider' => 'filesystem',
        'provider_key' => 'renewal-documents/missing-cor.pdf',
        'status' => 'pending',
        'submitted_by' => $student->id,
    ]);

    // Unpositioned admin cannot override
    Livewire::actingAs($plainAdmin)
        ->test(RenewalApprovalQueue::class)
        ->assertForbidden();

    // Assistant opens review: sees unavailable file fallback
    $component = Livewire::actingAs($assistant)
        ->test(RenewalApprovalQueue::class)
        ->call('openReview', $request->id);

    expect($component->get('latestDocuments')[0]['available'])->toBeFalse()
        ->and($component->get('activeDocumentId'))->toBe($missingOldCor->id);

    // A reasoned override verifies the COR and remains in the review queue.
    $component->call('overrideApproveDocument', $missingOldCor->id, 'Verified physical COR copy at office')
        ->assertSee('Overridden');

    expect($missingOldCor->fresh()->status)->toBe('verified')
        ->and(ScholarshipOverrideDecision::query()->where('renewal_request_id', $request->id)->count())->toBe(1);

    // Requesting a replacement for the other document returns the request to the student for correction.
    $component->call('requestDocumentReupload', $missingGradeslip->id)
        ->assertSet('showReviewModal', false);

    expect($missingGradeslip->fresh()->status)->toBe('rejected')
        ->and($request->fresh()->status)->toBe('draft');
    Notification::assertSentTo($student, StudentPortalNotification::class);

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'scholarship',
        'action' => 'renewal_document_overridden',
        'user_id' => $assistant->id,
    ]);
});

test('renewal queue supports approve and next, overdue filter, and approve all ready', function (): void {
    Storage::fake('local');
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $superadmin = renewalTestUser('superadmin');
    $studentA = renewalTestUser('student');
    $studentB = renewalTestUser('student');

    [$rules, $window, $cycle] = seedRenewalCompliance($studentA, $term, $superadmin);
    $studentB->academicTerms()->syncWithoutDetaching([$term->id]);
    $assignmentB = StudentDutyAssignment::query()->create(['student_id' => $studentB->id, 'academic_term_id' => $term->id, 'duty_type' => 'advance_duty', 'paper_reference' => 'ADV-FAST-'.$studentB->id]);
    GratisHour::query()->create(['user_id' => $studentB->id, 'academic_term_id' => $term->id, 'student_duty_assignment_id' => $assignmentB->id, 'duty_date' => now()->toDateString(), 'duty_type' => $assignmentB->hourEntryType(), 'hours' => 2, 'verified_by' => $superadmin->id, 'verified_at' => now()]);
    $schedule = FellowshipSchedule::query()->firstOrFail();
    FellowshipAttendance::query()->create(['user_id' => $studentB->id, 'fellowship_schedule_id' => $schedule->id, 'attended' => true, 'verified_by' => $superadmin->id, 'verified_at' => now()]);
    CaregroupAttendance::query()->create(['user_id' => $studentB->id, 'academic_term_id' => $term->id, 'meeting_date' => now()->toDateString(), 'attended' => true, 'verified_by' => $superadmin->id, 'verified_at' => now()]);
    GradeSlipSubmission::query()->create(['user_id' => $studentB->id, 'academic_term_id' => $term->id, 'submission_date' => now()->toDateString(), 'file_path' => 'grade-slips/b.pdf', 'status' => 'verified', 'verified_by' => $superadmin->id, 'verified_at' => now(), 'gwa' => 1.40]);

    Storage::disk('local')->put('renewal-documents/cor-a.pdf', '%PDF-1.4 a');
    Storage::disk('local')->put('renewal-documents/cor-b.pdf', '%PDF-1.4 b');

    $reqA = RenewalRequest::query()->create([
        'user_id' => $studentA->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => app(StudentComplianceService::class)->evaluationSnapshot($studentA, $term->id, ScholarshipApplicationPurpose::Renewal->value, $rules),
        'submitted_at' => now()->subDays(5),
    ]);
    RenewalDocument::query()->create(['renewal_request_id' => $reqA->id, 'type' => 'old_cor', 'original_name' => 'cor-a.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10, 'checksum' => hash('sha256', 'a'), 'provider' => 'filesystem', 'provider_key' => 'renewal-documents/cor-a.pdf', 'status' => 'pending', 'submitted_by' => $studentA->id]);
    RenewalDocument::query()->create(['renewal_request_id' => $reqA->id, 'type' => 'gradeslip', 'original_name' => 'gradeslip-a.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10, 'checksum' => hash('sha256', 'gs-a'), 'provider' => 'filesystem', 'provider_key' => 'renewal-documents/gradeslip-a.pdf', 'status' => 'verified', 'submitted_by' => $studentA->id, 'reviewed_by' => $superadmin->id, 'reviewed_at' => now()]);

    $reqB = RenewalRequest::query()->create([
        'user_id' => $studentB->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => app(StudentComplianceService::class)->evaluationSnapshot($studentB, $term->id, ScholarshipApplicationPurpose::Renewal->value, $rules),
        'submitted_at' => now(),
    ]);
    RenewalDocument::query()->create(['renewal_request_id' => $reqB->id, 'type' => 'old_cor', 'original_name' => 'cor-b.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10, 'checksum' => hash('sha256', 'b'), 'provider' => 'filesystem', 'provider_key' => 'renewal-documents/cor-b.pdf', 'status' => 'pending', 'submitted_by' => $studentB->id]);
    RenewalDocument::query()->create(['renewal_request_id' => $reqB->id, 'type' => 'gradeslip', 'original_name' => 'gradeslip-b.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10, 'checksum' => hash('sha256', 'gs-b'), 'provider' => 'filesystem', 'provider_key' => 'renewal-documents/gradeslip-b.pdf', 'status' => 'verified', 'submitted_by' => $studentB->id, 'reviewed_by' => $superadmin->id, 'reviewed_at' => now()]);

    // Overdue filter shows reqA (5d) and hides reqB (today)
    Livewire::actingAs($superadmin)
        ->test(RenewalApprovalQueue::class)
        ->set('overdueOnly', true)
        ->assertSee($studentA->name)
        ->assertDontSee($studentB->name);

    // Approve & Next on reqA approves it and opens reqB
    Livewire::actingAs($superadmin)
        ->test(RenewalApprovalQueue::class)
        ->call('openReview', $reqA->id)
        ->call('approveAndNext')
        ->assertHasNoErrors()
        ->assertSet('reviewingItemId', $reqB->id);

    expect($reqA->fresh()->status)->toBe('approved')
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $reqA->id)->exists())->toBeTrue();

    // Approve All Ready approves remaining reqB
    Livewire::actingAs($superadmin)
        ->test(RenewalApprovalQueue::class)
        ->call('prepareApproveAllReady')
        ->assertSet('showApproveAllReadyModal', true)
        ->assertSet('approveAllReadyCount', 1)
        ->call('approveAllReady');

    expect($reqB->fresh()->status)->toBe('approved');
});

test('student renewal reuses verified grade slip and allows replacing only rejected document', function (): void {
    Storage::fake('local');
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = renewalTestUser('admin', 'assistant');
    $student = renewalTestUser('student');

    [$rules, $window, $cycle] = seedRenewalCompliance($student, $term, $assistant, withGradeSlip: true);

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => app(StudentComplianceService::class)->evaluationSnapshot($student, $term->id, ScholarshipApplicationPurpose::Renewal->value, $rules),
        'submitted_at' => now(),
    ]);

    RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'old_cor',
        'original_name' => 'bad-cor.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 10,
        'checksum' => hash('sha256', 'bad'),
        'provider' => 'filesystem',
        'provider_key' => 'renewal-documents/bad-cor.pdf',
        'status' => 'rejected',
        'review_notes' => 'Blurry scan',
        'submitted_by' => $student->id,
    ]);

    $file = UploadedFile::fake()->create('clear-cor.pdf', 120, 'application/pdf');

    Livewire::actingAs($student)
        ->test(StudentRenewal::class)
        ->assertSee('Verified (Reused)')
        ->assertSee('Blurry scan')
        ->set('oldCorFile', $file)
        ->call('uploadDocument', 'old_cor')
        ->assertHasNoErrors();

    expect(RenewalDocument::query()->where('renewal_request_id', $request->id)->where('type', 'old_cor')->value('status'))
        ->toBe('pending');
});
