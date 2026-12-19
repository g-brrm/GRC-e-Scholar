<?php

use App\Livewire\VoucherScanRedeem;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/** @return array{User, RenewalRequest, ScholarshipVoucherIssue, string} */
function scanVoucherFixture(string $status = 'issued', ?string $expiresAt = null): array
{
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $student = User::factory()->create([
        'name' => 'Voucher Scholar',
        'user_code' => 'GRC-SCAN-'.str()->upper(str()->random(6)),
    ]);
    assignTestPrimaryRole($student, 'student');
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
    ]);
    $code = 'GRC-SCAN-'.str()->upper(str()->random(20));
    $issue = ScholarshipVoucherIssue::query()->create([
        'renewal_request_id' => $request->id,
        'issue_number' => 1,
        'code_ciphertext' => $code,
        'code_hash' => hash('sha256', $code),
        'code_reference' => substr($code, -8),
        'status' => $status,
        'issued_at' => now()->subHour(),
        'expires_at' => $expiresAt,
    ]);

    return [$student->fresh(), $request, $issue, $code];
}

function voucherStaff(string $role, ?string $position = null): User
{
    $user = User::factory()->create(['scholarship_position' => $position]);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('authorized staff can preview a scanned QR payload and redeem it only after one confirmation', function (): void {
    [$student, $request, $issue, $code] = scanVoucherFixture();
    $staff = voucherStaff('admin', 'assistant');
    Notification::fake();

    $component = Livewire::actingAs($staff)
        ->test(VoucherScanRedeem::class)
        ->call('scanVoucher', json_encode([
            'type' => 'scholarship_voucher',
            'code' => $code,
        ], JSON_THROW_ON_ERROR))
        ->assertSee($student->name)
        ->assertSee($student->user_code)
        ->assertSee($request->academicTerm->label)
        ->assertSee('Issued')
        ->assertSet('showRedeemModal', false);

    expect($issue->fresh()->status)->toBe('issued');

    $component
        ->call('prepareRedemption')
        ->assertSet('showRedeemModal', true)
        ->call('confirmRedemption')
        ->assertHasNoErrors()
        ->assertSet('showRedeemModal', false)
        ->assertSee('Voucher redeemed.');

    expect($issue->fresh()->status)->toBe('redeemed')
        ->and(AuditLog::query()->where('action', 'voucher_redeemed')->count())->toBe(1);
    Notification::assertSentTo($student, StudentPortalNotification::class);
});

test('staff can search by scholar name, user code, or partial voucher reference', function (): void {
    [$student, , $issue] = scanVoucherFixture();
    $staff = voucherStaff('admin', 'scholar_head');

    foreach ([$student->name, $student->user_code, substr($issue->code_reference, 2, 4)] as $query) {
        Livewire::actingAs($staff)
            ->test(VoucherScanRedeem::class)
            ->set('searchInput', $query)
            ->call('lookupVoucher')
            ->assertSee($student->name)
            ->assertSee($issue->code_reference);
    }
});

test('already redeemed void and expired voucher lookups explain their status and do not offer redemption', function (): void {
    $staff = voucherStaff('admin', 'assistant');

    foreach ([
        ['redeemed', null, 'already been redeemed'],
        ['void', null, 'void'],
        ['expired', null, 'expired'],
        ['issued', now()->subMinute()->toDateTimeString(), 'expired'],
    ] as [$status, $expiresAt, $message]) {
        [, , $issue, $code] = scanVoucherFixture($status, $expiresAt);

        Livewire::actingAs($staff)
            ->test(VoucherScanRedeem::class)
            ->call('scanVoucher', $code)
            ->assertSet('showRedeemModal', false)
            ->assertSee($message);
    }
});

test('unknown code gives a useful message and camera and manual scanner inputs are available', function (): void {
    $staff = voucherStaff('superadmin');

    Livewire::actingAs($staff)
        ->test(VoucherScanRedeem::class)
        ->assertSee('data-voucher-qr-reader', false)
        ->assertSee('Html5Qrcode')
        ->assertSee('Manual or scanner input')
        ->call('scanVoucher', 'GRC-NOT-FOUND')
        ->assertSee('No voucher matched that code or search.');
});

test('only superadmin and positioned admin may open voucher scan redemption', function (): void {
    $allowed = [voucherStaff('superadmin'), voucherStaff('admin', 'scholar_head'), voucherStaff('admin', 'assistant')];

    foreach ($allowed as $user) {
        Livewire::actingAs($user)->test(VoucherScanRedeem::class)->assertOk();
    }

    $blocked = [voucherStaff('admin'), voucherStaff('pastor'), voucherStaff('student')];

    foreach ($blocked as $user) {
        Livewire::actingAs($user)->test(VoucherScanRedeem::class)->assertForbidden();
    }

    $menu = collect(app(NavigationService::class)->menuFor(voucherStaff('admin')))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label');

    expect($menu)->not->toContain('Scan & Redeem Vouchers');
});
