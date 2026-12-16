<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function reviewWorkspaceUser(string $role, string $code): User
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

function reviewWorkspaceRuleSet(User $publisher, string $purpose): ScholarshipRuleSet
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

function reviewWorkspaceCycle(string $purpose): ScholarshipCycle
{
    return ScholarshipCycle::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
}

function reviewWorkspaceSnapshot(ScholarshipRuleSet $rules, string $purpose): array
{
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
        ],
    ];
}

test('updating review exposes immutable snapshot context and current compliance evidence', function (): void {
    $assistant = reviewWorkspaceUser('scholarship_assistant', 'REVIEW-ASSISTANT');
    $student = reviewWorkspaceUser('student', 'REVIEW-STUDENT');
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = reviewWorkspaceRuleSet($assistant, $purpose);
    $cycle = reviewWorkspaceCycle($purpose);
    $application = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => reviewWorkspaceSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->call('openReview', $application->id)
        ->assertSet('showReviewModal', true)
        ->assertSet('reviewEvidence.application.rule_version', $rules->version)
        ->assertSet('reviewEvidence.application.snapshot_status', 'Eligible at submission')
        ->assertSet('reviewEvidence.current_requirements.gratis_hours.required', 60)
        ->assertSet('reviewEvidence.current_requirements.fellowship.required', 4)
        ->assertSet('reviewEvidence.current_requirements.caregroup.required', 8)
        ->assertSet('reviewEvidence.current_requirements.devotion.required', 4)
        ->assertSee('data-updating-review-modal', false)
        ->assertSee('grc-review-workspace-modal', false)
        ->assertSee('lg:grid-cols-12', false)
        ->assertSee('lg:col-span-5', false)
        ->assertSee('lg:col-span-7', false)
        ->assertSee('data-updating-readiness', false)
        ->assertSee('data-updating-current-evidence', false)
        ->assertSee('data-updating-snapshot', false)
        ->assertSee('data-updating-application-context', false)
        ->assertSee('data-updating-decision', false)
        ->assertSee('<details', false)
        ->assertSee('wire:click="prepareRejection"', false)
        ->assertSee('wire:target="prepareRejection"', false)
        ->assertSee('wire:target="approve"', false)
        ->assertSee('wire:click="closeReview"', false)
        ->assertSee('Application summary')
        ->assertSee('Submitted snapshot')
        ->assertSee('Current evidence')
        ->assertSee('Decision');
});

test('review context flags malformed submitted snapshots instead of treating them as policy pending', function (): void {
    $assistant = reviewWorkspaceUser('scholarship_assistant', 'REVIEW-MALFORMED-ASSISTANT');
    $student = reviewWorkspaceUser('student', 'REVIEW-MALFORMED-STUDENT');
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = reviewWorkspaceRuleSet($assistant, $purpose);
    $application = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'scholarship_cycle_id' => reviewWorkspaceCycle($purpose)->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => ['requirements_complete' => true],
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->call('openReview', $application->id)
        ->assertSet('reviewEvidence.application.snapshot_integrity', 'malformed')
        ->assertSet('reviewEvidence.application.snapshot_status', 'Submitted snapshot incomplete')
        ->assertSee('Submitted snapshot incomplete');
});

test('review evidence keeps pending attendance verification incomplete', function (): void {
    $assistant = reviewWorkspaceUser('scholarship_assistant', 'REVIEW-PENDING-ASSISTANT');
    $student = reviewWorkspaceUser('student', 'REVIEW-PENDING-STUDENT');
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = reviewWorkspaceRuleSet($assistant, $purpose);
    $termId = AcademicTerm::activeId();

    for ($index = 1; $index <= 4; $index++) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $termId,
            'title' => "Review Fellowship {$index}",
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);

        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
        ]);
    }

    for ($index = 1; $index <= 8; $index++) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'meeting_date' => now()->subDays($index)->toDateString(),
            'attended' => true,
        ]);
    }

    $application = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'scholarship_cycle_id' => reviewWorkspaceCycle($purpose)->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => reviewWorkspaceSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->call('openReview', $application->id)
        ->assertSet('reviewEvidence.current_requirements.fellowship.status', 'pending_verification')
        ->assertSet('reviewEvidence.current_requirements.fellowship.is_complete', false)
        ->assertSet('reviewEvidence.current_requirements.caregroup.status', 'pending_verification')
        ->assertSet('reviewEvidence.current_requirements.caregroup.is_complete', false);
});

test('review evidence retains an older rule version after a newer version is published', function (): void {
    $assistant = reviewWorkspaceUser('scholarship_assistant', 'REVIEW-HISTORY-ASSISTANT');
    $student = reviewWorkspaceUser('student', 'REVIEW-HISTORY-STUDENT');
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $oldRules = reviewWorkspaceRuleSet($assistant, $purpose);
    $application = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'scholarship_cycle_id' => reviewWorkspaceCycle($purpose)->id,
        'scholarship_rule_set_id' => $oldRules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $oldRules->snapshot(),
        'evaluation_snapshot' => reviewWorkspaceSnapshot($oldRules, $purpose),
        'submitted_at' => now(),
    ]);

    $newRules = ScholarshipRuleSet::createPublished(
        AcademicTerm::activeId(),
        $purpose,
        [
            'gratis_required_hours' => 90,
            'fellowship_required_count' => 5,
            'caregroup_required_count' => 9,
            'devotion_required_months' => 5,
            'maximum_gwa' => 2.25,
            'configuration' => ['approval_policy' => 'confirmed'],
        ],
        $assistant->id,
    );

    expect($newRules->version)->toBeGreaterThan($oldRules->version);

    Livewire::actingAs($assistant)
        ->test(UpdatingApprovalQueue::class)
        ->call('openReview', $application->id)
        ->assertSet('reviewEvidence.application.rule_version', $oldRules->version)
        ->assertSet('reviewEvidence.current_requirements.gratis_hours.required', 60)
        ->assertSet('reviewEvidence.current_requirements.fellowship.required', 4);
});

test('renewal review exposes protected document statuses in the shared evidence context', function (): void {
    $head = reviewWorkspaceUser('scholarship_head', 'REVIEW-HEAD');
    $student = reviewWorkspaceUser('student', 'REVIEW-RENEWAL-STUDENT');
    $purpose = ScholarshipApplicationPurpose::Renewal->value;
    $rules = reviewWorkspaceRuleSet($head, $purpose);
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
        'scholarship_cycle_id' => reviewWorkspaceCycle($purpose)->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => reviewWorkspaceSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);
    RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'old_cor',
        'original_name' => 'old-cor.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => hash('sha256', 'old-cor'),
        'provider' => 'filesystem',
        'provider_key' => 'review/old-cor.pdf',
        'provider_metadata' => [],
        'status' => 'pending',
        'submitted_by' => $student->id,
    ]);
    RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'gradeslip',
        'original_name' => 'renewal-gradeslip.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => hash('sha256', 'renewal-gradeslip'),
        'provider' => 'filesystem',
        'provider_key' => 'review/renewal-gradeslip.pdf',
        'provider_metadata' => [],
        'status' => 'pending',
        'submitted_by' => $student->id,
    ]);
    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'submission_date' => now()->toDateString(),
        'file_path' => 'legacy/gradeslip.pdf',
        'status' => 'verified',
        'gwa' => 1.75,
    ]);

    $component = Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('openReview', $request->id)
        ->assertSet('showReviewModal', true)
        ->assertSet('reviewEvidence.application.rule_version', $rules->version)
        ->assertSet('reviewEvidence.documents', fn (array $documents): bool => collect($documents)->contains(
            fn (array $document): bool => $document['type'] === 'old_cor' && $document['status'] === 'pending',
        ))
        ->assertSet('reviewEvidence.current_requirements.academic.status', 'pending_verification')
        ->assertSet('reviewEvidence.current_requirements.academic.required', 1)
        ->assertSee('Application summary')
        ->assertSee('Current evidence')
        ->assertSee('Open protected document')
        ->assertSee('Return to queue');

    $html = $component->html();
    $document = new DOMDocument;
    $previousErrorHandling = libxml_use_internal_errors(true);
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_use_internal_errors($previousErrorHandling);
    $xpath = new DOMXPath($document);

    expect($xpath->query('//div[@data-renewal-document-preview-modal]')?->length)
        ->toBe(1)
        ->and($xpath->query('//button[contains(normalize-space(.), "View Grade Slip")]')?->length)
        ->toBe(1)
        ->and($xpath->query('//button[contains(normalize-space(.), "View Old COR")]')?->length)
        ->toBe(1)
        ->and($xpath->query('//a[contains(normalize-space(.), "View Grade Slip")]')?->length)
        ->toBe(0)
        ->and($xpath->query('//a[contains(normalize-space(.), "View Old COR")]')?->length)
        ->toBe(0);
});

test('review queues apply status filters through the shared filter control', function (): void {
    $head = reviewWorkspaceUser('scholarship_head', 'REVIEW-FILTER-HEAD');
    $student = reviewWorkspaceUser('student', 'REVIEW-FILTER-STUDENT');
    $purpose = ScholarshipApplicationPurpose::Renewal->value;
    $rules = reviewWorkspaceRuleSet($head, $purpose);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'renewal_window_id' => RenewalWindow::query()->create([
            'academic_term_id' => AcademicTerm::activeId(),
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDay(),
            'is_active' => true,
        ])->id,
        'scholarship_cycle_id' => reviewWorkspaceCycle($purpose)->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => reviewWorkspaceSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('setFilter', 'statusFilter', 'pending_review')
        ->assertSet('statusFilter', 'pending_review')
        ->assertSee($student->user_code);

    expect($request->fresh()->status)->toBe('pending_review');
});
