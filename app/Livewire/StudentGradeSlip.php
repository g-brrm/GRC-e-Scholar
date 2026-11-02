<?php

namespace App\Livewire;

use App\Livewire\Concerns\HasStudentFileUpload;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use App\Rules\MaxGwa;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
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

    public $file = null;

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $service = app(StudentComplianceService::class);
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
                ->first();
        }

        return view('livewire.student-grade-slip');
    }

    public function submitGradeSlip(): void
    {
        $this->authorizeStudentAccess();

        $this->validate(array_merge(
            $this->studentFileRules(),
            [
                'gwa' => ['required', 'numeric', 'between:1.00,5.00', new MaxGwa(2.50)],
            ]
        ));

        $user = auth()->user();
        $termId = AcademicTerm::activeId();
        abort_if($termId === null, 400, 'No active academic term.');

        $ext = $this->file->getClientOriginalExtension();
        $filePath = $this->file->storeAs(
            "grade-slips/{$termId}/{$user->id}/",
            "grade-slip.{$ext}",
            'public'
        );

        GradeSlipSubmission::updateOrCreate(
            [
                'user_id' => $user->id,
                'academic_term_id' => $termId,
            ],
            [
                'submission_date' => now(),
                'file_path' => $filePath,
                'gwa' => $this->gwa,
                'status' => 'pending',
            ]
        );

        $this->refreshStatusData($user, $termId);
        $this->reset(['gwa', 'file']);

        $this->dispatch('toast', message: 'Grade slip submitted successfully!', type: 'success');
    }

    public function reSubmitGradeSlip(): void
    {
        $this->authorizeStudentAccess();

        if ($this->existingSubmission === null || $this->existingSubmission->status !== 'rejected') {
            abort(403, 'You can only resubmit a rejected grade slip.');
        }

        $this->validate(array_merge(
            $this->studentFileRules(),
            [
                'gwa' => ['required', 'numeric', 'between:1.00,5.00', new MaxGwa(2.50)],
            ]
        ));

        $user = auth()->user();
        $termId = AcademicTerm::activeId();
        abort_if($termId === null, 400, 'No active academic term.');

        // Remove old file before storing the new one
        $this->deleteOldStudentFile($this->existingSubmission->file_path);

        $ext = $this->file->getClientOriginalExtension();
        $filePath = $this->file->storeAs(
            "grade-slips/{$termId}/{$user->id}/",
            "grade-slip.{$ext}",
            'public'
        );

        $this->existingSubmission->update([
            'submission_date' => now(),
            'file_path' => $filePath,
            'gwa' => $this->gwa,
            'status' => 'pending',
        ]);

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
