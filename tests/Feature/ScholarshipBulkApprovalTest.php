<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\DevotionNotebookQueue;
use App\Livewire\ReviewQueues\GradeSlipQueue;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\CaregroupAttendance;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\StudentDutyAssignment;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function bulkApprovalUser(string $role, string $code): User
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

function bulkApprovalRules(User $publisher, string $purpose): ScholarshipRuleSet
{
    return ScholarshipRuleSet::createPublished(
        AcademicTerm::activeId(),
        $purpose,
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

function bulkApprovalSnapshot(ScholarshipRuleSet $rules, string $purpose): array
{
    return [
        'purpose' => $purpose,
        'term_id' => AcademicTerm::activeId(),
        'rule_set' => $rules->snapshot(),
        'evaluated_at' => now()->toIso8601String(),
        'policy_pending' => false,
        'requirements_complete' => true,
        'requirements' => [],
    ];
}

function bulkUpdatingApplication(User $student, ScholarshipRuleSet $rules): UpdatingApplication
{
    $purpose = (string) $rules->purpose;
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    return UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => bulkApprovalSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);
}

function bulkCompleteEvidence(User $student, User $verifier, ?RenewalRequest $request = null): void
{
    $term = AcademicTerm::active();
    $assignment = StudentDutyAssignment::query()->firstOrCreate(
        ['student_id' => $student->id, 'academic_term_id' => $term->id],
        ['duty_type' => 'advance_duty', 'paper_reference' => 'ADV-BULK-001'],
    );

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $term->id,
            'title' => 'Bulk Fellowship '.$index,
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
            'academic_term_id' => $term->id,
            'meeting_date' => now()->subDays($index)->toDateString(),
            'attended' => true,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 4) as $month) {
        DevotionVerification::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'month_number' => $month,
            'status' => 'verified',
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'source' => 'cell_leader',
        ]);
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'gwa' => 2.50,
    ]);

    if ($request === null) {
        return;
    }

    foreach (['old_cor', 'gradeslip'] as $type) {
        RenewalDocument::query()->create([
            'renewal_request_id' => $request->id,
            'type' => $type,
            'original_name' => $type.'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'checksum' => hash('sha256', 'bulk-'.$type),
            'provider' => 'filesystem',
            'provider_key' => 'bulk/'.$type.'.pdf',
            'provider_metadata' => [],
            'status' => 'verified',
            'submitted_by' => $student->id,
            'reviewed_by' => $verifier->id,
            'reviewed_at' => now(),
        ]);
    }
}

test('bulk Updating approval reuses live checks and reports partial results', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-ASSISTANT');
    $completeStudent = bulkApprovalUser('student', 'BULK-COMPLETE');
    $incompleteStudent = bulkApprovalUser('student', 'BULK-INCOMPLETE');
    $rules = bulkApprovalRules($assistant, ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $complete = bulkUpdatingApplication($completeStudent, $rules);
    $incomplete = bulkUpdatingApplication($incompleteStudent, $rules);
    bulkCompleteEvidence($completeStudent, $assistant);

    $result = app(ScholarshipReviewService::class)->bulkApproveUpdating(
        [$complete->id, $incomplete->id, $complete->id],
        $assistant,
    );

    expect($result['approved'])->toHaveCount(1)
        ->and($result['approved'][0]['id'])->toBe($complete->id)
        ->and($result['skipped'])->toHaveCount(1)
        ->and($result['skipped'][0]['id'])->toBe($incomplete->id)
        ->and($result['skipped'][0]['reason'])->toContain('requirements')
        ->and($complete->fresh()->status)->toBe('approved')
        ->and($incomplete->fresh()->status)->toBe('pending_review')
        ->and(AuditLog::query()->where('action', 'updating_approved')->where('target_id', $complete->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'scholarship_bulk_approval_skipped')->where('target_id', $incomplete->id)->exists())->toBeTrue();
});

test('bulk Renewal approval is head-only and still issues one voucher per approved request', function (): void {
    $head = bulkApprovalUser('scholarship_head', 'BULK-HEAD');
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-RENEWAL-ASST');
    $student = bulkApprovalUser('student', 'BULK-RENEWAL-STUDENT');
    $purpose = ScholarshipApplicationPurpose::Renewal->value;
    $rules = bulkApprovalRules($head, $purpose);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => bulkApprovalSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);
    bulkCompleteEvidence($student, $head, $request);

    expect(fn (): array => app(ScholarshipReviewService::class)->bulkApproveRenewal([$request->id], $assistant))
        ->toThrow(HttpException::class);

    $result = app(ScholarshipReviewService::class)->bulkApproveRenewal([$request->id, $request->id], $head);

    expect($result['approved'])->toHaveCount(1)
        ->and($result['approved'][0]['id'])->toBe($request->id)
        ->and($request->fresh()->status)->toBe('approved')
        ->and($request->fresh()->scholarshipVoucher)->not->toBeNull();

    $retry = app(ScholarshipReviewService::class)->bulkApproveRenewal([$request->id], $head);

    expect($retry['approved'])->toBeEmpty()
        ->and($retry['skipped'])->toHaveCount(1)
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $request->id)->count())->toBe(1);
});

test('Updating bulk selection is limited to ready records in the current filtered scope', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-UI-ASSISTANT');
    $student = bulkApprovalUser('student', 'BULK-UI-STUDENT');
    $rules = bulkApprovalRules($assistant, ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $application = bulkUpdatingApplication($student, $rules);
    bulkCompleteEvidence($student, $assistant);

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->call('selectAllFiltered')
        ->assertSet('bulkSelectionMode', 'filtered')
        ->assertSet('bulkSelectionTotal', 1)
        ->assertSet('selectedItemIds', [])
        ->call('prepareBulkApproval')
        ->assertSet('showBulkApprovalModal', true)
        ->call('bulkApprove')
        ->assertSet('bulkResult.approved.0.id', $application->id)
        ->assertSet('showBulkApprovalModal', false);

    $pending = bulkUpdatingApplication(
        bulkApprovalUser('student', 'BULK-UI-OUTSIDE'),
        $rules,
    );

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->set('search', 'no matching scholar')
        ->set('selectedItemIds', [$pending->id])
        ->call('bulkApprove')
        ->assertSet('bulkResult.skipped.0.reason', 'The selected record is outside the current filtered result set.');

    expect($pending->fresh()->status)->toBe('pending_review');
});

test('filtered bulk selection evaluates candidates in bounded cursor batches', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-CURSOR-ASSISTANT');
    $rules = bulkApprovalRules($assistant, ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $applications = collect(range(1, 26))
        ->map(function (int $index) use ($rules): UpdatingApplication {
            return bulkUpdatingApplication(
                bulkApprovalUser('student', 'BULK-CURSOR-'.$index),
                $rules,
            );
        });
    bulkCompleteEvidence($applications->first()->user, $assistant);

    $component = Livewire::actingAs($assistant)->test(UpdatingApprovalQueue::class);
    $component
        ->call('selectAllFiltered')
        ->assertSet('bulkSelectionMode', 'filtered')
        ->assertSet('bulkSelectionTotal', 26)
        ->assertSet('selectedItemIds', [])
        ->call('prepareBulkApproval')
        ->call('bulkApprove')
        ->assertSet('bulkApprovalInProgress', true)
        ->assertSet('bulkResult.processed', 25)
        ->assertSet('bulkResult.pending', 1)
        ->assertCount('selectedItemIds', 0)
        ->assertCount('bulkResult.approved', 1)
        ->call('bulkApprove')
        ->assertSet('bulkApprovalInProgress', false)
        ->assertSet('bulkResult.processed', 26)
        ->assertSet('bulkResult.pending', 0)
        ->assertCount('bulkResult.approved', 1);

    expect($applications->first()->fresh()->status)->toBe('approved')
        ->and($applications->slice(1)->every(fn (UpdatingApplication $application): bool => $application->fresh()->status === 'pending_review'))->toBeTrue();
});

test('bulk approval processes large selections in resumable chunks', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-CHUNK-ASSISTANT');
    $rules = bulkApprovalRules($assistant, ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $applicationIds = collect(range(1, 26))
        ->map(function (int $index) use ($rules): int {
            return bulkUpdatingApplication(
                bulkApprovalUser('student', 'BULK-CHUNK-'.$index),
                $rules,
            )->id;
        })
        ->all();

    $component = Livewire::actingAs($assistant)->test(UpdatingApprovalQueue::class);
    $component
        ->set('selectedItemIds', $applicationIds)
        ->call('bulkApprove')
        ->assertSet('bulkApprovalInProgress', true)
        ->assertSet('bulkResult.processed', 25)
        ->assertSet('bulkResult.pending', 1);

    $component
        ->call('bulkApprove')
        ->assertSet('bulkApprovalInProgress', false)
        ->assertSet('bulkResult.processed', 26)
        ->assertSet('bulkResult.pending', 0)
        ->assertCount('bulkResult.skipped', 26);
});

test('Renewal bulk controls are hidden from Assistant and visible to the final approver', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-CONTROL-ASST');
    $head = bulkApprovalUser('scholarship_head', 'BULK-CONTROL-HEAD');

    Livewire::actingAs($assistant)
        ->test(RenewalApprovalQueue::class)
        ->assertDontSee('wire:click="prepareBulkApproval"', false);

    $headComponent = Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->assertDontSee('Bulk action', false)
        ->set('selectedItemIds', [101, 102]);

    $headComponent
        ->assertSee('Bulk action', false)
        ->assertSee('wire:click="prepareBulkApproval"', false)
        ->assertSee('Manual bulk approval (matching filters)', false)
        ->assertDontSee('Approve All Ready', false);
});

test('existing approval-ready actions live inside the review queue bulk menus', function (): void {
    $reviewer = bulkApprovalUser('superadmin', 'BULK-READY-MENU-REVIEWER');

    foreach ([GradeSlipQueue::class, DevotionNotebookQueue::class] as $queue) {
        $bulkLabel = $queue === GradeSlipQueue::class
            ? 'Verify pending (matching filters)'
            : 'Approve pending (matching filters)';

        Livewire::actingAs($reviewer)
            ->test($queue)
            ->set('selectedItemIds', [101, 102])
            ->assertSee('Bulk action', false)
            ->assertSee($bulkLabel, false)
            ->assertDontSee('Approve All Ready', false);
    }
});

test('bulk action dropdown opens only after two records are selected', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-DROPDOWN-ASSISTANT');
    $firstStudent = bulkApprovalUser('student', 'BULK-DROPDOWN-FIRST');
    $secondStudent = bulkApprovalUser('student', 'BULK-DROPDOWN-SECOND');
    $rules = bulkApprovalRules($assistant, ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $first = bulkUpdatingApplication($firstStudent, $rules);
    $second = bulkUpdatingApplication($secondStudent, $rules);

    $component = Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->assertDontSee('Bulk action', false)
        ->assertDontSee('Approve all ready', false)
        ->set('selectedItemIds', [$first->id])
        ->assertSee('Select at least one more review item to open bulk actions.', false)
        ->assertDontSee('Bulk action', false)
        ->set('selectedItemIds', [$first->id, $second->id]);

    $component
        ->assertSee('Bulk action', false)
        ->assertSee('Deselect all', false)
        ->assertSee('Approve selected', false)
        ->assertSee('Manual bulk approval (matching filters)', false);
});

test('filtered bulk approval honors the active readiness filter', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-READINESS-ASSISTANT');
    $readyStudent = bulkApprovalUser('student', 'BULK-READINESS-READY');
    $blockedStudent = bulkApprovalUser('student', 'BULK-READINESS-BLOCKED');
    $rules = bulkApprovalRules($assistant, ScholarshipApplicationPurpose::UpdatingMidterm->value);
    $ready = bulkUpdatingApplication($readyStudent, $rules);
    $blocked = bulkUpdatingApplication($blockedStudent, $rules);
    bulkCompleteEvidence($readyStudent, $assistant);

    $component = Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->set('readinessFilter', 'ready')
        ->call('selectAllFiltered')
        ->assertSet('bulkSelectionMode', 'filtered')
        ->assertSet('bulkSelectionTotal', 1)
        ->call('prepareBulkApproval')
        ->call('bulkApprove')
        ->assertSet('bulkResult.requested', 1)
        ->assertSet('bulkResult.processed', 1)
        ->assertSet('bulkResult.pending', 0)
        ->assertCount('bulkResult.approved', 1)
        ->assertCount('bulkResult.skipped', 0);

    expect($ready->fresh()->status)->toBe('approved')
        ->and($blocked->fresh()->status)->toBe('pending_review');
});

test('changing the readiness filter clears an active filtered selection scope', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-RESET-ASSISTANT');
    $student = bulkApprovalUser('student', 'BULK-RESET-STUDENT');
    $rules = bulkApprovalRules($assistant, ScholarshipApplicationPurpose::UpdatingMidterm->value);
    bulkUpdatingApplication($student, $rules);

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->call('selectAllFiltered')
        ->assertSet('bulkSelectionMode', 'filtered')
        ->set('readinessFilter', 'ready')
        ->assertSet('bulkSelectionMode', 'manual')
        ->assertSet('bulkSelectionCursor', null)
        ->assertSet('bulkPendingIds', [])
        ->assertSet('selectedItemIds', []);
});

test('Updating queue renders the reference-style bulk selection scope controls', function (): void {
    $assistant = bulkApprovalUser('scholarship_assistant', 'BULK-PRESENTATION-ASSISTANT');
    $firstStudent = bulkApprovalUser('student', 'BULK-PRESENTATION-FIRST');
    $secondStudent = bulkApprovalUser('student', 'BULK-PRESENTATION-SECOND');
    $rules = bulkApprovalRules($assistant, ScholarshipApplicationPurpose::UpdatingMidterm->value);
    bulkUpdatingApplication($firstStudent, $rules);
    bulkUpdatingApplication($secondStudent, $rules);
    bulkCompleteEvidence($firstStudent, $assistant);
    bulkCompleteEvidence($secondStudent, $assistant);

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->set('selectPage', true)
        ->assertSee('data-bulk-selection-scope', false)
        ->assertSee('Bulk action', false)
        ->assertSee('Select all matching', false)
        ->assertSee('Deselect', false);
});
