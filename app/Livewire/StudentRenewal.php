<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Title;

#[Title('Renewal')]
class StudentRenewal extends StudentBaseComponent
{
    public array $checklist = [];

    public bool $isAllComplete = false;

    public ?string $selectedRenewalDate = null;

    public string $minDate = '';

    public bool $hasActiveRenewalWindow = false;

    public $existingRequest = null;

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $service = app(StudentComplianceService::class);
        $user = auth()->user();
        $termId = AcademicTerm::activeId();

        $this->checklist = [];
        $this->existingRequest = null;
        $this->isAllComplete = false;
        $this->minDate = now()->format('Y-m-d');
        $this->hasActiveRenewalWindow = false;

        if ($termId !== null) {
            $this->checklist = $service->complianceChecklist($user, $termId);
            $this->isAllComplete = collect($this->checklist)->every(fn ($item) => $item['isComplete']);
            $this->hasActiveRenewalWindow = RenewalWindow::query()
                ->where('academic_term_id', $termId)
                ->active()
                ->exists();

            $this->existingRequest = RenewalRequest::query()
                ->where('user_id', $user->id)
                ->where('academic_term_id', $termId)
                ->latest()
                ->first();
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

        $existing = RenewalRequest::query()
            ->where('user_id', $user->id)
            ->where('academic_term_id', $termId)
            ->exists();

        if ($existing) {
            $this->dispatch('toast', message: 'You already have a renewal request for this term.', type: 'warning');

            return;
        }

        $complianceService = app(StudentComplianceService::class);

        abort_unless($complianceService->isEligibleForRenewal($user, $termId), 403, 'You are not eligible for renewal.');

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

        try {
            RenewalRequest::query()->create([
                'user_id' => $user->id,
                'academic_term_id' => $termId,
                'renewal_window_id' => $window->id,
                'status' => 'submitted',
                'selected_renewal_date' => $this->selectedRenewalDate,
            ]);
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            $this->addError('renewalWindow', 'You already have a renewal request for this term.');

            return;
        }

        $this->dispatch('toast', message: 'Renewal application submitted successfully!', type: 'success');
    }
}
