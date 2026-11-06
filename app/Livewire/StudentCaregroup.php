<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;

#[Title('Caregroup Attendance')]
class StudentCaregroup extends StudentBaseComponent
{
    public string $caregroupStatus = 'not_started';

    public int $attended = 0;

    public int $totalMeetings = 0;

    public bool $isRequirementMet = false;

    public $attendanceRecords = [];

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $termId = AcademicTerm::activeId();

        if ($termId !== null) {
            $user = auth()->user();
            $service = app(StudentComplianceService::class);

            $caregroup = $service->deriveCaregroupStatus($user, $termId);
            $this->caregroupStatus = $caregroup['status'];
            $this->attended = $caregroup['attended'];
            $this->totalMeetings = $caregroup['total'];
            $this->isRequirementMet = $caregroup['requirementMet'];

            $this->attendanceRecords = CaregroupAttendance::query()
                ->where('user_id', $user->id)
                ->where('academic_term_id', $termId)
                ->orderBy('meeting_date', 'desc')
                ->get();
        }

        return view('livewire.student-caregroup');
    }
}
