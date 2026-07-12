<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Fellowship Schedules')]
class StudentFellowships extends Component
{
    public function mount(): void
    {
        $this->authorizeStudentAccess();
    }

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $service = app(StudentComplianceService::class);
        $termId = AcademicTerm::activeId();

        return view('livewire.student-fellowships', [
            'schedules' => $termId !== null
                ? $service->upcomingFellowshipSchedules($termId)
                : collect(),
            'currentTermLabel' => AcademicTerm::active()?->label ?? 'No Active Term',
        ]);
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
