<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Services\StudentComplianceService;
use App\Livewire\Concerns\HasStudentFileUpload;
use Illuminate\Contracts\View\View;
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
        $this->uploadMonth = $month;
        $this->showUploadModal = true;
    }

    public function uploadDevotion(): void
    {
        $this->validate($this->studentFileRules());

        $user = auth()->user();
        $termId = AcademicTerm::activeId();
        abort_if($termId === null, 400, 'No active academic term.');

        $ext = $this->file->getClientOriginalExtension();
        $filePath = $this->file->storeAs(
            "devotion-notebooks/{$termId}/{$user->id}/",
            "month-{$this->uploadMonth}.{$ext}",
            'public'
        );

        DevotionNotebook::updateOrCreate(
            [
                'user_id' => $user->id,
                'academic_term_id' => $termId,
                'month_number' => $this->uploadMonth,
            ],
            [
                'submission_date' => now(),
                'file_path' => $filePath,
                'status' => 'pending',
                'rejection_reason' => null,
            ]
        );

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
