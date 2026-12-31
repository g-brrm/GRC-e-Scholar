<?php

use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipOverrideDecision;
use App\Models\ScholarshipVoucher;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
});

/** @return array{User, RenewalRequest, ScholarshipVoucher} */
function approvedRenewalForReversal(string $voucherStatus = 'issued'): array
{
    $voucherCode = 'GRC-REVERSAL-'.str()->random(16);
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $student = $student->fresh();
    $student->academicTerms()->syncWithoutDetaching([$term->id]);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDays(3),
        'closes_at' => now()->addDays(2),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
        'submitted_at' => now()->subDay(),
        'reviewed_at' => now(),
    ]);
    $voucher = ScholarshipVoucher::query()->create([
        'renewal_request_id' => $request->id,
        'code_hash' => hash('sha256', $voucherCode),
        'code_ciphertext' => $voucherCode,
        'status' => $voucherStatus,
        'issued_at' => now()->subHour(),
        'redeemed_at' => $voucherStatus === 'redeemed' ? now() : null,
    ]);

    return [$student, $request, $voucher];
}

test('scholarship head reverses approved renewal, voids an issued voucher, and writes decision and audit history', function (): void {
    [$student, $request, $voucher] = approvedRenewalForReversal();
    $head = User::factory()->create();
    assignTestPrimaryRole($head, 'scholarship_head');
    $head = $head->fresh();

    $reversed = app(ScholarshipReviewService::class)->reverseRenewal(
        $request,
        $head,
        'Eligibility record was entered against the wrong term.',
    );

    expect($reversed->status)->toBe('reversed')
        ->and($voucher->fresh()->status)->toBe('void')
        ->and($voucher->fresh()->void_reason)->toBe('Eligibility record was entered against the wrong term.')
        ->and(ScholarshipOverrideDecision::query()
            ->where('renewal_request_id', $request->id)
            ->where('decision_type', 'renewal_approval_reversed')
            ->value('reason'))
        ->toBe('Eligibility record was entered against the wrong term.');

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'scholarship',
        'action' => 'renewal_approval_reversed',
        'user_id' => $head->id,
        'target_id' => $request->id,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'scholarship',
        'action' => 'voucher_voided',
        'user_id' => $head->id,
        'target_id' => $voucher->id,
    ]);

    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => $notification->title === 'Renewal approval reversed'
        && str_contains($notification->message, 'Eligibility record was entered against the wrong term.'));
});

test('renewal reversal requires a reason and is blocked when its voucher was redeemed', function (): void {
    [$student, $request, $voucher] = approvedRenewalForReversal('redeemed');
    $head = User::factory()->create();
    assignTestPrimaryRole($head, 'scholarship_head');
    $head = $head->fresh();
    $service = app(ScholarshipReviewService::class);

    expect(fn () => $service->reverseRenewal($request, $head, '  '))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->reverseRenewal($request, $head, 'Reason with enough detail'))
        ->toThrow(ValidationException::class);

    expect($request->fresh()->status)->toBe('approved')
        ->and($voucher->fresh()->status)->toBe('redeemed')
        ->and(ScholarshipOverrideDecision::query()->where('renewal_request_id', $request->id)->count())->toBe(0);
});

test('superadmin and positioned admins may reverse while unpositioned admin and other roles are denied', function (): void {
    [$student, $request, $voucher] = approvedRenewalForReversal();
    $superadmin = User::factory()->create();
    assignTestPrimaryRole($superadmin, 'superadmin');
    $assistant = User::factory()->create();
    assignTestPrimaryRole($assistant, 'scholarship_assistant');
    $unpositionedAdmin = User::factory()->create();
    assignTestPrimaryRole($unpositionedAdmin, 'admin');
    $pastor = User::factory()->create();
    assignTestPrimaryRole($pastor, 'pastor');
    $head = User::factory()->create();
    assignTestPrimaryRole($head, 'scholarship_head');
    $service = app(ScholarshipReviewService::class);

    foreach ([$unpositionedAdmin, $pastor, $student, $assistant] as $blockedActor) {
        expect(fn () => $service->reverseRenewal($request, $blockedActor, 'A valid reason for reversal'))
            ->toThrow(HttpException::class);
    }

    expect($service->reverseRenewal($request, $head, 'Head authorized reversal')->status)
        ->toBe('reversed');

    [$studentB, $requestB] = approvedRenewalForReversal();
    expect($service->reverseRenewal($requestB, $superadmin, 'Superadmin authorized reversal')->status)
        ->toBe('reversed');
});

test('renewal history exposes reversal through the confirmation modal with a required reason', function (): void {
    [$student, $request, $voucher] = approvedRenewalForReversal();
    $head = User::factory()->create();
    assignTestPrimaryRole($head, 'scholarship_head');
    $head = $head->fresh();

    Livewire::actingAs($head)
        ->test(RenewalApprovalQueue::class)
        ->call('setViewMode', 'history')
        ->assertSee('Reverse approval')
        ->call('prepareRenewalReversal', $request->id)
        ->assertSet('showRenewalReversalModal', true)
        ->set('renewalReversalReason', 'Approval was linked to the wrong term.')
        ->call('confirmRenewalReversal')
        ->assertHasNoErrors()
        ->assertSet('showRenewalReversalModal', false);

    expect($request->fresh()->status)->toBe('reversed')
        ->and($voucher->fresh()->status)->toBe('void');
});
