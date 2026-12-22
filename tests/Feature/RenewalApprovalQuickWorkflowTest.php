<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\CaregroupAttendance;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

function quickRenewalUser(string $role, string $code): User
{
    $user = User::factory()->create([
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function quickRenewalRules(User $publisher): ScholarshipRuleSet
{
    return ScholarshipRuleSet::createPublished(
        AcademicTerm::activeId(),
        ScholarshipApplicationPurpose::Renewal->value,
        [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
            'configuration' => ['approval_policy' => 'confirmed'],
        ],
        $publisher->id,
    );
}

function quickRenewalWindow(): RenewalWindow
{
    return RenewalWindow::query()->firstOrCreate(
        ['academic_term_id' => AcademicTerm::activeId()],
        [
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDay(),
            'is_active' => true,
        ],
    );
}

function quickRenewalSnapshot(ScholarshipRuleSet $rules): array
{
    $purpose = ScholarshipApplicationPurpose::Renewal->value;

    return [
        'purpose' => $purpose,
        'term_id' => AcademicTerm::activeId(),
        'rule_set' => $rules->snapshot(),
        'evaluated_at' => now()->toIso8601String(),
        'policy_pending' => false,
        'requirements_complete' => true,
        'requirements' => [
            ['key' => 'gratis_hours', 'label' => 'Gratis Hours (60 hrs)', 'status' => 'complete', 'is_complete' => true],
            ['key' => 'fellowship', 'label' => 'Fellowship Attendance (4/4)', 'status' => 'complete', 'is_complete' => true],
            ['key' => 'caregroup', 'label' => 'Caregroup Attendance (8/8)', 'status' => 'complete', 'is_complete' => true],
            ['key' => 'devotion_notebook', 'label' => 'Devotion Notebook (4 months)', 'status' => 'complete', 'is_complete' => true],
            ['key' => 'grade_slip', 'label' => 'Gradeslip (verified)', 'status' => 'complete', 'is_complete' => true],
            ['key' => 'old_cor', 'label' => 'Old COR (verified)', 'status' => 'complete', 'is_complete' => true],
        ],
    ];
}

function seedCompleteRenewalCompliance(User $student, User $verifier, bool $includeGratis = true): void
{
    $termId = AcademicTerm::activeId();
    $assignment = StudentDutyAssignment::query()->firstOrCreate(
        ['student_id' => $student->id, 'academic_term_id' => $termId],
        ['duty_type' => 'advance_duty', 'paper_reference' => 'ADV-QUICK-'.$student->id],
    );

    if ($includeGratis) {
        GratisHour::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'student_duty_assignment_id' => $assignment->id,
            'hours' => 60,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'duty_type' => $assignment->hourEntryType(),
        ]);
    }

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $termId,
            'title' => 'Quick Fellowship '.$student->id.'-'.$index,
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
            'meeting_date' => now()->subDays($index)->toDateString(),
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
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'gwa' => 2.00,
    ]);
}

function createQuickRenewalRequest(
    User $student,
    ScholarshipRuleSet $rules,
    RenewalWindow $window,
    string $status = 'pending_review',
): RenewalRequest {
    return RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => $status,
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => quickRenewalSnapshot($rules),
        'submitted_at' => now(),
    ]);
}

function attachPendingRenewalDocs(RenewalRequest $request, User $student): array
{
    $service = app(ScholarshipApplicationService::class);
    $originalStatus = $request->status;
    if ($originalStatus !== 'draft') {
        $request->forceFill(['status' => 'draft'])->save();
    }

    $oldCor = $service->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.pdf', 100, 'application/pdf'),
        $student,
    );
    $gradeslip = $service->attachRenewalDocument(
        $request,
        'gradeslip',
        UploadedFile::fake()->create('gradeslip.pdf', 100, 'application/pdf'),
        $student,
    );

    if ($originalStatus !== 'draft') {
        $request->forceFill(['status' => $originalStatus])->save();
    }

    return [$oldCor, $gradeslip];
}

test('verifyAllAndApprove verifies all pending documents and approves the renewal in one call with audit logs', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-1');
    $student = quickRenewalUser('student', 'QUICK-STU-1');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();
    $request = createQuickRenewalRequest($student, $rules, $window);
    seedCompleteRenewalCompliance($student, $head);
    [$oldCor, $gradeslip] = attachPendingRenewalDocs($request, $student);

    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('openReview', $request->id)
        ->assertDontSee('showConfirmVerifyDocModal', false)
        ->assertDontSee('showConfirmApproveModal', false)
        ->assertSee('wire:click="verifyDocument(', false)
        ->assertDontSee('Verify All & Approve')
        ->assertSee('wire:click="approve"', false)
        ->assertSee('wire:click="approveAndNext"', false)
        ->assertSee('data-review-document-preview', false)
        ->call('verifyAllAndApprove')
        ->assertHasNoErrors()
        ->assertSet('showReviewModal', false);

    expect($oldCor->fresh()->status)->toBe('verified')
        ->and($gradeslip->fresh()->status)->toBe('verified')
        ->and($request->fresh()->status)->toBe('approved')
        ->and($request->fresh()->scholarshipVoucher)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'renewal_document_verified')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'renewal_approved')->count())->toBe(1);
});

test('quickApprove auto-verifies pending documents and approves in one click, and fails in history mode or when unauthorized', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-2');
    $assistant = quickRenewalUser('scholarship_assistant', 'QUICK-ASST-2');
    $student = quickRenewalUser('student', 'QUICK-STU-2');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();
    $request = createQuickRenewalRequest($student, $rules, $window);
    seedCompleteRenewalCompliance($student, $head);
    [$oldCor, $gradeslip] = attachPendingRenewalDocs($request, $student);

    // Unauthorized unpositioned admin receives 403
    $unpositionedAdmin = User::factory()->create([
        'email' => 'unpositioned-quick@grc-attendance.local',
        'user_code' => 'QUICK-UNPOS-1',
        'scholarship_position' => null,
        'status' => 'active',
    ]);
    $unpositionedAdmin->syncRoles(['admin']);

    Livewire::actingAs($unpositionedAdmin)
        ->test(RenewalApprovalQueue::class)
        ->assertForbidden();

    expect($request->fresh()->status)->toBe('pending_review');

    // Authorized head sees quickApprove & Review in pending mode, and approves in 1 click
    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->assertSee('wire:click="quickApprove('.$request->id.')"', false)
        ->assertSee('wire:click="openReview('.$request->id.')"', false)
        ->call('quickApprove', $request->id)
        ->assertHasNoErrors();

    expect($oldCor->fresh()->status)->toBe('verified')
        ->and($gradeslip->fresh()->status)->toBe('verified')
        ->and($request->fresh()->status)->toBe('approved')
        ->and($request->fresh()->scholarshipVoucher)->not->toBeNull();

    // History mode hides quickApprove button and rejects quickApprove calls
    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('setViewMode', 'history')
        ->assertDontSee('wire:click="quickApprove('.$request->id.')"', false)
        ->call('quickApprove', $request->id)
        ->assertHasErrors('application');
});

test('a rejected renewal document returns the request to correction and blocks approval until resubmission', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-3');
    $student = quickRenewalUser('student', 'QUICK-STU-3');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();
    $request = createQuickRenewalRequest($student, $rules, $window);
    seedCompleteRenewalCompliance($student, $head);
    [$oldCor, $gradeslip] = attachPendingRenewalDocs($request, $student);

    app(ScholarshipApplicationService::class)->verifyRenewalDocument(
        $oldCor,
        $head,
        'rejected',
        'Blurry scan',
    );

    expect($oldCor->fresh()->status)->toBe('rejected')
        ->and($gradeslip->fresh()->status)->toBe('pending')
        ->and($request->fresh()->status)->toBe('draft');

    expect(fn () => app(ScholarshipReviewService::class)->approveRenewal($request->fresh(), $head))
        ->toThrow(ValidationException::class);

    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->assertDontSee($student->name);

    expect($oldCor->fresh()->status)->toBe('rejected')
        ->and($gradeslip->fresh()->status)->toBe('pending')
        ->and($request->fresh()->status)->toBe('draft');
});

test('verifyAllAndApprove rolls back document verification if approveRenewal throws ValidationException', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-4');
    $student = quickRenewalUser('student', 'QUICK-STU-4');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();
    $request = createQuickRenewalRequest($student, $rules, $window);
    // Missing gratis hours -> approveRenewal will throw ValidationException
    seedCompleteRenewalCompliance($student, $head, includeGratis: false);
    [$oldCor, $gradeslip] = attachPendingRenewalDocs($request, $student);

    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('openReview', $request->id)
        ->call('verifyAllAndApprove')
        ->assertHasErrors('application');

    expect($oldCor->fresh()->status)->toBe('pending')
        ->and($gradeslip->fresh()->status)->toBe('pending')
        ->and($request->fresh()->status)->toBe('pending_review')
        ->and($request->fresh()->scholarshipVoucher)->toBeNull();
});

test('approver without scholarship.documents.review gets 403 on pending docs and succeeds when docs are verified', function (): void {
    // Give approver renewal.requests.approve + scholar_head position, WITHOUT scholarship.documents.review
    $adminRole = Role::findByName('admin', 'web');
    $adminRole->revokePermissionTo('scholarship.documents.review');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-5');
    $verifier = quickRenewalUser('student', 'QUICK-VERIFIER-5');
    $verifier->givePermissionTo('scholarship.documents.review');
    $verifier = $verifier->fresh();
    $student = quickRenewalUser('student', 'QUICK-STU-5');
    $rules = quickRenewalRules($verifier);
    $window = quickRenewalWindow();
    $request = createQuickRenewalRequest($student, $rules, $window);
    seedCompleteRenewalCompliance($student, $verifier);
    [$oldCor, $gradeslip] = attachPendingRenewalDocs($request, $student);

    // Pending docs -> 403
    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('quickApprove', $request->id)
        ->assertForbidden();

    expect($oldCor->fresh()->status)->toBe('pending')
        ->and($gradeslip->fresh()->status)->toBe('pending')
        ->and($request->fresh()->status)->toBe('pending_review');

    // Verify docs via assistant who has scholarship.documents.review
    $appService = app(ScholarshipApplicationService::class);
    $appService->verifyRenewalDocument($oldCor, $verifier, 'verified');
    $appService->verifyRenewalDocument($gradeslip, $verifier, 'verified');

    // Now approver without scholarship.documents.review succeeds
    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('quickApprove', $request->id)
        ->assertHasNoErrors();

    expect($request->fresh()->status)->toBe('approved')
        ->and($request->fresh()->scholarshipVoucher)->not->toBeNull();
});

test('bulk selection and bulkApprove auto-verify awaiting_verification renewals whose only blocker is pending documents while skipping rejected or incomplete rows', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-6');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();

    // 1. Awaiting verification ONLY due to pending docs -> should be selected & approved
    $studentPendingDocs = quickRenewalUser('student', 'QUICK-STU-6A');
    $reqPendingDocs = createQuickRenewalRequest($studentPendingDocs, $rules, $window);
    seedCompleteRenewalCompliance($studentPendingDocs, $head);
    [$docA1, $docA2] = attachPendingRenewalDocs($reqPendingDocs, $studentPendingDocs);

    // 2. Rejected document -> should NOT be selected / should be skipped
    $studentRejectedDoc = quickRenewalUser('student', 'QUICK-STU-6B');
    $reqRejectedDoc = createQuickRenewalRequest($studentRejectedDoc, $rules, $window);
    seedCompleteRenewalCompliance($studentRejectedDoc, $head);
    [$docB1, $docB2] = attachPendingRenewalDocs($reqRejectedDoc, $studentRejectedDoc);
    app(ScholarshipApplicationService::class)->verifyRenewalDocument($docB1, $head, 'rejected', 'Invalid');

    // 3. Pending docs PLUS missing gratis hours -> should NOT be selected / should be skipped
    $studentIncomplete = quickRenewalUser('student', 'QUICK-STU-6C');
    $reqIncomplete = createQuickRenewalRequest($studentIncomplete, $rules, $window);
    seedCompleteRenewalCompliance($studentIncomplete, $head, includeGratis: false);
    [$docC1, $docC2] = attachPendingRenewalDocs($reqIncomplete, $studentIncomplete);

    // Test selectPage
    $component = Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->set('selectPage', true);

    expect($component->get('selectedItemIds'))
        ->toEqualCanonicalizing([$reqPendingDocs->id, $reqIncomplete->id]);

    // Test selectAllFiltered with awaiting_verification filter + bulkApprove
    $component
        ->set('readinessFilter', 'awaiting_verification')
        ->call('selectAllFiltered')
        ->assertHasNoErrors()
        ->call('bulkApprove')
        ->assertHasNoErrors();

    expect($reqPendingDocs->fresh()->status)->toBe('approved')
        ->and($docA1->fresh()->status)->toBe('verified')
        ->and($docA2->fresh()->status)->toBe('verified')
        ->and($reqPendingDocs->fresh()->scholarshipVoucher)->not->toBeNull()
        ->and($reqRejectedDoc->fresh()->status)->toBe('draft')
        ->and($docB1->fresh()->status)->toBe('rejected')
        ->and($docB2->fresh()->status)->toBe('pending')
        ->and($reqIncomplete->fresh()->status)->toBe('pending_review')
        ->and($docC1->fresh()->status)->toBe('pending')
        ->and($docC2->fresh()->status)->toBe('pending');
});

test('approve auto-verifies pending documents and approves the renewal in one click', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-7');
    $student = quickRenewalUser('student', 'QUICK-STU-7');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();
    $request = createQuickRenewalRequest($student, $rules, $window);
    seedCompleteRenewalCompliance($student, $head);
    [$oldCor, $gradeslip] = attachPendingRenewalDocs($request, $student);

    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('openReview', $request->id)
        ->assertSee('wire:click="approve"', false)
        ->assertSee('Approve &amp; Next', false)
        ->assertDontSee('Verify All & Approve')
        ->assertDontSee('showConfirmApproveModal', false)
        ->call('approve')
        ->assertHasNoErrors()
        ->assertSet('showReviewModal', false);

    expect($oldCor->fresh()->status)->toBe('verified')
        ->and($gradeslip->fresh()->status)->toBe('verified')
        ->and($request->fresh()->status)->toBe('approved')
        ->and($request->fresh()->scholarshipVoucher)->not->toBeNull();
});

test('approveAndNext approves current request, advances to next pending request, and closes when none remain', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-8');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();

    $student1 = quickRenewalUser('student', 'QUICK-STU-8A');
    $request1 = createQuickRenewalRequest($student1, $rules, $window);
    seedCompleteRenewalCompliance($student1, $head);
    [$doc1A, $doc1B] = attachPendingRenewalDocs($request1, $student1);

    $student2 = quickRenewalUser('student', 'QUICK-STU-8B');
    $request2 = createQuickRenewalRequest($student2, $rules, $window);
    seedCompleteRenewalCompliance($student2, $head);
    [$doc2A, $doc2B] = attachPendingRenewalDocs($request2, $student2);

    $component = Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('openReview', $request1->id)
        ->assertSee('wire:click="approveAndNext"', false)
        ->call('approveAndNext')
        ->assertHasNoErrors()
        ->assertSet('showReviewModal', true)
        ->assertSet('reviewingItem.id', $request2->id)
        ->assertDispatched('toast', message: 'Renewal approved. Loaded next pending request.', type: 'success');

    expect($request1->fresh()->status)->toBe('approved')
        ->and($doc1A->fresh()->status)->toBe('verified')
        ->and($doc1B->fresh()->status)->toBe('verified')
        ->and($request2->fresh()->status)->toBe('pending_review');

    $component
        ->call('approveAndNext')
        ->assertHasNoErrors()
        ->assertSet('showReviewModal', false)
        ->assertSet('reviewingItem', null)
        ->assertDispatched('toast', message: 'Renewal approved. No more pending requests in this view.', type: 'success');

    expect($request2->fresh()->status)->toBe('approved')
        ->and($doc2A->fresh()->status)->toBe('verified')
        ->and($doc2B->fresh()->status)->toBe('verified');
});

test('scholarship.documents.file returns clean 422 HTML instead of 500 when RenewalDocument provider_key fails decryption', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-9');
    $student = quickRenewalUser('student', 'QUICK-STU-9');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();
    $request = createQuickRenewalRequest($student, $rules, $window);
    [$oldCor] = attachPendingRenewalDocs($request, $student);

    DB::table('renewal_documents')
        ->where('id', $oldCor->id)
        ->update(['provider_key' => 'corrupted-unencrypted-or-wrong-app-key-payload']);

    $response = $this->actingAs($head)
        ->get(route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $oldCor->id]));

    $response->assertStatus(422)
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('Document preview unavailable (file key mismatch or corrupted record).');
});

test('review renewal modal renders compact zero-scroll 2-column layout with collapsible snapshot and sticky footer', function (): void {
    $head = quickRenewalUser('scholarship_head', 'QUICK-HEAD-10');
    $student = quickRenewalUser('student', 'QUICK-STU-10');
    $rules = quickRenewalRules($head);
    $window = quickRenewalWindow();
    $request = createQuickRenewalRequest($student, $rules, $window);
    seedCompleteRenewalCompliance($student, $head);
    [$oldCor, $gradeslip] = attachPendingRenewalDocs($request, $student);
    $documentService = app(ScholarshipApplicationService::class);
    $documentService->verifyRenewalDocument($oldCor, $head, 'verified');
    $documentService->verifyRenewalDocument($gradeslip, $head, 'verified');

    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('openReview', $request->id)
        ->assertSet('showReviewModal', true)
        ->assertSee('h-full min-h-0 flex-col', false)
        ->assertSee('lg:grid-cols-12', false)
        ->assertSee('lg:col-span-5', false)
        ->assertSee('lg:col-span-7', false)
        ->assertSee('data-renewal-review-modal', false)
        ->assertSee('data-renewal-readiness', false)
        ->assertSee('data-renewal-current-evidence', false)
        ->assertSee('data-renewal-document-preview', false)
        ->assertSee('data-renewal-decision', false)
        ->assertSee('Ready for approval')
        ->assertSee('<details', false)
        ->assertSee('Submitted snapshot')
        ->assertSee('Current evidence')
        ->assertDontSee('Compliance Checklist')
        ->assertSee('Return to queue');
});
