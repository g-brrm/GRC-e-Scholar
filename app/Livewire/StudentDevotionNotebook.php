<?php

namespace App\Livewire;

use App\Livewire\Concerns\HasStudentFileUpload;
use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

#[Title('Devotion Notebook')]
class StudentDevotionNotebook extends StudentBaseComponent
{
    use HasStudentFileUpload, WithFileUploads;

    public array $months = [];

    public string $overallStatus = 'not_started';

    public $file = null;

    public ?int $uploadMonth = null;

    public bool $showUploadModal = false;

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $service = app(StudentComplianceService::class);
        $user = auth()->user();
        $termId = AcademicTerm::activeId();

        if ($termId !== null) {
            $this->months = $service->devotionMonthlyStatus($user, $termId);
            $this->overallStatus = $this->deriveOverallStatus($this->months);
        }

        return view('livewire.student-devotion-notebook');
    }

    public function openUploadModal(int $month): void
    {
        $this->authorizeStudentAccess();
        $requiredMonths = app(StudentComplianceService::class)->devotionRequiredMonths();

        abort_unless(
            $month >= 1 && $month <= $requiredMonths,
            422,
            'Invalid devotion notebook month.'
        );

        $this->uploadMonth = $month;
        $this->showUploadModal = true;
    }

    public function uploadDevotion(): void
    {
        $this->authorizeStudentAccess();
        $requiredMonths = app(StudentComplianceService::class)->devotionRequiredMonths();

        $this->validate(array_merge(
            $this->studentFileRules(),
            [
                'uploadMonth' => [
                    'required',
                    'integer',
                    'between:1,'.$requiredMonths,
                ],
            ],
        ));

        $user = auth()->user();
        $termId = AcademicTerm::activeId();
        abort_if($termId === null, 400, 'No active academic term.');

        $existingNotebook = DevotionNotebook::query()
            ->where('user_id', $user->id)
            ->where('academic_term_id', $termId)
            ->where('month_number', $this->uploadMonth)
            ->first();

        if ($existingNotebook !== null && $existingNotebook->status !== 'rejected') {
            throw ValidationException::withMessages([
                'file' => 'This month is already submitted. Re-uploading is available only after rejection.',
            ]);
        }

        $uploadedPath = $this->file->getRealPath();
        if (is_string($uploadedPath) && is_file($uploadedPath)) {
            $uploadedHash = hash_file('sha256', $uploadedPath);
            $disk = \Illuminate\Support\Facades\Storage::disk('local');
            $previousNotebooks = DevotionNotebook::query()
                ->where('user_id', $user->id)
                ->whereNotNull('file_path')
                ->get(['id', 'file_path']);

            foreach ($previousNotebooks as $previous) {
                $previousPath = (string) $previous->file_path;
                if ($previousPath === '' || ! $disk->exists($previousPath)) {
                    continue;
                }

                $fullPreviousPath = $disk->path($previousPath);
                if (is_file($fullPreviousPath) && hash_equals($uploadedHash, (string) hash_file('sha256', $fullPreviousPath))) {
                    throw ValidationException::withMessages([
                        'file' => 'This exact devotion notebook file has already been uploaded. Please upload a different photo or document.',
                    ]);
                }
            }
        }

        if ($existingNotebook !== null) {
            $this->deleteOldStudentFile($existingNotebook->file_path);
        }

        $filePath = $this->file->store(
            "devotion-notebooks/{$termId}/{$user->id}",
            'local',
        );

        $data = [
            'submission_date' => now(),
            'file_path' => $filePath,
            'status' => 'pending',
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];

        if ($existingNotebook !== null) {
            $existingNotebook->update($data);
        } else {
            DevotionNotebook::query()->create([
                'user_id' => $user->id,
                'academic_term_id' => $termId,
                'month_number' => $this->uploadMonth,
                ...$data,
            ]);
        }

        // Refresh data
        $service = app(StudentComplianceService::class);
        $this->months = $service->devotionMonthlyStatus($user, $termId);
        $this->overallStatus = $this->deriveOverallStatus($this->months);

        $this->closeUploadModal();

        $this->dispatch('toast', message: 'Devotion notebook uploaded successfully!', type: 'success');
    }

    public function closeUploadModal(): void
    {
        $this->showUploadModal = false;
        $this->uploadMonth = null;
        $this->file = null;
    }

    private function deriveOverallStatus(array $months): string
    {
        $statuses = collect($months)->pluck('status');

        if ($statuses->every(fn (string $s): bool => $s === 'approved')) {
            return 'complete';
        }

        if ($statuses->contains(fn (string $s): bool => $s === 'rejected')) {
            return 'rejected';
        }

        if ($statuses->contains(fn (string $s): bool => $s === 'pending')) {
            return 'pending_verification';
        }

        if ($statuses->every(fn (string $s): bool => $s === 'not_started')) {
            return 'not_started';
        }

        return 'in_progress';
    }
}
