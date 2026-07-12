<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('My Gratis Hours')]
class StudentGratisHours extends Component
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

        $gratisData = $termId !== null
            ? $service->deriveGratisStatus($user, $termId)
            : ['status' => 'not_started', 'totalHours' => 0.0, 'verifiedHours' => 0.0];

        return view('livewire.student-gratis-hours', [
            'gratisStatus' => $gratisData['status'],
            'totalGratisHours' => (int) $gratisData['totalHours'],
            'verifiedHours' => (int) $gratisData['verifiedHours'],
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
