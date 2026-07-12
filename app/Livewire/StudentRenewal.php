<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Renewal')]
class StudentRenewal extends Component
{
    public function mount(): void
    {
        $this->authorizeStudentAccess();
    }

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $service = app(StudentComplianceService::class);
        $user = auth()->user();
        $termId = AcademicTerm::activeId();

        $isEligible = false;
        $existingRequest = null;
        $currentTermLabel = AcademicTerm::active()?->label ?? 'No Active Term';

        if ($termId !== null) {
            $isEligible = $service->isEligibleForRenewal($user, $termId);

            $existingRequest = RenewalRequest::query()
                ->where('user_id', $user->id)
                ->where('academic_term_id', $termId)
                ->latest()
                ->first();
        }

        return view('livewire.student-renewal', [
            'isEligible' => $isEligible,
            'existingRequest' => $existingRequest,
            'currentTermLabel' => $currentTermLabel,
        ]);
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

        RenewalRequest::query()->create([
            'user_id' => $user->id,
            'academic_term_id' => $termId,
            'status' => 'submitted',
        ]);

        $this->dispatch('toast', message: 'Renewal application submitted successfully!', type: 'success');
    }

    private function authorizeStudentAccess(): void
    {
        $user = auth()->user();

        abort_unless(
            $user?->hasRole('student') && $user->can('portal.student.access'),
            403
        );
    }
}
