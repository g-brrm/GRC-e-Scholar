<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\CaregroupAttendance;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\RenewalDocument;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\StudentComplianceService;
use App\Services\ScholarshipVoucherService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function voucherUser(string $role): User
{
    $user = User::factory()->create();
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function approvedRenewalRequest(User $student, User $head): RenewalRequest
{
    $term = AcademicTerm::query()->where('is_active', true)->firstOrFail();
    $termId = (int) $term->id;
    $rules = ScholarshipRuleSet::createPublished(
        $termId,
        ScholarshipApplicationPurpose::Renewal->value,
        [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
            'configuration' => ['approval_policy' => 'confirmed'],
        ],
        $head->id,
    );
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $termId,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $termId,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-VOUCHER-'.$student->id,
    ]);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_by' => $head->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $termId,
            'title' => 'Voucher Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);
        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
            'verified_by' => $head->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'meeting_date' => now()->subDays($index + 10)->toDateString(),
            'attended' => true,
            'verified_by' => $head->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 4) as $month) {
        DevotionVerification::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'month_number' => $month,
            'status' => 'verified',
            'verified_by' => $head->id,
            'verified_at' => now(),
            'source' => 'cell_leader',
        ]);
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/voucher-test-'.$student->id.'.pdf',
        'status' => 'verified',
        'verified_by' => $head->id,
        'verified_at' => now(),
        'gwa' => 2.50,
    ]);

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'approved',
        'rule_snapshot' => $rules->snapshot(),
        'submitted_at' => now(),
        'reviewed_by' => $head->id,
        'reviewed_at' => now(),
    ]);

    foreach (['old_cor', 'gradeslip'] as $type) {
        RenewalDocument::query()->create([
            'renewal_request_id' => $request->id,
            'type' => $type,
            'original_name' => $type.'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'checksum' => hash('sha256', $type.'-'.$student->id),
            'provider' => 'filesystem',
            'provider_key' => 'voucher-tests/'.$student->id.'/'.$type.'.pdf',
            'provider_metadata' => [],
            'status' => 'verified',
            'submitted_by' => $student->id,
            'reviewed_by' => $head->id,
            'reviewed_at' => now(),
        ]);
    }

    $request->forceFill([
        'compliance_snapshot' => app(StudentComplianceService::class)->evaluationSnapshot(
            $student,
            $termId,
            ScholarshipApplicationPurpose::Renewal->value,
            $rules,
            $request,
        ),
    ])->save();

    return $request->fresh();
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

    $request = approvedRenewalRequest(voucherUser('student'), $head);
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
    $redeemer = voucherUser('scholarship_head');
    $student = voucherUser('student');
    $voucher = app(ScholarshipVoucherService::class)->issueFor(approvedRenewalRequest($student, $head), $head);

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
    $voucher = $service->issueFor(approvedRenewalRequest($student, $head), $head);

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
    $redeemer = voucherUser('scholarship_head');
    $service = app(ScholarshipVoucherService::class);
    $voucher = $service->issueFor(approvedRenewalRequest($student, $head), $head);
    $voucher->forceFill(['expires_at' => now()->subMinute()])->save();

    expect(fn (): ScholarshipVoucher => $service->redeem($voucher->code, $redeemer))
        ->toThrow(ValidationException::class);

    expect($voucher->fresh()->status)->toBe('expired');
});

test('assistant cannot issue, void, or redeem vouchers', function (): void {
    $head = voucherUser('scholarship_head');
    $assistant = voucherUser('scholarship_assistant');
    $request = approvedRenewalRequest(voucherUser('student'), $head);
    $service = app(ScholarshipVoucherService::class);
    $voucher = $service->issueFor($request, $head);

    expect(fn (): ScholarshipVoucher => $service->issueFor($request, $assistant))
        ->toThrow(HttpException::class)
        ->and(fn (): ScholarshipVoucher => $service->void($voucher, $assistant, 'Unauthorized'))
        ->toThrow(HttpException::class)
        ->and(fn (): ScholarshipVoucher => $service->redeem($voucher->code, $assistant))
        ->toThrow(HttpException::class);
});
