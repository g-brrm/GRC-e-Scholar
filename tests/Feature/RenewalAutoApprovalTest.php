<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ScholarshipPeriods;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipAutomationService;
use App\Services\ScholarshipReviewService;
use App\Services\ScholarshipVoucherService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function renewalAutoScenario(bool $autoApprove): array
{
    $admin = User::factory()->create();
    assignTestPrimaryRole($admin, 'scholarship_head');
    $student = User::factory()->create();
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $rules = ScholarshipRuleSet::createPublished($term->id, ScholarshipApplicationPurpose::Renewal->value, [
        'gratis_required_hours' => 10,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $admin->id);

    $cycle = app(ScholarshipApplicationService::class)->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => ScholarshipApplicationPurpose::Renewal->value,
        'opens_at' => now('Asia/Manila')->subDay()->toDateTimeString(),
        'closes_at' => now('Asia/Manila')->addDays(7)->toDateTimeString(),
        'is_active' => true,
        'auto_approve_renewal' => $autoApprove,
    ], $admin);

    return compact('admin', 'student', 'term', 'rules', 'cycle');
}

function fulfillRenewalCompliance(User $student, AcademicTerm $term, User $verifier): void
{
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-REN-'.str_pad((string) $student->id, 5, '0', STR_PAD_LEFT),
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 10,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Renewal auto fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
    ]);
    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDays(2)->toDateString(),
        'attended' => true,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
    ]);
    DevotionVerification::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'source' => 'cell_leader',
    ]);
    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'gwa' => 1.75,
    ]);
}

function attachVerifiedRenewalDocuments($request, User $student, User $admin, string $prefix): void
{
    foreach (['old_cor', 'gradeslip'] as $idx => $type) {
        RenewalDocument::query()->create([
            'renewal_request_id' => $request->id,
            'type' => $type,
            'original_name' => "{$type}.pdf",
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'checksum' => hash('sha256', "{$prefix}-{$idx}"),
            'provider' => 'local',
            'provider_key' => "renewals/{$prefix}-{$type}.pdf",
            'status' => 'verified',
            'submitted_by' => $student->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
    }
}

test('renewal cycle forces auto_approve_renewal off and ScholarshipPeriods cannot enable it', function (): void {
    ['admin' => $admin, 'cycle' => $cycle] = renewalAutoScenario(true);

    expect($cycle->fresh()->auto_approve_renewal)->toBeFalse();

    Livewire::actingAs($admin)
        ->test(ScholarshipPeriods::class)
        ->assertSee('Manual only')
        ->call('toggleCycleAutoApproval', $cycle->id);

    expect($cycle->fresh()->auto_approve_renewal)->toBeFalse();
});

test('fully compliant renewal remains manual-only even if auto_approve_renewal is forced true in DB', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = renewalAutoScenario(false);
    $cycle->forceFill(['auto_approve_renewal' => true])->save();

    fulfillRenewalCompliance($student, $term, $admin);
    $request = app(ScholarshipApplicationService::class)->submitRenewal($student, $cycle);
    attachVerifiedRenewalDocuments($request, $student, $admin, 'manual-only');

    expect($request->fresh()->status)->toBe('pending_review');

    $sweep = app(ScholarshipAutomationService::class)->sweep();
    expect($sweep['renewal']['approved'])->toBe(0);

    Artisan::call('scholarship:auto-approve-ready');
    expect($request->fresh()->status)->toBe('pending_review')
        ->and($request->fresh()->approval_source)->toBe('manual')
        ->and($request->fresh()->scholarshipVoucher)->toBeNull();
});

test('a clean Renewal resubmission remains manual-only and does not issue a voucher', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = renewalAutoScenario(false);
    $cycle->forceFill(['auto_approve_renewal' => true])->save();

    fulfillRenewalCompliance($student, $term, $admin);
    $request = app(ScholarshipApplicationService::class)->submitRenewal($student, $cycle);
    attachVerifiedRenewalDocuments($request, $student, $admin, 'resubmit-manual');

    $request->forceFill([
        'status' => 'draft',
        'submitted_at' => null,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ])->save();

    $resubmitted = app(ScholarshipApplicationService::class)->submitRenewal($student, $cycle);

    expect($resubmitted->fresh()->status)->toBe('submitted')
        ->and($resubmitted->fresh()->approval_source)->toBe('manual')
        ->and($resubmitted->fresh()->scholarshipVoucher)->toBeNull();
});

test('autoApproveRenewal and issueForSystemAuto always fail closed', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = renewalAutoScenario(false);
    $cycle->forceFill(['auto_approve_renewal' => true])->save();

    fulfillRenewalCompliance($student, $term, $admin);
    $request = app(ScholarshipApplicationService::class)->submitRenewal($student, $cycle);
    attachVerifiedRenewalDocuments($request, $student, $admin, 'guard-doc');

    expect(fn () => app(ScholarshipReviewService::class)->autoApproveRenewal($request))
        ->toThrow(ValidationException::class);

    $approved = app(ScholarshipReviewService::class)->approveRenewal($request, $admin);

    expect($approved->status)->toBe('approved')
        ->and($approved->approval_source)->toBe('manual')
        ->and(fn () => app(ScholarshipVoucherService::class)->issueForSystemAuto($approved->fresh()))
        ->toThrow(ValidationException::class);
});
