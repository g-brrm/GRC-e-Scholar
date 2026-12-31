<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\StudentGradeSlip;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipStudentDocumentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

function reuseTerm(int $start, string $semester, string $startsOn, string $endsOn, bool $active = false): AcademicTerm
{
    return AcademicTerm::factory()->create([
        'academic_year_start' => $start,
        'academic_year_end' => $start + 1,
        'semester' => $semester,
        'starts_on' => $startsOn,
        'ends_on' => $endsOn,
        'is_active' => $active,
    ]);
}

/** @return array{User, AcademicTerm, ScholarshipCycle} */
function prepareRenewalReuse(): array
{
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $student = $student->fresh();
    $term = reuseTerm(2025, '1st Semester', '2025-08-01', '2025-12-20', true);
    $student->academicTerms()->syncWithoutDetaching([$term->id]);
    $rules = ScholarshipRuleSet::createPublished($term->id, ScholarshipApplicationPurpose::Renewal->value, [
        'gratis_required_hours' => 1,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.5,
        'configuration' => ['approval_policy' => 'confirmed'],
    ]);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'purpose' => ScholarshipApplicationPurpose::Renewal->value,
        'opens_at' => $window->opens_at,
        'closes_at' => $window->closes_at,
        'is_active' => true,
    ]);

    return [$student, $term, $cycle];
}

function addApprovedPriorCor(User $student, AcademicTerm $term, string $path): RenewalDocument
{
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subYear(),
        'closes_at' => now()->subYear()->addDays(10),
        'is_active' => false,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
    ]);

    return $request->renewalDocuments()->create([
        'type' => 'old_cor',
        'original_name' => basename($path),
        'mime_type' => 'application/pdf',
        'size_bytes' => 40,
        'checksum' => hash('sha256', $path),
        'provider' => 'filesystem',
        'provider_key' => $path,
        'status' => 'verified',
        'submitted_by' => $student->id,
    ]);
}

test('renewal start privately bridges a verified legacy grade slip and reuses the latest valid prior COR', function (): void {
    [$student, $activeTerm, $cycle] = prepareRenewalReuse();
    $priorFirstTerm = reuseTerm(2024, '1st Semester', '2024-08-01', '2024-12-20');
    $priorSecondTerm = reuseTerm(2024, '2nd Semester', '2025-01-05', '2025-05-20');

    Storage::disk('local')->put('legacy/grade-slip.pdf', 'legacy grade slip');
    Storage::disk('local')->put('prior/first-cor.pdf', 'older COR');
    Storage::disk('local')->put('prior/second-cor.pdf', 'latest COR');

    $gradeSlip = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $activeTerm->id,
        'submission_date' => now(),
        'file_path' => 'legacy/grade-slip.pdf',
        'status' => 'verified',
        'gwa' => 1.75,
    ]);
    addApprovedPriorCor($student, $priorFirstTerm, 'prior/first-cor.pdf');
    $latestCor = addApprovedPriorCor($student, $priorSecondTerm, 'prior/second-cor.pdf');

    $request = app(ScholarshipApplicationService::class)->startRenewal($student, $cycle);
    $documents = $request->renewalDocuments()->with('studentDocument')->get()->keyBy('type');

    expect($documents->get('gradeslip')?->status)->toBe('verified')
        ->and($documents->get('old_cor')?->status)->toBe('verified')
        ->and($documents->get('old_cor')?->scholarship_student_document_id)
        ->toBe($latestCor->fresh()->scholarship_student_document_id)
        ->and($gradeSlip->fresh()->scholarship_student_document_id)->not->toBeNull()
        ->and(Storage::disk('local')->exists('legacy/grade-slip.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists('prior/second-cor.pdf'))->toBeTrue()
        ->and(app(ScholarshipStudentDocumentService::class)->documentAvailable($documents->get('gradeslip')->studentDocument))->toBeTrue()
        ->and(RenewalRequest::query()->whereKey($request->id)->value('status'))->toBe('draft');
});

test('renewal start skips verified source rows whose backing files are missing', function (): void {
    [$student, $activeTerm, $cycle] = prepareRenewalReuse();
    $priorTerm = reuseTerm(2024, '2nd Semester', '2025-01-05', '2025-05-20');

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $activeTerm->id,
        'submission_date' => now(),
        'file_path' => 'legacy/missing-grade-slip.pdf',
        'status' => 'verified',
        'gwa' => 1.75,
    ]);
    $missingCor = addApprovedPriorCor($student, $priorTerm, 'prior/missing-cor.pdf');

    $request = app(ScholarshipApplicationService::class)->startRenewal($student, $cycle);

    expect($request->renewalDocuments()->count())->toBe(0)
        ->and($missingCor->fresh()->scholarship_student_document_id)->toBeNull();
});

test('new grade slip uploads use the shared private document record', function (): void {
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $student->academicTerms()->syncWithoutDetaching([$term->id]);

    Livewire::actingAs($student->fresh())
        ->test(StudentGradeSlip::class)
        ->set('file', UploadedFile::fake()->create('current-grade-slip.pdf', 100, 'application/pdf'))
        ->set('gwa', '1.75')
        ->call('submitGradeSlip')
        ->assertHasNoErrors();

    $submission = GradeSlipSubmission::query()->where('user_id', $student->id)->firstOrFail();
    $previousDocument = $submission->studentDocument;
    $previousProviderKey = $previousDocument->provider_key;

    expect($submission->file_path)->toBeNull()
        ->and($submission->studentDocument)->not->toBeNull()
        ->and(app(ScholarshipStudentDocumentService::class)->documentAvailable($submission->studentDocument))->toBeTrue();

    $this->actingAs($student->fresh())
        ->get(route('scholarship.documents.file', ['type' => 'grade-slip', 'document' => $submission->id]))
        ->assertOk();

    $submission->forceFill(['status' => 'rejected'])->save();
    Livewire::actingAs($student->fresh())
        ->test(StudentGradeSlip::class)
        ->set('file', UploadedFile::fake()->createWithContent('corrected-grade-slip.pdf', 'corrected grade slip bytes'))
        ->set('gwa', '1.80')
        ->call('reSubmitGradeSlip')
        ->assertHasNoErrors();

    expect($submission->fresh()->studentDocument->previous_document_id)->toBe($previousDocument->id)
        ->and(Storage::disk('local')->exists($previousProviderKey))->toBeTrue();
});
