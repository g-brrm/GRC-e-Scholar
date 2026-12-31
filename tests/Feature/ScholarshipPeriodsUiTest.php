<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ScholarshipPeriods;
use App\Models\AcademicTerm;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function scholarshipPeriodsUiUser(string $role): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('scholarship staff can publish scoped rules and create a seven-day Updating period', function (): void {
    $assistant = scholarshipPeriodsUiUser('scholarship_assistant');
    $term = AcademicTerm::active();

    Livewire::actingAs($assistant)
        ->test(ScholarshipPeriods::class)
        ->set('ruleAcademicTermId', (string) $term->id)
        ->set('rulePurpose', ScholarshipApplicationPurpose::UpdatingMidterm->value)
        ->set('gratisRequiredHours', 60)
        ->set('fellowshipRequiredCount', 4)
        ->set('caregroupRequiredCount', 8)
        ->set('devotionRequiredMonths', 4)
        ->set('maximumGwa', 2.50)
        ->set('approvalPolicyReference', 'Scholarship office policy memo 2026-11')
        ->call('saveRule')
        ->assertHasNoErrors()
        ->set('cycleAcademicTermId', (string) $term->id)
        ->set('cyclePurpose', ScholarshipApplicationPurpose::UpdatingMidterm->value)
        ->set('cycleOpensAt', '2026-11-10T00:00')
         ->set('cycleClosesAt', '2026-11-16T23:59')
         ->call('saveCycle')
         ->assertHasNoErrors()
         ->assertSet('showCycleModal', false)
         ->assertSee('Updating Midterm');

    expect(ScholarshipRuleSet::query()
        ->where('academic_term_id', $term->id)
        ->where('purpose', ScholarshipApplicationPurpose::UpdatingMidterm->value)
        ->where('configuration->approval_policy', 'Scholarship office policy memo 2026-11')
        ->exists())->toBeTrue()
        ->and(ScholarshipCycle::query()
            ->where('academic_term_id', $term->id)
            ->where('purpose', ScholarshipApplicationPurpose::UpdatingMidterm->value)
            ->exists())->toBeTrue();
});

test('scholarship period screen rejects an Updating period longer than seven calendar dates', function (): void {
    $head = scholarshipPeriodsUiUser('scholarship_head');
    $term = AcademicTerm::active();

    ScholarshipRuleSet::createPublished($term->id, ScholarshipApplicationPurpose::UpdatingFinals->value, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => null],
    ], $head->id);

    Livewire::actingAs($head)
        ->test(ScholarshipPeriods::class)
        ->set('cycleAcademicTermId', (string) $term->id)
        ->set('cyclePurpose', ScholarshipApplicationPurpose::UpdatingFinals->value)
        ->set('cycleOpensAt', '2026-11-10T00:00')
        ->set('cycleClosesAt', '2026-11-17T23:59')
        ->call('saveCycle')
        ->assertHasErrors('cycleClosesAt');

    expect(ScholarshipCycle::query()->count())->toBe(0);
});

test('students cannot open scholarship period management', function (): void {
    $student = scholarshipPeriodsUiUser('student');

    $this->actingAs($student)
        ->get(route('admin.scholarship-periods'))
        ->assertForbidden();
});
