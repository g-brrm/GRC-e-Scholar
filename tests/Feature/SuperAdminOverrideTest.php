<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipOverrideDecision;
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
    $user->assignRole($role);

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

test('superadmin can approve an incomplete renewal only through a documented override', function (): void {
    $superAdmin = overrideTestUser('superadmin');
    $student = overrideTestUser('student');
    $request = overrideTestRequest($student, $superAdmin);
    $snapshot = $request->compliance_snapshot;

    expect(fn () => app(ScholarshipReviewService::class)->approveRenewal($request, $superAdmin))
        ->toThrow(ValidationException::class);

    $approved = app(ScholarshipReviewService::class)->approveRenewalWithOverride(
        $request,
        $superAdmin,
        'Scholarship Office approved an exception for a verified administrative discrepancy.',
    );

    expect($approved->status)->toBe('approved')
        ->and($approved->compliance_snapshot)->toBe($snapshot)
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $request->id)->count())->toBe(1)
        ->and(ScholarshipOverrideDecision::query()->where('renewal_request_id', $request->id)->first())
        ->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'renewal_approved_override')->where('user_id', $superAdmin->id)->exists())
        ->toBeTrue();
});

test('assistant and scholarship head cannot use the superadmin override path', function (): void {
    $assistant = overrideTestUser('admin', 'assistant');
    $head = overrideTestUser('admin', 'scholar_head');

    foreach ([$assistant, $head] as $index => $actor) {
        $student = overrideTestUser('student');
        $request = overrideTestRequest($student, $actor);

        expect(fn () => app(ScholarshipReviewService::class)->approveRenewalWithOverride(
            $request,
            $actor,
            'Attempted override',
        ))->toThrow(HttpException::class);
    }
});

test('override reason is required and renewal approval remains idempotent', function (): void {
    $superAdmin = overrideTestUser('superadmin');
    $student = overrideTestUser('student');
    $request = overrideTestRequest($student, $superAdmin);

    expect(fn () => app(ScholarshipReviewService::class)->approveRenewalWithOverride($request, $superAdmin, ''))
        ->toThrow(ValidationException::class);

    $approved = app(ScholarshipReviewService::class)->approveRenewalWithOverride($request, $superAdmin, 'Documented exception approval.');

    expect(fn () => app(ScholarshipReviewService::class)->approveRenewalWithOverride($request, $superAdmin, 'Second attempt.'))
        ->toThrow(ValidationException::class)
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $approved->id)->count())->toBe(1)
        ->and(ScholarshipOverrideDecision::query()->where('renewal_request_id', $approved->id)->count())->toBe(1);
});
