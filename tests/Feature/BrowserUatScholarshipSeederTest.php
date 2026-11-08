<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\ScholarshipVoucher;
use App\Models\UpdatingApplication;
use App\Models\User;
use Database\Seeders\BrowserUatScholarshipSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function runBrowserUatSeeder(TestCase $test): void
{
    putenv('BROWSER_UAT_SEED=true');

    try {
        $test->seed(BrowserUatScholarshipSeeder::class);
    } finally {
        putenv('BROWSER_UAT_SEED');
    }
}

test('browser UAT seeding is opt in', function (): void {
    $this->seed(BrowserUatScholarshipSeeder::class);

    expect(User::query()->where('email', 'like', '%@browser-uat.local')->count())->toBe(0);
});

test('browser UAT seeder creates isolated review scenarios and is repeatable', function (): void {
    Storage::fake('local');

    runBrowserUatSeeder($this);

    $term = AcademicTerm::active();
    $complete = User::query()->where('email', 'browser-uat.complete@browser-uat.local')->firstOrFail();
    $incomplete = User::query()->where('email', 'browser-uat.incomplete-gratis@browser-uat.local')->firstOrFail();
    $pendingAttendance = User::query()->where('email', 'browser-uat.pending-attendance@browser-uat.local')->firstOrFail();
    $missingDevotion = User::query()->where('email', 'browser-uat.missing-devotion@browser-uat.local')->firstOrFail();
    $pendingDocuments = User::query()->where('email', 'browser-uat.pending-documents@browser-uat.local')->firstOrFail();
    $rejectedDocuments = User::query()->where('email', 'browser-uat.rejected-documents@browser-uat.local')->firstOrFail();
    $eligibleRenewal = User::query()->where('email', 'browser-uat.eligible-renewal@browser-uat.local')->firstOrFail();

    expect(User::query()->where('email', 'like', '%@browser-uat.local')->count())->toBe(9)
        ->and(Hash::check('BrowserUat123!', $complete->password))->toBeTrue()
        ->and((float) GratisHour::query()->where('user_id', $complete->id)->sum('hours'))->toBe(60.0)
        ->and((float) GratisHour::query()->where('user_id', $incomplete->id)->sum('hours'))->toBe(20.0)
        ->and(FellowshipAttendance::query()->where('user_id', $pendingAttendance->id)->whereNull('verified_at')->count())->toBe(4)
        ->and(CaregroupAttendance::query()->where('user_id', $pendingAttendance->id)->whereNull('verified_at')->count())->toBe(8)
        ->and($missingDevotion->devotionNotebooks()->where('status', 'pending')->count())->toBe(1)
        ->and(GradeSlipSubmission::query()->where('user_id', $pendingDocuments->id)->where('status', 'pending')->count())->toBe(1)
        ->and(RenewalDocument::query()->where('renewal_request_id', RenewalRequest::query()->where('user_id', $rejectedDocuments->id)->value('id'))->where('status', 'rejected')->count())->toBe(1)
        ->and(RenewalRequest::query()->where('user_id', $eligibleRenewal->id)->where('status', 'pending_review')->exists())->toBeTrue();

    $eligibleRequest = RenewalRequest::query()->where('user_id', $eligibleRenewal->id)->firstOrFail();
    $eligibleSnapshot = $eligibleRequest->compliance_snapshot;

    expect(data_get($eligibleSnapshot, 'purpose'))->toBe(ScholarshipApplicationPurpose::Renewal->value)
        ->and(data_get($eligibleSnapshot, 'requirements_complete'))->toBeTrue()
        ->and(data_get($eligibleSnapshot, 'rule_set.gratis_required_hours'))->toBe(60)
        ->and(data_get($eligibleSnapshot, 'rule_set.fellowship_required_count'))->toBe(4)
        ->and(data_get($eligibleSnapshot, 'rule_set.caregroup_required_count'))->toBe(8)
        ->and(data_get($eligibleSnapshot, 'rule_set.devotion_required_months'))->toBe(4)
        ->and(data_get($eligibleSnapshot, 'rule_set.maximum_gwa'))->toBe(2.5)
        ->and(UpdatingApplication::query()->where('academic_term_id', $term?->id)->where('status', 'pending_review')->count())->toBe(4)
        ->and(RenewalRequest::query()->where('academic_term_id', $term?->id)->where('status', 'pending_review')->count())->toBe(3);

    $userCount = User::query()->where('email', 'like', '%@browser-uat.local')->count();
    $updatingCount = UpdatingApplication::query()->count();
    $renewalCount = RenewalRequest::query()->count();

    ScholarshipVoucher::query()->create([
        'renewal_request_id' => $eligibleRequest->id,
        'code_hash' => hash('sha256', 'BROWSER-UAT-VOUCHER'),
        'code_ciphertext' => 'BROWSER-UAT-VOUCHER',
        'status' => 'issued',
        'issued_at' => now(),
    ]);

    runBrowserUatSeeder($this);

    expect(User::query()->where('email', 'like', '%@browser-uat.local')->count())->toBe($userCount)
        ->and(UpdatingApplication::query()->count())->toBe($updatingCount)
        ->and(RenewalRequest::query()->count())->toBe($renewalCount)
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $eligibleRequest->id)->exists())->toBeFalse();
});
