<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Services\ScholarshipApplicationService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

#[Title('Renewal')]
class StudentRenewal extends StudentBaseComponent
{
    use WithFileUploads;

    public array $checklist = [];

    public bool $isAllComplete = false;

    public ?string $selectedRenewalDate = null;

    public string $minDate = '';

    public bool $hasActiveRenewalWindow = false;

    public mixed $existingRequest = null;

    public mixed $oldCorFile = null;

    public mixed $gradeslipFile = null;

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $service = app(StudentComplianceService::class);
        $user = auth()->user();
        $termId = AcademicTerm::activeId();

        $this->checklist = [];
        $this->existingRequest = null;
        $this->isAllComplete = false;
        $this->minDate = now('Asia/Manila')->format('Y-m-d');
        $this->hasActiveRenewalWindow = false;

        if ($termId !== null) {
            $this->hasActiveRenewalWindow = RenewalWindow::query()
                ->where('academic_term_id', $termId)
                ->active()
                ->exists();

            $this->existingRequest = RenewalRequest::query()
                ->with(['renewalDocuments', 'scholarshipRuleSet', 'scholarshipVoucher'])
                ->where('user_id', $user->id)
                ->where('academic_term_id', $termId)
                ->latest()
                ->first();

            if ($this->existingRequest?->selected_renewal_date) {
                $this->selectedRenewalDate = $this->existingRequest->selected_renewal_date->format('Y-m-d');
            }

            $this->checklist = $service->renewalChecklist(
                $user,
                $termId,
                $this->existingRequest?->scholarshipRuleSet,
            );
            $this->isAllComplete = collect($this->checklist)->every(fn (array $item): bool => $item['isComplete']);
        }

        return view('livewire.student-renewal');
    }

    /**
     * Submit a renewal request for the current term.
     */
    public function submitRenewal(): void
    {
        $this->authorizeStudentAccess();

        $user = auth()->user();
        $termId = AcademicTerm::activeId();

        abort_if($termId === null, 400, 'No active academic term.');

        $this->validate([
            'selectedRenewalDate' => 'required|date|after_or_equal:today',
        ]);

        $window = RenewalWindow::query()
            ->where('academic_term_id', $termId)
            ->active()
            ->first();

        if ($window === null) {
            $this->addError('renewalWindow', 'Renewal applications are currently closed.');

            return;
        }

        $cycle = app(ScholarshipApplicationService::class)->cycleForRenewalWindow($window);
        app(ScholarshipApplicationService::class)->submitRenewal($user, $cycle, $this->selectedRenewalDate);

        $this->dispatch('toast', message: 'Renewal application submitted for review.', type: 'success');
    }

    public function startRenewal(): void
    {
        $this->authorizeStudentAccess();
        $this->validate([
            'selectedRenewalDate' => 'required|date|after_or_equal:today',
        ]);

        $window = RenewalWindow::query()
            ->where('academic_term_id', AcademicTerm::activeId())
            ->active()
            ->first();

        if ($window === null) {
            $this->addError('renewalWindow', 'Renewal applications are currently closed.');

            return;
        }

        $cycle = app(ScholarshipApplicationService::class)->cycleForRenewalWindow($window);
        app(ScholarshipApplicationService::class)->startRenewal(
            auth()->user(),
            $cycle,
            $this->selectedRenewalDate,
        );

        $this->dispatch('toast', message: 'Renewal draft started. Upload the required documents.', type: 'success');
    }

    public function uploadDocument(string $type): void
    {
        $this->authorizeStudentAccess();

        if (! $this->existingRequest instanceof RenewalRequest) {
            $this->addError('document', 'Start a Renewal application before uploading documents.');

            return;
        }

        $property = $type === 'old_cor' ? 'oldCorFile' : ($type === 'gradeslip' ? 'gradeslipFile' : null);

        if ($property === null) {
            $this->addError('document', 'Select a valid Renewal document.');

            return;
        }

        $this->validate([
            $property => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:20480',
        ]);

        app(ScholarshipApplicationService::class)->attachRenewalDocument(
            $this->existingRequest,
            $type,
            $this->{$property},
            auth()->user(),
        );

        $this->reset($property);
        $this->dispatch('toast', message: 'Document uploaded and queued for verification.', type: 'success');
    }
}
