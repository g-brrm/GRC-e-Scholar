<?php

use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Models\DevotionVerification;
use App\Models\User;
use App\Services\DevotionVerificationService;
use App\Services\StudentComplianceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function devotionUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('a Cell Leader can verify each covered devotion month without a photo upload', function (): void {
    $cellLeader = devotionUser('cell_group_leader');
    $student = devotionUser('student', ['managed_by' => $cellLeader->id]);
    $term = AcademicTerm::active();
    $service = app(DevotionVerificationService::class);

    foreach (range(1, 4) as $month) {
        $service->verify($student, $term, $month, $cellLeader, 'Reviewed with Cell Leader');
    }

    expect(DevotionVerification::query()->where('user_id', $student->id)->count())->toBe(4)
        ->and(DevotionVerification::query()->whereNull('source_file')->count())->toBe(4)
        ->and(collect(app(StudentComplianceService::class)->devotionMonthlyStatus($student, $term->id))
            ->every(fn (array $month): bool => $month['status'] === 'approved'))->toBeTrue()
        ->and(collect(app(StudentComplianceService::class)->updatingChecklist($student, $term->id))
            ->where('key', 'devotion_notebook')
            ->first()['isComplete'])->toBeTrue();
});

test('devotion verification is scoped to the assigned Cell Leader and one record per month', function (): void {
    $cellLeader = devotionUser('cell_group_leader');
    $otherLeader = devotionUser('cell_group_leader');
    $student = devotionUser('student', ['managed_by' => $cellLeader->id]);
    $term = AcademicTerm::active();
    $service = app(DevotionVerificationService::class);

    expect(fn (): DevotionVerification => $service->verify($student, $term, 1, $otherLeader))
        ->toThrow(ValidationException::class);

    $service->verify($student, $term, 1, $cellLeader);

    expect(fn (): DevotionVerification => $service->verify($student, $term, 1, $cellLeader))
        ->toThrow(ValidationException::class);
});

test('a revoked devotion month can be corrected and verified again without creating a duplicate row', function (): void {
    $cellLeader = devotionUser('cell_group_leader');
    $student = devotionUser('student', ['managed_by' => $cellLeader->id]);
    $term = AcademicTerm::active();
    $service = app(DevotionVerificationService::class);

    $verification = $service->verify($student, $term, 1, $cellLeader);
    $service->revoke($verification, $cellLeader, 'Correction required.');
    $reverified = $service->verify($student, $term, 1, $cellLeader, 'Corrected verification.');

    expect($reverified->id)->toBe($verification->id)
        ->and($reverified->status)->toBe('verified')
        ->and($reverified->revoked_at)->toBeNull()
        ->and(DevotionVerification::query()->where('user_id', $student->id)->count())->toBe(1);
});

test('legacy notebook approvals remain readable but arbitrary month records do not satisfy four covered months', function (): void {
    $student = devotionUser('student');
    $term = AcademicTerm::active();

    DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 5,
        'submission_date' => now()->toDateString(),
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    $months = app(StudentComplianceService::class)->devotionMonthlyStatus($student, $term->id);

    expect($months)->toHaveCount(4)
        ->and(collect($months)->every(fn (array $month): bool => $month['status'] === 'not_started'))->toBeTrue();
});
