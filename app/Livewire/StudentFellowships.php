<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;

#[Title('Fellowship Schedules')]
class StudentFellowships extends StudentBaseComponent
{
    public int $attended = 0;

    public int $total = 0;

    public string $fellowshipStatus = 'not_started';

    public bool $isRequirementMet = false;

    public function render(): View
    {
        $termId = AcademicTerm::activeId();

        if ($termId !== null) {
            $user = auth()->user();
            $service = app(StudentComplianceService::class);

            $fellowship = $service->deriveFellowshipStatus($user, $termId);
            $this->attended = $fellowship['attended'];
            $this->total = $fellowship['total'];
            $this->fellowshipStatus = $fellowship['status'];
            $this->isRequirementMet = $fellowship['requirementMet'];

            $schedules = $service->upcomingFellowshipSchedulesWithAttendance($user, $termId);
        }

        return view('livewire.student-fellowships', [
            'schedules' => $schedules ?? collect(),
        ]);
    }
}
