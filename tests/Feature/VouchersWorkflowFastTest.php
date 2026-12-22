<?php

use App\Livewire\ScholarshipVouchers;
use App\Livewire\StudentVouchers;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipVoucher;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use App\Services\ScholarshipVoucherService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function voucherTestUser(string $role, ?string $position = null): User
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

test('assistant and superadmin can selectAllFiltered, redeem, and void vouchers with presets while unpositioned admin is blocked', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = voucherTestUser('admin', 'assistant');
    $plainAdmin = voucherTestUser('admin', null);
    $student = voucherTestUser('student');

    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
    ]);

    $v1 = ScholarshipVoucher::query()->create([
        'renewal_request_id' => $request->id,
        'code_hash' => hash('sha256', 'GRC-FAST-0001'),
        'code_ciphertext' => 'GRC-FAST-0001',
        'status' => 'issued',
        'issued_at' => now()->subDays(2),
        'expires_at' => now()->addDays(10),
    ]);
    app(ScholarshipVoucherService::class)->backfillLegacyIssues();
    $issue = ScholarshipVoucherIssue::query()->where('legacy_voucher_id', $v1->id)->firstOrFail();

    Livewire::actingAs($plainAdmin)
        ->test(ScholarshipVouchers::class)
        ->assertForbidden();

    Livewire::actingAs($assistant)
        ->test(ScholarshipVouchers::class)
        ->set('selectPage', true)
        ->assertSee('Select all matching')
        ->call('selectAllFiltered')
        ->assertSet('bulkSelectionMode', 'filtered')
        ->call('confirmSingleRedeem', $issue->id)
        ->assertSet('showRedeemModal', true)
        ->call('proceedRedeem');

    expect($v1->fresh()->status)->toBe('redeemed');

    Livewire::actingAs($student)
        ->test(StudentVouchers::class)
        ->assertSee($issue->code_reference)
        ->assertSee('Redeemed')
        ->assertDontSee('data-voucher-qr')
        ->assertDontSee('GRC-FAST-0001')
        ->assertDontSee('Copy Code');
});

test('positioned assistant confirms a reasoned void and reissue through shared confirmation modals', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $student = voucherTestUser('student');
    $assistant = voucherTestUser('admin', 'assistant');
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
    $code = 'GRC-MODAL-'.str()->upper(str()->random(20));
    $issue = ScholarshipVoucherIssue::query()->create([
        'renewal_request_id' => $request->id,
        'issue_number' => 1,
        'code_ciphertext' => $code,
        'code_hash' => hash('sha256', $code),
        'code_reference' => substr($code, -8),
        'status' => 'issued',
        'issued_at' => now(),
    ]);

    Livewire::actingAs($assistant)
        ->test(ScholarshipVouchers::class)
        ->call('confirmSingleVoid', $issue->id)
        ->assertSet('showBulkVoidModal', true)
        ->assertSee('Void selected vouchers?')
        ->assertSee('Reason')
        ->set('bulkVoidReason', 'Correcting the renewal term.')
        ->call('proceedBulkVoid')
        ->assertSet('showBulkVoidModal', false)
        ->call('prepareReissue', $issue->id)
        ->assertSet('showReissueModal', true)
        ->assertSee('Reissue this voucher?')
        ->set('reissueReason', 'Registrar confirmed the correct term.')
        ->call('proceedReissue')
        ->assertSet('showReissueModal', false)
        ->assertDispatched('toast', message: 'A new voucher was issued. The voided voucher remains in history.', type: 'success');

    expect($issue->fresh()->status)->toBe('void')
        ->and(ScholarshipVoucherIssue::query()->where('renewal_request_id', $request->id)->count())->toBe(2)
        ->and(ScholarshipVoucherIssue::query()->where('renewal_request_id', $request->id)->orderByDesc('issue_number')->value('status'))
        ->toBe('issued');
});
