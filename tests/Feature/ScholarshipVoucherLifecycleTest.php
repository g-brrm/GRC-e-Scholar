<?php

use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipVoucher;
use App\Models\User;
use App\Services\ScholarshipVoucherService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function voucherUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user->fresh();
}

function approvedRenewalRequest(User $student): RenewalRequest
{
    $window = RenewalWindow::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    return RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'renewal_window_id' => $window->id,
        'status' => 'approved',
        'submitted_at' => now(),
        'reviewed_by' => $student->id,
        'reviewed_at' => now(),
    ]);
}

test('only approved renewals receive one encrypted voucher', function (): void {
    $head = voucherUser('scholarship_head');
    $student = voucherUser('student');
    $window = RenewalWindow::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $pending = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'renewal_window_id' => $window->id,
        'status' => 'submitted',
    ]);

    expect(fn (): ScholarshipVoucher => app(ScholarshipVoucherService::class)->issueFor($pending, $head))
        ->toThrow(ValidationException::class);

    $request = approvedRenewalRequest(voucherUser('student'));
    $service = app(ScholarshipVoucherService::class);
    $voucher = $service->issueFor($request, $head);
    $sameVoucher = $service->issueFor($request, $head);

    expect($voucher->id)->toBe($sameVoucher->id)
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $request->id)->count())->toBe(1)
        ->and($voucher->code)->not->toBeEmpty()
        ->and($voucher->code_hash)->toBe(hash('sha256', $voucher->code))
        ->and(DB::table('scholarship_vouchers')->where('id', $voucher->id)->value('code_ciphertext'))
        ->not->toBe($voucher->code);
});

test('voucher redemption is idempotent and audited', function (): void {
    $head = voucherUser('scholarship_head');
    $redeemer = voucherUser('employee');
    $redeemer->givePermissionTo('vouchers.manage');
    $student = voucherUser('student');
    $voucher = app(ScholarshipVoucherService::class)->issueFor(approvedRenewalRequest($student), $head);

    $service = app(ScholarshipVoucherService::class);
    $redeemed = $service->redeem($voucher->code, $redeemer);
    $sameRedeemed = $service->redeem($voucher->code, $redeemer);

    expect($redeemed->status)->toBe('redeemed')
        ->and($sameRedeemed->id)->toBe($redeemed->id)
        ->and($sameRedeemed->redeemed_by)->toBe($redeemer->id)
        ->and(AuditLog::query()->where('action', 'voucher_redeemed')->count())->toBe(1);
});

test('issued vouchers can be voided but terminal vouchers cannot be reused', function (): void {
    $head = voucherUser('scholarship_head');
    $student = voucherUser('student');
    $service = app(ScholarshipVoucherService::class);
    $voucher = $service->issueFor(approvedRenewalRequest($student), $head);

    $voided = $service->void($voucher, $head, 'Enrollment record corrected.');

    expect($voided->status)->toBe('void')
        ->and($voided->void_reason)->toBe('Enrollment record corrected.')
        ->and(fn (): ScholarshipVoucher => $service->void($voided, $head, 'Again'))
        ->toThrow(ValidationException::class)
        ->and(fn (): ScholarshipVoucher => $service->redeem($voucher->code, $head))
        ->toThrow(ValidationException::class);
});

test('expired voucher is marked expired and cannot be redeemed', function (): void {
    $head = voucherUser('scholarship_head');
    $student = voucherUser('student');
    $redeemer = voucherUser('employee');
    $redeemer->givePermissionTo('vouchers.manage');
    $service = app(ScholarshipVoucherService::class);
    $voucher = $service->issueFor(approvedRenewalRequest($student), $head);
    $voucher->forceFill(['expires_at' => now()->subMinute()])->save();

    expect(fn (): ScholarshipVoucher => $service->redeem($voucher->code, $redeemer))
        ->toThrow(ValidationException::class);

    expect($voucher->fresh()->status)->toBe('expired');
});
