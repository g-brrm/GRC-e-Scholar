<?php

namespace App\Livewire;

use App\Contracts\PrivateDocumentStorage;
use App\Livewire\Concerns\HasStudentFileUpload;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use App\Rules\MaxGwa;
use App\Services\ScholarshipStudentDocumentService;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

#[Title('Grade Slip')]
class StudentGradeSlip extends StudentBaseComponent
{
    use HasStudentFileUpload, WithFileUploads;

    public string $status = 'not_started';

    public string $description = '';

    public ?GradeSlipSubmission $existingSubmission = null;

    public string $gwa = '';

    public float $maximumGwa = StudentComplianceService::MIN_GWA;

    public $file = null;

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $service = app(StudentComplianceService::class);
        $this->maximumGwa = $service->maximumGwa();
        $user = auth()->user();
        $termId = AcademicTerm::activeId();

        if ($termId !== null) {
            $statusData = $service->gradeSlipStatusWithDescription($user, $termId);
            $this->status = $statusData['status'];
            $this->description = $statusData['description'];

            $this->existingSubmission = GradeSlipSubmission::query()
                ->forCurrentUser()
                ->forTerm($termId)
                ->latest('submission_date')
                ->with('studentDocument')
                ->first();

            if ($this->gwa === '' && $this->existingSubmission?->status === 'rejected' && $this->existingSubmission->gwa !== null) {
                $this->gwa = number_format((float) $this->existingSubmission->gwa, 2, '.', '');
            }
        }

        return view('livewire.student-grade-slip');
    }

    public function submitGradeSlip(): void
    {
        $this->authorizeStudentAccess();

        $user = auth()->user();
        $termId = AcademicTerm::activeId();
        abort_if($termId === null, 400, 'No active academic term.');
        $maximumGwa = app(StudentComplianceService::class)->maximumGwa();

        if (GradeSlipSubmission::query()
            ->where('user_id', $user->id)
            ->where('academic_term_id', $termId)
            ->exists()) {
            throw ValidationException::withMessages([
                'file' => 'Your current grade slip is already submitted. Resubmission is available only after rejection.',
            ]);
        }

        $this->validate(array_merge(
            $this->studentFileRules(),
            [
                'gwa' => ['required', 'numeric', 'between:1.00,5.00', new MaxGwa($maximumGwa)],
            ]
        ));

        $documentService = app(ScholarshipStudentDocumentService::class);
        $stored = $documentService->storeUpload($this->file, $user, $termId, 'gradeslip');

        if ($stored->checksum !== '' && \App\Models\ScholarshipStudentDocument::query()
            ->where('user_id', $user->id)
            ->where('type', 'gradeslip')
            ->where('checksum', $stored->checksum)
            ->exists()) {
            app(PrivateDocumentStorage::class)->delete($stored->providerKey);
            throw ValidationException::withMessages([
                'file' => 'This exact grade slip file has already been uploaded. Please upload a new, valid file.',
            ]);
        }

        try {
            DB::transaction(function () use ($documentService, $stored, $user, $termId): void {
                $studentDocument = $documentService->createFromUpload(
                    $stored,
                    $user,
                    $termId,
                    'gradeslip',
                    $user,
                    'grade_slip_submission',
                );
                $submission = GradeSlipSubmission::query()->create([
                    'user_id' => $user->id,
                    'academic_term_id' => $termId,
                    'submission_date' => now(),
                    'file_path' => null,
                    'scholarship_student_document_id' => $studentDocument->id,
                    'gwa' => $this->gwa,
                    'status' => 'pending',
                ]);

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'grade_slip_submitted',
                    $user,
                    $submission,
                    ['academic_term_id' => $termId, 'gwa' => $this->gwa],
                );
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                app(PrivateDocumentStorage::class)->delete($stored->providerKey);
                throw $exception;
            }

            app(PrivateDocumentStorage::class)->delete($stored->providerKey);
            throw ValidationException::withMessages([
                'file' => 'A grade slip for this term was submitted already. Refresh the page to see its status.',
            ]);
        } catch (\Throwable $exception) {
            app(PrivateDocumentStorage::class)->delete($stored->providerKey);
            throw $exception;
        }

        $this->refreshStatusData($user, $termId);
        $this->reset(['gwa', 'file']);

        $this->dispatch('toast', message: 'Grade slip submitted successfully!', type: 'success');
    }

    public function reSubmitGradeSlip(): void
    {
        $this->authorizeStudentAccess();

        $user = auth()->user();
        $termId = AcademicTerm::activeId();
        abort_if($termId === null, 400, 'No active academic term.');
        $maximumGwa = app(StudentComplianceService::class)->maximumGwa();

        $existingSubmission = GradeSlipSubmission::query()
            ->where('user_id', $user->id)
            ->where('academic_term_id', $termId)
            ->first();

        abort_unless($existingSubmission?->status === 'rejected', 403, 'You can only resubmit a rejected grade slip.');

        $this->validate(array_merge(
            $this->studentFileRules(),
            [
                'gwa' => ['required', 'numeric', 'between:1.00,5.00', new MaxGwa($maximumGwa)],
            ]
        ));

        $existingSubmission->loadMissing('studentDocument');
        $documentService = app(ScholarshipStudentDocumentService::class);
        $previousDocument = $documentService->bridgeGradeSlip($existingSubmission, verifiedOnly: false);
        $stored = $documentService->storeUpload($this->file, $user, $termId, 'gradeslip');

        if ($stored->checksum !== '' && \App\Models\ScholarshipStudentDocument::query()
            ->where('user_id', $user->id)
            ->where('type', 'gradeslip')
            ->where('checksum', $stored->checksum)
            ->exists()) {
            app(PrivateDocumentStorage::class)->delete($stored->providerKey);
            throw ValidationException::withMessages([
                'file' => 'This exact grade slip file has already been uploaded. Please upload a new replacement file.',
            ]);
        }

        try {
            DB::transaction(function () use ($documentService, $existingSubmission, $previousDocument, $stored, $user, $termId): void {
                $submission = GradeSlipSubmission::query()->whereKey($existingSubmission->id)->lockForUpdate()->firstOrFail();

                if ($submission->status !== 'rejected') {
                    throw ValidationException::withMessages([
                        'file' => 'The grade slip is no longer rejected and cannot be replaced.',
                    ]);
                }

                $studentDocument = $documentService->createFromUpload(
                    $stored,
                    $user,
                    $termId,
                    'gradeslip',
                    $user,
                    'grade_slip_submission',
                    $submission->id,
                    $previousDocument,
                );

                $submission->forceFill([
                    'submission_date' => now(),
                    'file_path' => null,
                    'scholarship_student_document_id' => $studentDocument->id,
                    'gwa' => $this->gwa,
                    'status' => 'pending',
                    'verified_by' => null,
                    'verified_at' => null,
                    'notes' => null,
                ])->save();

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'grade_slip_resubmitted',
                    $user,
                    $submission,
                    ['academic_term_id' => $termId, 'previous_document_id' => $previousDocument?->id],
                );
            });
        } catch (\Throwable $exception) {
            app(PrivateDocumentStorage::class)->delete($stored->providerKey);
            throw $exception;
        }

        $this->refreshStatusData($user, $termId);
        $this->reset(['gwa', 'file']);

        $this->dispatch('toast', message: 'Grade slip resubmitted successfully!', type: 'success');
    }

    private function refreshStatusData($user, int $termId): void
    {
        $service = app(StudentComplianceService::class);
        $statusData = $service->gradeSlipStatusWithDescription($user, $termId);
        $this->status = $statusData['status'];
        $this->description = $statusData['description'];
        $this->existingSubmission = GradeSlipSubmission::query()
            ->forCurrentUser()
            ->forTerm($termId)
            ->latest('submission_date')
            ->first();
    }
}
