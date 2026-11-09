<?php

namespace App\Livewire;

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Services\ScholarshipApplicationService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;

#[Title('Updating')]
class StudentUpdating extends StudentBaseComponent
{
    public function submit(int $cycleId, ScholarshipApplicationService $applicationService): void
    {
        $this->authorizeStudentAccess();

        $cycle = ScholarshipCycle::query()->findOrFail($cycleId);

        if (! $cycle->isUpdating()) {
            throw ValidationException::withMessages([
                'application' => 'This period is not an Updating period.',
            ]);
        }

        try {
            $applicationService->submitUpdating(auth()->user(), $cycle);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->dispatch('toast', message: 'Application submitted for review.', type: 'success');
    }

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $termId = AcademicTerm::activeId();

        if ($termId === null) {
            return view('livewire.student-updating', [
                'cycles' => collect(),
                'applications' => collect(),
                'checklists' => [],
                'rules' => [],
            ]);
        }

        $cycles = ScholarshipCycle::query()
            ->where('academic_term_id', $termId)
            ->whereIn('purpose', [
                ScholarshipApplicationPurpose::UpdatingMidterm->value,
                ScholarshipApplicationPurpose::UpdatingFinals->value,
            ])
            ->where('is_active', true)
            ->where('closes_at', '>=', now('Asia/Manila')->utc())
            ->orderBy('opens_at')
            ->get();

        $applications = UpdatingApplication::query()
            ->with('scholarshipRuleSet')
            ->where('user_id', auth()->id())
            ->whereIn('scholarship_cycle_id', $cycles->modelKeys())
            ->get()
            ->keyBy('scholarship_cycle_id');

        $rules = [];
        $checklists = [];
        $complianceService = app(StudentComplianceService::class);

        foreach ($cycles as $cycle) {
            $rules[$cycle->id] = $applications[$cycle->id]?->scholarshipRuleSet
                ?? ScholarshipRuleSet::forTermAndPurpose($termId, $cycle->purpose);

            $checklists[$cycle->id] = $rules[$cycle->id] === null
                ? []
                : $complianceService->updatingChecklist(
                    auth()->user(),
                    $termId,
                    $rules[$cycle->id],
                );
        }

        return view('livewire.student-updating', compact(
            'cycles',
            'applications',
            'checklists',
            'rules',
        ));
    }
}
