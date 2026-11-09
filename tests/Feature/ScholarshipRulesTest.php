<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\AdminDevotionNotebooks;
use App\Livewire\SystemSettings as SystemSettingsComponent;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\StudentComplianceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function scholarshipRulesSuperAdmin(): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $user->assignRole('superadmin');

    return $user->fresh();
}

function scholarshipRulesScholarshipHead(): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'scholarship_position' => 'scholar_head',
    ]);
    $user->assignRole('admin');

    return $user->fresh();
}

test('devotion month count is saved as an active scholarship rule', function (): void {
    $admin = scholarshipRulesSuperAdmin();

    Livewire::actingAs($admin)
        ->test(SystemSettingsComponent::class)
        ->set('gratisRequiredHours', 72)
        ->set('fellowshipRequiredCount', 5)
        ->set('caregroupRequiredCount', 9)
        ->set('devotionRequiredMonths', 6)
        ->set('maximumGwa', 2.75)
        ->call('save')
        ->assertHasNoErrors();

    $activeRules = ScholarshipRuleSet::query()->active()->latest('version')->firstOrFail();

    expect($activeRules->version)->toBe(2)
        ->and($activeRules->gratis_required_hours)->toBe(72)
        ->and($activeRules->fellowship_required_count)->toBe(5)
        ->and($activeRules->caregroup_required_count)->toBe(9)
        ->and($activeRules->devotion_required_months)->toBe(6)
        ->and($activeRules->maximum_gwa)->toBe(2.75)
        ->and(ScholarshipRuleSet::query()->where('version', 1)->value('is_active'))->toBeFalse();
    expect(AuditLog::query()
        ->where('module', 'scholarship')
        ->where('action', 'rule_set_published')
        ->where('target_id', $activeRules->id)
        ->where('user_id', $admin->id)
        ->exists())->toBeTrue();

    $service = app(StudentComplianceService::class);
    expect($service->devotionRequiredMonths())->toBe(6)
        ->and($service->devotionMonthlyStatus(User::factory()->create(), AcademicTerm::activeId()))->toHaveCount(6);

    Livewire::actingAs(scholarshipRulesScholarshipHead())
        ->test(AdminDevotionNotebooks::class)
        ->assertSee('Month 6');
});

test('global system settings preserve active scoped rules', function (): void {
    $admin = scholarshipRulesSuperAdmin();
    $term = AcademicTerm::active();
    $scoped = ScholarshipRuleSet::createPublished(
        $term->id,
        ScholarshipApplicationPurpose::Renewal->value,
        [
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
        ],
        $admin->id,
    );

    Livewire::actingAs($admin)
        ->test(SystemSettingsComponent::class)
        ->set('gratisRequiredHours', 72)
        ->call('save')
        ->assertHasNoErrors();

    expect($scoped->fresh()->is_active)->toBeTrue()
        ->and(ScholarshipRuleSet::forTermAndPurpose($term->id, ScholarshipApplicationPurpose::Renewal->value)?->id)
        ->toBe($scoped->id);
});

test('updating and renewal use separate requirement checklists', function (): void {
    $student = User::factory()->create();
    $termId = AcademicTerm::activeId();
    $service = app(StudentComplianceService::class);

    $updatingKeys = collect($service->updatingChecklist($student, $termId))->pluck('key');
    $renewalKeys = collect($service->renewalChecklist($student, $termId))->pluck('key');

    expect($updatingKeys)
        ->toHaveCount(4)
        ->toContain('devotion_notebook')
        ->not->toContain('grade_slip');
    expect($renewalKeys)
        ->toHaveCount(5)
        ->toContain('grade_slip')
        ->toContain('old_cor')
        ->not->toContain('devotion_notebook');
});

test('renewal does not treat unverified attendance as complete', function (): void {
    $student = User::factory()->create();
    $termId = AcademicTerm::activeId();
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $termId,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-UNVERIFIED-001',
    ]);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_at' => now(),
        'duty_type' => 'advance_duty',
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $termId,
            'title' => 'Pending Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);

        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'meeting_date' => now()->subDays($index + 10)->toDateString(),
            'attended' => true,
        ]);
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/pending-attendance.pdf',
        'status' => 'verified',
        'verified_at' => now(),
        'gwa' => 2.25,
    ]);

    expect(app(StudentComplianceService::class)->renewalRequirementsComplete($student, $termId))
        ->toBeFalse();
});

test('a renewal window closes at its exact closing timestamp', function (): void {
    $now = now()->startOfSecond();
    $this->travelTo($now);

    RenewalWindow::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'opens_at' => $now->copy()->subHour(),
        'closes_at' => $now,
        'is_active' => true,
    ]);

    expect(RenewalWindow::query()->active()->exists())->toBeFalse();

    $this->travelBack();
});

test('scholarship document route never serves a public-storage fallback and audits private views', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $head = scholarshipRulesScholarshipHead();
    $student = User::factory()->create();
    $termId = AcademicTerm::activeId();
    $submission = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/private.pdf',
        'status' => 'pending',
        'gwa' => 2.25,
    ]);

    Storage::disk('public')->put($submission->file_path, 'public document');

    $url = route('scholarship.documents.file', [
        'type' => 'grade-slip',
        'document' => $submission->id,
    ]);

    $this->actingAs($head)->get($url)->assertNotFound();

    Storage::disk('local')->put($submission->file_path, 'private document');

    $this->actingAs($head)
        ->get($url)
        ->assertOk()
        ->assertStreamedContent('private document');

    expect(AuditLog::query()
        ->where('module', 'scholarship')
        ->where('action', 'document_viewed')
        ->where('target_id', $submission->id)
        ->where('user_id', $head->id)
        ->exists())->toBeTrue();
});
