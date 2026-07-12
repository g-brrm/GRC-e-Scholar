<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Services\StudentComplianceService;
use App\Support\SystemSettings;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Student Dashboard')]
class StudentDashboard extends Component
{
    // --- Attendance properties (existing) ---
    public ?AttendanceLog $todayLog = null;

    public ?AttendanceLog $latestLog = null;

    public int $totalAttendanceDays = 0;

    // --- Compliance properties ---
    public string $currentTermLabel = '';

    // Gratis Hours
    public string $gratisStatus = 'not_started';

    public int $totalGratisHours = 0;

    // Fellowship Attendance
    public string $fellowshipStatus = 'not_started';

    public int $fellowshipAttended = 0;

    public int $totalFellowshipEvents = 0;

    // Caregroup Attendance
    public string $caregroupStatus = 'not_started';

    public int $caregroupAttended = 0;

    public int $totalCaregroupMeetings = 0;

    // Devotion Notebook
    public string $devotionStatus = 'not_started';

    public string $devotionStatusDescription = '';

    // Grade Slip
    public string $gradeSlipStatus = 'not_started';

    public string $gradeSlipStatusDescription = '';

    // Fellowship Schedules
    public $upcomingFellowshipSchedules = [];

    // Renewal
    public bool $isEligibleForRenewal = false;

    public function mount(): void
    {
        $this->authorizeStudentAccess();
        $this->loadSummary();
    }

    public function render()
    {
        return view('livewire.student-dashboard');
    }

    public function refreshDashboard(): void
    {
        $this->authorizeStudentAccess();
        $this->loadSummary();
    }

    private function loadSummary(): void
    {
        $userId = auth()->id();

        if ($userId === null) {
            $this->todayLog = null;
            $this->latestLog = null;
            $this->totalAttendanceDays = 0;

            return;
        }

        $user = auth()->user();
        $term = AcademicTerm::active();
        $termId = $term?->id;

        // ── Attendance (unchanged) ──

        $this->todayLog = AttendanceLog::query()
            ->where('user_id', $userId)
            ->whereDate('log_date', now()->toDateString())
            ->first();

        $this->latestLog = AttendanceLog::query()
            ->where('user_id', $userId)
            ->latest('log_date')
            ->latest('time_in')
            ->first();

        $this->totalAttendanceDays = AttendanceLog::query()
            ->where('user_id', $userId)
            ->count();

        // ── Term label ──

        $this->currentTermLabel = $term?->label ?? '';

        if ($termId === null) {
            // No active term — reset compliance properties to safe defaults
            $this->gratisStatus = 'not_started';
            $this->totalGratisHours = 0;
            $this->fellowshipStatus = 'not_started';
            $this->fellowshipAttended = 0;
            $this->totalFellowshipEvents = 0;
            $this->caregroupStatus = 'not_started';
            $this->caregroupAttended = 0;
            $this->totalCaregroupMeetings = 0;
            $this->devotionStatus = 'not_started';
            $this->devotionStatusDescription = 'No active term.';
            $this->gradeSlipStatus = 'not_started';
            $this->gradeSlipStatusDescription = 'No active term.';
            $this->upcomingFellowshipSchedules = [];
            $this->isEligibleForRenewal = false;

            return;
        }

        $service = app(StudentComplianceService::class);

        // ── Compliance data via service ──

        // Gratis Hours
        $gratis = $service->deriveGratisStatus($user, $termId);
        $this->gratisStatus = $gratis['status'];
        $this->totalGratisHours = (int) $gratis['totalHours'];

        // Fellowship Attendance
        $fellowship = $service->deriveFellowshipStatus($user, $termId);
        $this->fellowshipStatus = $fellowship['status'];
        $this->fellowshipAttended = $fellowship['attended'];
        $this->totalFellowshipEvents = $fellowship['total'];

        // Caregroup Attendance
        $caregroup = $service->deriveCaregroupStatus($user, $termId);
        $this->caregroupStatus = $caregroup['status'];
        $this->caregroupAttended = $caregroup['attended'];
        $this->totalCaregroupMeetings = $caregroup['total'];

        // Devotion Notebook
        $devotion = $service->devotionNotebookStatusWithDescription($user, $termId);
        $this->devotionStatus = $devotion['status'];
        $this->devotionStatusDescription = $devotion['description'];

        // Grade Slip
        $gradeSlip = $service->gradeSlipStatusWithDescription($user, $termId);
        $this->gradeSlipStatus = $gradeSlip['status'];
        $this->gradeSlipStatusDescription = $gradeSlip['description'];

        // Upcoming Fellowship Schedules
        $this->upcomingFellowshipSchedules = $service->upcomingFellowshipSchedules($termId);

        // Renewal Eligibility
        $this->isEligibleForRenewal = $service->isEligibleForRenewal($user, $termId);
    }

    public function displayTimezone(): string
    {
        return SystemSettings::string('app.display_timezone', 'Asia/Manila');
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
