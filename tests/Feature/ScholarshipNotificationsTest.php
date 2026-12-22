<?php

use App\Events\RenewalApproved;
use App\Events\RenewalDocumentRejected;
use App\Events\RenewalRejected;
use App\Events\StudentDutyAssigned;
use App\Events\UpdatingApproved;
use App\Events\UpdatingRejected;
use App\Events\VoucherIssued;
use App\Events\VoucherRedeemed;
use App\Events\VoucherVoided;
use App\Listeners\NotifyStudentOfDutyAssignment;
use App\Listeners\NotifyStudentOfRenewalDecision;
use App\Listeners\NotifyStudentOfRenewalDocumentRejection;
use App\Listeners\NotifyStudentOfUpdatingDecision;
use App\Listeners\NotifyStudentOfVoucherEvent;
use App\Livewire\StudentApplicationsHub;
use App\Models\AcademicTerm;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\StudentDutyAssignment;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\ScholarshipApplicationReadinessService;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipReviewDigestService;
use App\Services\ScholarshipReviewService;
use App\Services\ScholarshipVoucherService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as FrameworkEventServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('scholarship events are wired to database notification listeners', function (): void {
    $provider = collect(app()->getProviders(FrameworkEventServiceProvider::class))->first();
    $listeners = $provider->discoverEvents();

    expect($listeners)->toMatchArray([
        UpdatingApproved::class => [NotifyStudentOfUpdatingDecision::class.'@handle'],
        UpdatingRejected::class => [NotifyStudentOfUpdatingDecision::class.'@handle'],
        RenewalApproved::class => [NotifyStudentOfRenewalDecision::class.'@handle'],
        RenewalRejected::class => [NotifyStudentOfRenewalDecision::class.'@handle'],
        RenewalDocumentRejected::class => [NotifyStudentOfRenewalDocumentRejection::class.'@handle'],
        VoucherIssued::class => [NotifyStudentOfVoucherEvent::class.'@handle'],
        VoucherRedeemed::class => [NotifyStudentOfVoucherEvent::class.'@handle'],
        VoucherVoided::class => [NotifyStudentOfVoucherEvent::class.'@handle'],
        StudentDutyAssigned::class => [NotifyStudentOfDutyAssignment::class.'@handle'],
    ]);
});

test('each scholarship event listener sends one portal notification with the decision or reason', function (): void {
    Notification::fake();

    $student = User::factory()->create();
    $updating = new UpdatingApplication(['status' => 'approved']);
    $renewal = new RenewalRequest(['status' => 'approved']);
    $document = new RenewalDocument(['type' => 'old_cor', 'status' => 'rejected']);
    $voucher = new ScholarshipVoucher(['status' => 'issued']);
    $term = new AcademicTerm([
        'academic_year_start' => 2026,
        'academic_year_end' => 2027,
        'semester' => '1st Semester',
    ]);
    $assignment = new StudentDutyAssignment(['duty_type' => 'advance_duty']);
    $assignment->setRelation('academicTerm', $term);

    app(NotifyStudentOfUpdatingDecision::class)->handle(new UpdatingApproved($updating, $student));
    app(NotifyStudentOfUpdatingDecision::class)->handle(new UpdatingRejected($updating, $student, 'Missing grade slip'));
    app(NotifyStudentOfRenewalDecision::class)->handle(new RenewalApproved($renewal, $student));
    app(NotifyStudentOfRenewalDecision::class)->handle(new RenewalRejected($renewal, $student, 'Below required GWA'));
    app(NotifyStudentOfRenewalDocumentRejection::class)->handle(new RenewalDocumentRejected($document, $student, 'Unreadable scan'));
    app(NotifyStudentOfVoucherEvent::class)->handle(new VoucherIssued($voucher, $student));
    app(NotifyStudentOfVoucherEvent::class)->handle(new VoucherRedeemed($voucher, $student));
    app(NotifyStudentOfVoucherEvent::class)->handle(new VoucherVoided($voucher, $student, 'Duplicate issuance'));
    app(NotifyStudentOfDutyAssignment::class)->handle(new StudentDutyAssigned($assignment, $student));

    Notification::assertSentToTimes($student, StudentPortalNotification::class, 9);
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Updating application approved'
    );
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Updating application update'
            && str_contains($notification->message, 'Missing grade slip')
    );
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Renewal approved'
    );
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Renewal request update'
            && str_contains($notification->message, 'Below required GWA')
    );
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Renewal document rejected'
            && str_contains($notification->message, 'Unreadable scan')
    );
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Voucher issued'
    );
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Voucher redeemed'
    );
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Voucher voided'
            && str_contains($notification->message, 'Duplicate issuance')
    );
    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Duty assignment updated'
    );
});

test('scholarship lifecycle events defer dispatch until the surrounding transaction commits', function (): void {
    foreach ([
        UpdatingApproved::class,
        UpdatingRejected::class,
        RenewalApproved::class,
        RenewalRejected::class,
        RenewalDocumentRejected::class,
        VoucherIssued::class,
        VoucherRedeemed::class,
        VoucherVoided::class,
        StudentDutyAssigned::class,
    ] as $eventClass) {
        expect(is_subclass_of($eventClass, ShouldDispatchAfterCommit::class))->toBeTrue();
    }
});

test('renewal rejection publishes one decision event without a direct notification send', function (): void {
    Event::fake([RenewalRejected::class]);
    Notification::fake();

    $reviewer = User::factory()->create();
    assignTestPrimaryRole($reviewer, 'scholarship_head');
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $term = AcademicTerm::active();
    $rules = ScholarshipRuleSet::query()->firstOrFail();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(2),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => [],
        'compliance_snapshot' => [],
        'submitted_at' => now(),
    ]);

    app(ScholarshipReviewService::class)->reject($request, $reviewer, 'Missing requirement');

    Event::assertDispatchedTimes(RenewalRejected::class, 1);
    Event::assertDispatched(RenewalRejected::class, fn (RenewalRejected $event): bool => $event->student->is($student) && $event->reason === 'Missing requirement'
    );
    Notification::assertNotSentTo($student, StudentPortalNotification::class);
});

test('rejected renewal documents publish their review reason after the decision is audited', function (): void {
    Event::fake([RenewalDocumentRejected::class]);
    Notification::fake();

    $reviewer = User::factory()->create();
    assignTestPrimaryRole($reviewer, 'scholarship_head');
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $term = AcademicTerm::active();
    $rules = ScholarshipRuleSet::query()->firstOrFail();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(2),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => [],
        'compliance_snapshot' => [],
        'submitted_at' => now(),
    ]);
    $document = RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'gradeslip',
        'original_name' => 'gradeslip.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => str_repeat('c', 64),
        'provider' => 'local',
        'provider_key' => 'test/rejected-gradeslip.pdf',
        'status' => 'pending',
        'submitted_by' => $student->id,
    ]);

    app(ScholarshipApplicationService::class)->verifyRenewalDocument(
        $document,
        $reviewer,
        'rejected',
        'Unreadable scan',
    );

    Event::assertDispatchedTimes(RenewalDocumentRejected::class, 1);
    Event::assertDispatched(RenewalDocumentRejected::class, fn (RenewalDocumentRejected $event): bool => $event->student->is($student) && $event->reason === 'Unreadable scan'
    );
    Notification::assertNotSentTo($student, StudentPortalNotification::class);
});

test('voucher issue redemption and void each publish their lifecycle event once', function (): void {
    Event::fake([VoucherIssued::class, VoucherRedeemed::class, VoucherVoided::class]);
    Notification::fake();

    $reviewer = User::factory()->create();
    assignTestPrimaryRole($reviewer, 'scholarship_head');
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $secondStudent = User::factory()->create();
    assignTestPrimaryRole($secondStudent, 'student');
    $term = AcademicTerm::active();
    $rules = ScholarshipRuleSet::query()->firstOrFail();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(2),
        'is_active' => true,
    ]);
    $makeApprovedRequest = fn (User $owner): RenewalRequest => RenewalRequest::query()->create([
        'user_id' => $owner->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'approved',
        'rule_snapshot' => [],
        'compliance_snapshot' => [],
        'submitted_at' => now(),
    ]);

    $this->mock(ScholarshipReviewService::class)
        ->shouldReceive('assertRenewalReadyForFinalization')
        ->twice()
        ->andReturn([]);

    $service = app(ScholarshipVoucherService::class);
    $redeemedVoucher = $service->issueFor($makeApprovedRequest($student), $reviewer);
    $service->redeem($redeemedVoucher->code, $reviewer);
    $voidedVoucher = $service->issueFor($makeApprovedRequest($secondStudent), $reviewer);
    $service->void($voidedVoucher, $reviewer, 'Duplicate issuance');

    Event::assertDispatchedTimes(VoucherIssued::class, 2);
    Event::assertDispatchedTimes(VoucherRedeemed::class, 1);
    Event::assertDispatchedTimes(VoucherVoided::class, 1);
    Notification::assertNotSentTo($student, StudentPortalNotification::class);
    Notification::assertNotSentTo($secondStudent, StudentPortalNotification::class);
});

test('daily review digest counts pending and overdue records and reaches positioned reviewers only', function (): void {
    Notification::fake();

    $head = User::factory()->create();
    assignTestPrimaryRole($head, 'scholarship_head');
    $assistant = User::factory()->create(['scholarship_position' => 'assistant']);
    assignTestPrimaryRole($assistant, 'admin');
    $unpositionedAdmin = User::factory()->create();
    assignTestPrimaryRole($unpositionedAdmin, 'admin');
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $readyStudent = User::factory()->create();
    assignTestPrimaryRole($readyStudent, 'student');

    $term = AcademicTerm::active();
    $rules = ScholarshipRuleSet::query()->firstOrFail();
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => 'updating_midterm',
        'opens_at' => now()->subDays(8),
        'closes_at' => now()->addDays(2),
        'is_active' => true,
    ]);
    UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => [],
        'evaluation_snapshot' => [],
        'submitted_at' => now()->subDays(4),
    ]);

    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDays(5),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);
    $renewal = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending',
        'rule_snapshot' => [],
        'compliance_snapshot' => [],
        'submitted_at' => null,
    ]);
    $renewal->forceFill(['created_at' => now()->subDays(4)])->save();
    RenewalDocument::query()->create([
        'renewal_request_id' => $renewal->id,
        'type' => 'old_cor',
        'original_name' => 'cor.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => str_repeat('a', 64),
        'provider' => 'local',
        'provider_key' => 'test/cor.pdf',
        'status' => 'pending',
        'submitted_by' => $student->id,
    ]);

    RenewalRequest::query()->create([
        'user_id' => $readyStudent->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => [],
        'compliance_snapshot' => [],
        'submitted_at' => now(),
    ]);
    $this->mock(ScholarshipApplicationReadinessService::class)
        ->shouldReceive('evaluate')
        ->once()
        ->andReturn(['is_ready' => true]);

    $result = app(ScholarshipReviewDigestService::class)->send();

    expect($result)->toMatchArray([
        'updating' => 1,
        'documents' => 1,
        'renewals_ready' => 1,
        'overdue' => 2,
        'reviewers' => 2,
    ]);
    Notification::assertSentToTimes($head, StudentPortalNotification::class, 1);
    Notification::assertSentToTimes($assistant, StudentPortalNotification::class, 1);
    Notification::assertNotSentTo($unpositionedAdmin, StudentPortalNotification::class);
    Notification::assertNotSentTo($student, StudentPortalNotification::class);
    Notification::assertNotSentTo($readyStudent, StudentPortalNotification::class);
    Notification::assertSentTo($head, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => str_contains($notification->message, 'Pending Updating applications: 1')
            && str_contains($notification->message, 'Renewal documents to verify: 1')
            && str_contains($notification->message, 'Overdue items (3+ days): 2')
    );
});

test('review digest command is registered for the scheduler', function (): void {
    expect(Artisan::all())->toHaveKey('scholarship:review-digest');

    $scheduledDigest = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains((string) $event->command, 'scholarship:review-digest'));

    expect($scheduledDigest)->not->toBeNull()
        ->and($scheduledDigest->expression)->toBe('0 0 * * *');
});

test('applications hub shows renewal progress from the current request, document, decision, and voucher statuses', function (): void {
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $term = AcademicTerm::active();
    $rules = ScholarshipRuleSet::query()->firstOrFail();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDays(2),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);
    $renewal = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'approved',
        'rule_snapshot' => [],
        'compliance_snapshot' => [],
        'submitted_at' => now()->subDay(),
    ]);

    foreach (['old_cor', 'gradeslip'] as $type) {
        RenewalDocument::query()->create([
            'renewal_request_id' => $renewal->id,
            'type' => $type,
            'original_name' => $type.'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'checksum' => hash('sha256', $type),
            'provider' => 'local',
            'provider_key' => 'test/'.$type.'.pdf',
            'status' => 'verified',
            'submitted_by' => $student->id,
        ]);
    }

    ScholarshipVoucher::query()->create([
        'renewal_request_id' => $renewal->id,
        'code_hash' => hash('sha256', 'test-code'),
        'code_ciphertext' => 'test-code',
        'status' => 'issued',
        'issued_at' => now(),
    ]);

    Livewire::actingAs($student)
        ->test(StudentApplicationsHub::class)
        ->call('selectTab', 'renewal')
        ->assertSee('Renewal progress')
        ->assertSee('aria-label="Submitted: complete"', false)
        ->assertSee('aria-label="Documents verified: complete"', false)
        ->assertSee('aria-label="Approved: complete"', false)
        ->assertSee('aria-label="Voucher issued: complete"', false);
});

test('applications hub hides an absent renewal tracker and shows partial progress from current statuses', function (): void {
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $term = AcademicTerm::active();

    Livewire::actingAs($student)
        ->test(StudentApplicationsHub::class)
        ->call('selectTab', 'renewal')
        ->assertDontSee('Renewal progress');

    $rules = ScholarshipRuleSet::query()->firstOrFail();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDays(2),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);
    $renewal = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => [],
        'compliance_snapshot' => [],
        'submitted_at' => now(),
    ]);
    RenewalDocument::query()->create([
        'renewal_request_id' => $renewal->id,
        'type' => 'old_cor',
        'original_name' => 'cor.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 100,
        'checksum' => str_repeat('b', 64),
        'provider' => 'local',
        'provider_key' => 'test/partial-cor.pdf',
        'status' => 'verified',
        'submitted_by' => $student->id,
    ]);

    Livewire::actingAs($student)
        ->test(StudentApplicationsHub::class)
        ->call('selectTab', 'renewal')
        ->assertSee('aria-label="Submitted: complete"', false)
        ->assertSee('aria-label="Documents verified: not yet complete"', false)
        ->assertSee('aria-label="Approved: not yet complete"', false)
        ->assertSee('aria-label="Voucher issued: not yet complete"', false);
});
