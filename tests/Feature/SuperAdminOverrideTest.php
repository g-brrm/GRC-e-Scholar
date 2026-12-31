<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\User;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function overrideTestUser(string $role, ?string $position = null): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'scholarship_position' => $position,
    ]);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function overrideTestRequest(User $student, User $publisher): RenewalRequest
{
    $term = AcademicTerm::active();
    $rules = ScholarshipRuleSet::createPublished($term->id, ScholarshipApplicationPurpose::Renewal->value, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $publisher->id);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    return RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => [
            'purpose' => ScholarshipApplicationPurpose::Renewal->value,
            'term_id' => $term->id,
            'rule_set' => $rules->snapshot(),
            'evaluated_at' => now()->toIso8601String(),
            'policy_pending' => false,
            'requirements_complete' => false,
            'requirements' => [
                'gratis_hours' => ['completed' => 58, 'required' => 60, 'is_complete' => false],
            ],
        ],
        'submitted_at' => now(),
    ]);
}

test('superadmin cannot approve an incomplete renewal or use an override path', function (): void {
    $superAdmin = overrideTestUser('superadmin');
    $student = overrideTestUser('student');
    $request = overrideTestRequest($student, $superAdmin);
    $snapshot = $request->compliance_snapshot;

    expect(fn () => app(ScholarshipReviewService::class)->approveRenewal($request, $superAdmin))
        ->toThrow(ValidationException::class)
        ->and(method_exists(ScholarshipReviewService::class, 'approveRenewalWithOverride'))->toBeFalse()
        ->and($request->fresh()->status)->toBe('submitted')
        ->and($request->fresh()->compliance_snapshot)->toBe($snapshot)
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $request->id)->count())->toBe(0);
});

test('assistant and scholarship head retain only their assigned finalization authority', function (): void {
    $assistant = overrideTestUser('scholarship_assistant');
    $head = overrideTestUser('scholarship_head');

    expect($assistant->can('renewal.requests.approve'))->toBeFalse()
        ->and($assistant->can('vouchers.manage'))->toBeTrue()
        ->and($assistant->canFinalizeRenewal())->toBeFalse()
        ->and($assistant->canManageVoucherLifecycle())->toBeFalse()
        ->and($head->can('renewal.requests.approve'))->toBeTrue()
        ->and($head->can('vouchers.manage'))->toBeTrue()
        ->and($head->canFinalizeRenewal())->toBeTrue()
        ->and($head->canManageVoucherLifecycle())->toBeTrue();
});
