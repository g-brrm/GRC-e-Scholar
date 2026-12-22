<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\RenewalDocumentVersion;
use App\Models\RenewalRequestAttempt;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\ScholarshipApplicationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
    Notification::fake();
});

/** @return array{User, User, ScholarshipCycle, ScholarshipApplicationService} */
function prepareRenewalCorrection(): array
{
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $student = $student->fresh();
    $student->academicTerms()->syncWithoutDetaching([$term->id]);
    $reviewer = User::factory()->create();
    assignTestPrimaryRole($reviewer, 'scholarship_head');
    $reviewer = $reviewer->fresh();

    $rules = ScholarshipRuleSet::createPublished($term->id, ScholarshipApplicationPurpose::Renewal->value, [
        'gratis_required_hours' => 1,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.5,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $reviewer->id);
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
        'created_by' => $reviewer->id,
    ]);

    return [$student, $reviewer, $cycle, app(ScholarshipApplicationService::class)];
}

test('rejected renewal document can be replaced alone and the same request can be resubmitted with history', function (): void {
    [$student, $reviewer, $cycle, $service] = prepareRenewalCorrection();
    $request = $service->startRenewal($student, $cycle);
    $oldCor = $service->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.pdf', 100, 'application/pdf'),
        $student,
    );
    $gradeSlip = $service->attachRenewalDocument(
        $request,
        'gradeslip',
        UploadedFile::fake()->create('gradeslip.pdf', 100, 'application/pdf'),
        $student,
    );
    $service->submitRenewal($student, $cycle);
    $oldProviderKey = $oldCor->provider_key;
    $oldStudentDocumentId = $oldCor->fresh()->scholarship_student_document_id;

    $service->verifyRenewalDocument($oldCor, $reviewer, 'rejected', 'The term is cropped off.');

    expect($request->fresh()->status)->toBe('draft')
        ->and($request->fresh()->submitted_at)->toBeNull()
        ->and($request->attempts()->latest('attempt_number')->value('status'))->toBe('document_rejected');

    Notification::assertSentTo($student, StudentPortalNotification::class, fn (StudentPortalNotification $notification): bool => str_contains($notification->message, 'The term is cropped off.'));

    expect(fn () => $service->attachRenewalDocument(
        $request->fresh(),
        'gradeslip',
        UploadedFile::fake()->create('replacement-grade.pdf', 100, 'application/pdf'),
        $student,
    ))->toThrow(ValidationException::class);

    $replacement = $service->attachRenewalDocument(
        $request->fresh(),
        'old_cor',
        UploadedFile::fake()->create('old-cor-corrected.pdf', 110, 'application/pdf'),
        $student,
    );

    expect($replacement->id)->toBe($oldCor->id)
        ->and($replacement->status)->toBe('pending')
        ->and($replacement->scholarship_student_document_id)->not->toBe($oldStudentDocumentId)
        ->and($replacement->studentDocument->previous_document_id)->toBe($oldStudentDocumentId)
        ->and(Storage::disk('local')->exists($oldProviderKey))->toBeTrue()
        ->and(RenewalDocumentVersion::query()->where('renewal_document_id', $oldCor->id)->count())->toBe(1)
        ->and(RenewalDocumentVersion::query()->where('renewal_document_id', $oldCor->id)->first()->status)->toBe('rejected')
        ->and(RenewalDocumentVersion::query()->where('renewal_document_id', $oldCor->id)->first()->review_notes)->toBe('The term is cropped off.')
        ->and($gradeSlip->fresh()->status)->toBe('pending');

    $resubmitted = $service->submitRenewal($student, $cycle);

    expect($resubmitted->id)->toBe($request->id)
        ->and($resubmitted->status)->toBe('pending_review')
        ->and(RenewalRequestAttempt::query()->where('renewal_request_id', $request->id)->count())->toBe(2)
        ->and(RenewalRequestAttempt::query()->where('renewal_request_id', $request->id)->orderByDesc('attempt_number')->value('attempt_number'))->toBe(2);
});

test('same renewal request cannot be resubmitted after its cycle closes', function (): void {
    [$student, $reviewer, $cycle, $service] = prepareRenewalCorrection();
    $request = $service->startRenewal($student, $cycle);
    $document = $service->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.pdf', 100, 'application/pdf'),
        $student,
    );
    $service->submitRenewal($student, $cycle);
    $service->verifyRenewalDocument($document, $reviewer, 'rejected', 'Unreadable scan.');

    $cycle->forceFill(['closes_at' => now()->subMinute(), 'is_active' => false])->save();

    expect(fn () => $service->submitRenewal($student, $cycle->fresh()))
        ->toThrow(ValidationException::class);

    expect($request->fresh()->status)->toBe('draft');
});
