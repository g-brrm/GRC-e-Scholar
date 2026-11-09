<?php

namespace App\Livewire;

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\Concerns\AuthorizesStudentAccess;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\EmployeeDutySchedule;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\StudentDutyAssignment;
use App\Services\StudentComplianceService;
use App\Services\UserQrCodeService;
use App\Support\SystemSettings;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Student Dashboard')]
class StudentDashboard extends Component
{
    use AuthorizesStudentAccess;

    // --- Attendance properties (existing) ---
    public ?AttendanceLog $todayLog = null;

    public ?AttendanceLog $latestLog = null;

    public int $totalAttendanceDays = 0;

    #[Locked]
    public string $qrSvg = '';

    // --- Compliance properties ---
    public string $currentTermLabel = '';

    // Gratis Hours
    public string $gratisStatus = 'not_started';

    public int $totalGratisHours = 0;

    public int $gratisRequiredHours = StudentComplianceService::MIN_GRATIS_HOURS;

    public int $fellowshipRequiredCount = StudentComplianceService::MIN_FELLOWSHIP_COUNT;

    public int $caregroupRequiredCount = StudentComplianceService::MIN_CAREGROUP_COUNT;

    public int $devotionRequiredMonths = StudentComplianceService::MAX_DEVOTION_MONTHS;

    public float $maximumGwa = StudentComplianceService::MIN_GWA;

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

    // Planned duty schedules (never counted as completed Gratis hours)
    public $upcomingDutySchedules = [];

    public ?StudentDutyAssignment $currentDutyAssignment = null;

    public $recentGratisHourEntries = [];

    // Renewal
    public bool $isEligibleForRenewal = false;

    public ?string $approvedVoucherCode = null;

    public ?string $approvedVoucherStatus = null;

    public function mount(UserQrCodeService $userQrCodeService): void
    {
        $this->authorizeStudentAccess();
        $this->qrSvg = $userQrCodeService->svgForUser(auth()->user(), 240);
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
            $this->upcomingFellowshipSchedules = [];
            $this->upcomingDutySchedules = [];
            $this->currentDutyAssignment = null;
            $this->recentGratisHourEntries = [];
            $this->approvedVoucherCode = null;
            $this->approvedVoucherStatus = null;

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
            $this->gratisRequiredHours = StudentComplianceService::MIN_GRATIS_HOURS;
            $this->fellowshipStatus = 'not_started';
            $this->fellowshipAttended = 0;
            $this->totalFellowshipEvents = 0;
            $this->fellowshipRequiredCount = StudentComplianceService::MIN_FELLOWSHIP_COUNT;
            $this->caregroupStatus = 'not_started';
            $this->caregroupAttended = 0;
            $this->totalCaregroupMeetings = 0;
            $this->caregroupRequiredCount = StudentComplianceService::MIN_CAREGROUP_COUNT;
            $this->devotionStatus = 'not_started';
            $this->devotionStatusDescription = 'No active term.';
            $this->devotionRequiredMonths = StudentComplianceService::MAX_DEVOTION_MONTHS;
            $this->gradeSlipStatus = 'not_started';
            $this->gradeSlipStatusDescription = 'No active term.';
            $this->maximumGwa = StudentComplianceService::MIN_GWA;
            $this->upcomingFellowshipSchedules = [];
            $this->upcomingDutySchedules = [];
            $this->currentDutyAssignment = null;
            $this->recentGratisHourEntries = [];
            $this->approvedVoucherCode = null;
            $this->approvedVoucherStatus = null;
            $this->isEligibleForRenewal = false;

            return;
        }

        $service = app(StudentComplianceService::class);
        $rules = $service->ruleSetFor($termId, ScholarshipApplicationPurpose::Renewal->value);
        $this->gratisRequiredHours = $service->requiredGratisHours($rules);
        $this->fellowshipRequiredCount = $service->requiredFellowshipCount($rules);
        $this->caregroupRequiredCount = $service->requiredCaregroupCount($rules);
        $this->devotionRequiredMonths = $service->devotionRequiredMonths($rules);
        $this->maximumGwa = $service->maximumGwa($rules);

        // ── Compliance data via service ──

        // Gratis Hours
        $gratis = $service->deriveGratisStatus($user, $termId, $rules);
        $this->gratisStatus = $gratis['status'];
        $this->totalGratisHours = (int) $gratis['totalHours'];

        // Fellowship Attendance
        $fellowship = $service->deriveFellowshipStatus($user, $termId, $rules);
        $this->fellowshipStatus = $fellowship['status'];
        $this->fellowshipAttended = $fellowship['attended'];
        $this->totalFellowshipEvents = $fellowship['total'];

        // Caregroup Attendance
        $caregroup = $service->deriveCaregroupStatus($user, $termId, $rules);
        $this->caregroupStatus = $caregroup['status'];
        $this->caregroupAttended = $caregroup['attended'];
        $this->totalCaregroupMeetings = $caregroup['total'];

        // Devotion Notebook
        $devotion = $service->devotionNotebookStatusWithDescription($user, $termId, $rules);
        $this->devotionStatus = $devotion['status'];
        $this->devotionStatusDescription = $devotion['description'];

        // Grade Slip
        $gradeSlip = $service->gradeSlipStatusWithDescription($user, $termId, $rules);
        $this->gradeSlipStatus = $gradeSlip['status'];
        $this->gradeSlipStatusDescription = $gradeSlip['description'];

        // Upcoming Fellowship Schedules
        $this->upcomingFellowshipSchedules = $service->upcomingFellowshipSchedules($termId);

        // Planned duty shifts are informational; only verified Gratis scans affect compliance.
        $this->upcomingDutySchedules = EmployeeDutySchedule::query()
            ->with([
                'employee:id,name,user_code',
                'department:id,name',
            ])
            ->where('student_id', $userId)
            ->where('academic_term_id', $termId)
            ->where('status', 'scheduled')
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        $this->currentDutyAssignment = StudentDutyAssignment::query()
            ->with('batch')
            ->where('student_id', $userId)
            ->where('academic_term_id', $termId)
            ->first();

        $this->recentGratisHourEntries = $this->currentDutyAssignment === null
            ? []
            : GratisHour::query()
                ->where('user_id', $userId)
                ->where('academic_term_id', $termId)
                ->where('student_duty_assignment_id', $this->currentDutyAssignment->id)
                ->latest('created_at')
                ->limit(5)
                ->get();

        $voucher = RenewalRequest::query()
            ->with('scholarshipVoucher')
            ->where('user_id', $userId)
            ->where('academic_term_id', $termId)
            ->where('status', 'approved')
            ->latest('id')
            ->first()
            ?->scholarshipVoucher;

        $this->approvedVoucherCode = $voucher?->code;
        $this->approvedVoucherStatus = $voucher?->status;

        // Renewal Eligibility
        $this->isEligibleForRenewal = $service->isEligibleForRenewal($user, $termId, $rules);
    }

    public function displayTimezone(): string
    {
        return SystemSettings::string('app.display_timezone', 'Asia/Manila');
    }
}
