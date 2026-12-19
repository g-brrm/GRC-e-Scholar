<?php

use App\Livewire\StudentVouchers;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/** @return array{User, ScholarshipVoucherIssue, string} */
function studentQrVoucher(string $status = 'issued'): array
{
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $student = User::factory()->create(['user_code' => 'QR-STUDENT-1']);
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
    $code = 'GRC-QR-'.str()->upper(str()->random(20));
    $issue = ScholarshipVoucherIssue::query()->create([
        'renewal_request_id' => $request->id,
        'issue_number' => 1,
        'code_ciphertext' => $code,
        'code_hash' => hash('sha256', $code),
        'code_reference' => substr($code, -8),
        'status' => $status,
        'issued_at' => now(),
    ]);

    return [$student->fresh(), $issue, $code];
}

test('student voucher page renders an active voucher QR without exposing its full code as text', function (): void {
    [$student, $issue, $code] = studentQrVoucher();

    Livewire::actingAs($student)
        ->test(StudentVouchers::class)
        ->assertSee('Voucher QR code')
        ->assertSee('<svg', false)
        ->assertSee($issue->code_reference)
        ->assertDontSee($code)
        ->assertSee('Present this QR code at the Scholarship / Accounting Office.');

    expect(DB::table('scholarship_voucher_issues')->where('id', $issue->id)->value('code_ciphertext'))
        ->not->toBe($code)
        ->and($issue->fresh()->code_hash)->toBe(hash('sha256', $code));
});

test('student voucher history does not render a redeemable QR for a void issue', function (): void {
    [$student, $issue] = studentQrVoucher('void');

    Livewire::actingAs($student)
        ->test(StudentVouchers::class)
        ->assertSee($issue->code_reference)
        ->assertSee('Void')
        ->assertDontSee('data-voucher-qr');
});
