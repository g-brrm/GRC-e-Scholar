<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function scholarshipWorkflowStaff(): User
{
    $staff = User::factory()->create();
    assignTestPrimaryRole($staff, 'scholarship_head');

    return $staff->fresh();
}

test('updating cycles cover exactly seven inclusive Manila calendar dates', function (): void {
    $staff = scholarshipWorkflowStaff();
    $term = AcademicTerm::active();
    $service = app(ScholarshipApplicationService::class);

    $cycle = $service->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
        'opens_at' => '2026-11-01 00:00:00',
        'closes_at' => '2026-11-07 23:59:59',
        'is_active' => true,
    ], $staff);

    expect($cycle->isOpen(CarbonImmutable::parse('2026-11-07 12:00:00', 'Asia/Manila')))->toBeTrue()
        ->and($cycle->isOpen(CarbonImmutable::parse('2026-11-08 00:00:00', 'Asia/Manila')))->toBeFalse();

    expect(fn (): ScholarshipCycle => $service->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => ScholarshipApplicationPurpose::UpdatingFinals->value,
        'opens_at' => '2026-11-01 00:00:00',
        'closes_at' => '2026-11-08 23:59:59',
        'is_active' => true,
    ], $staff))->toThrow(ValidationException::class);
});

test('updating submission stores the exact scoped rule and evaluation snapshot', function (): void {
    $staff = scholarshipWorkflowStaff();
    $student = User::factory()->create();
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;

    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => null],
    ], $staff->id);

    $updatingOpensAt = now()->subDays(3)->startOfDay();
    $updatingClosesAt = $updatingOpensAt->copy()->addDays(6)->endOfDay();

    $cycle = app(ScholarshipApplicationService::class)->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => $updatingOpensAt,
        'closes_at' => $updatingClosesAt,
        'is_active' => true,
    ], $staff);

    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);

    expect($application->scholarship_rule_set_id)->toBe($rules->id)
        ->and($application->status)->toBe('pending_review')
        ->and($application->rule_snapshot['version'])->toBe($rules->version)
        ->and($application->rule_snapshot['purpose'])->toBe($purpose)
        ->and($application->evaluation_snapshot['purpose'])->toBe($purpose)
        ->and($application->evaluation_snapshot['term_id'])->toBe($term->id);
});

test('renewal cycles may use an enrollment-linked arbitrary window and prevent duplicate submission', function (): void {
    $staff = scholarshipWorkflowStaff();
    $student = User::factory()->create();
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $service = app(ScholarshipApplicationService::class);
    $purpose = ScholarshipApplicationPurpose::Renewal->value;

    ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
    ], $staff->id);

    $cycle = $service->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDays(4),
        'closes_at' => now()->addDays(10),
        'is_active' => true,
    ], $staff);

    $request = $service->submitRenewal($student, $cycle, now()->addDays(2)->toDateString());

    expect($request)->toBeInstanceOf(RenewalRequest::class)
        ->and($request->status)->toBe('pending_review')
        ->and($request->renewal_window_id)->not->toBeNull()
        ->and($request->rule_snapshot['id'])->toBe($request->scholarship_rule_set_id)
        ->and($request->compliance_snapshot['purpose'])->toBe($purpose);

    expect(fn (): RenewalRequest => $service->submitRenewal($student, $cycle))
        ->toThrow(ValidationException::class);
});

test('an edited enrollment-linked renewal window updates its unsent cycle dates', function (): void {
    $staff = scholarshipWorkflowStaff();
    $term = AcademicTerm::active();
    $service = app(ScholarshipApplicationService::class);
    $purpose = ScholarshipApplicationPurpose::Renewal->value;

    ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
    ], $staff->id);

    $cycle = $service->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->addDay(),
        'closes_at' => now()->addDays(10),
        'is_active' => true,
    ], $staff);
    $window = RenewalWindow::query()->findOrFail($cycle->renewal_window_id);
    $window->update([
        'opens_at' => now()->addDays(2),
        'closes_at' => now()->addDays(14),
        'is_active' => false,
    ]);

    $synced = $service->cycleForRenewalWindow($window);

    expect($synced->opens_at->equalTo($window->opens_at))->toBeTrue()
        ->and($synced->closes_at->equalTo($window->closes_at))->toBeTrue()
        ->and($synced->is_active)->toBeFalse();
});

test('renewal drafts can be started before document verification and retain a scoped submission snapshot', function (): void {
    $staff = scholarshipWorkflowStaff();
    $student = User::factory()->create();
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $service = app(ScholarshipApplicationService::class);
    $purpose = ScholarshipApplicationPurpose::Renewal->value;

    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $staff->id);

    $cycle = $service->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ], $staff);

    $draft = $service->startRenewal($student, $cycle, now()->addDay()->toDateString());
    $submitted = $service->submitRenewal($student, $cycle, now()->addDay()->toDateString());

    expect($draft->status)->toBe('draft')
        ->and($submitted->status)->toBe('pending_review')
        ->and($submitted->scholarship_rule_set_id)->toBe($rules->id)
        ->and($submitted->compliance_snapshot['rule_set']['version'])->toBe($rules->version);
});
