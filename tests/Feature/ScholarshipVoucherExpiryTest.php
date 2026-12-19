<?php

use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipVoucher;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/** @return array{ScholarshipVoucher, ScholarshipVoucherIssue} */
function expiringVoucherPair(): array
{
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $student = User::factory()->create();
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
    $code = 'GRC-EXP-'.str()->upper(str()->random(20));
    $legacy = ScholarshipVoucher::query()->create([
        'renewal_request_id' => $request->id,
        'code_hash' => hash('sha256', $code),
        'code_ciphertext' => $code,
        'status' => 'issued',
        'issued_at' => now()->subDays(2),
        'expires_at' => now()->subMinute(),
    ]);
    $issue = ScholarshipVoucherIssue::query()->create([
        'renewal_request_id' => $request->id,
        'legacy_voucher_id' => $legacy->id,
        'issue_number' => 1,
        'code_ciphertext' => $code,
        'code_hash' => hash('sha256', $code),
        'code_reference' => substr($code, -8),
        'status' => 'issued',
        'issued_at' => $legacy->issued_at,
        'expires_at' => $legacy->expires_at,
    ]);

    return [$legacy, $issue];
}

test('daily expiry command expires issued vouchers, syncs legacy state, and audits once', function (): void {
    [$legacy, $issue] = expiringVoucherPair();

    $this->artisan('scholarship:vouchers:expire')->assertExitCode(0);

    expect($issue->fresh()->status)->toBe('expired')
        ->and($legacy->fresh()->status)->toBe('expired')
        ->and(AuditLog::query()->where('action', 'voucher_expired')->count())->toBe(1)
        ->and(DB::table('audit_logs')->where('action', 'voucher_expired')->value('user_id'))->toBeNull();

    $this->artisan('scholarship:vouchers:expire')->assertExitCode(0);

    expect(AuditLog::query()->where('action', 'voucher_expired')->count())->toBe(1);
});

test('voucher expiry command is scheduled daily', function (): void {
    $events = app(Schedule::class)->events();

    expect(collect($events)->contains(fn ($event): bool => str_contains((string) $event->command, 'scholarship:vouchers:expire')
        && $event->expression === '0 0 * * *'))->toBeTrue();
});
