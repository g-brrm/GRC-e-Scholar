<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesStudentAccess;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use App\Services\StudentComplianceService;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('My Compliance')]
class StudentComplianceHub extends Component
{
    use AuthorizesStudentAccess;

    #[Url(as: 'tab', history: true)]
    public string $tab = 'gratis';

    /** @var array<int, string> */
    private const VALID_TABS = ['gratis', 'fellowships', 'caregroup', 'devotion', 'grades'];

    public function mount(): void
    {
        $this->authorizeStudentAccess();

        if (! in_array($this->tab, self::VALID_TABS, true)) {
            $this->tab = 'gratis';
        }
    }

    public function selectTab(string $tab): void
    {
        if (in_array($tab, self::VALID_TABS, true)) {
            $this->tab = $tab;
        }
    }

    public function render()
    {
        $service = app(StudentComplianceService::class);
        $user = auth()->user();
        $term = AcademicTerm::active();
        $termId = $term?->id;
        $rules = $service->currentRuleSet();

        $requiredGratis = (int) ($rules->gratis_required_hours ?? StudentComplianceService::MIN_GRATIS_HOURS);
        $requiredFellowships = (int) ($rules->fellowship_required_count ?? StudentComplianceService::MIN_FELLOWSHIP_COUNT);
        $requiredCaregroup = (int) ($rules->caregroup_required_count ?? StudentComplianceService::MIN_CAREGROUP_COUNT);
        $requiredDevotion = (int) ($rules->devotion_required_months ?? StudentComplianceService::MAX_DEVOTION_MONTHS);
        $maximumGwa = (float) ($rules->maximum_gwa ?? StudentComplianceService::MIN_GWA);

        if ($termId !== null && $user !== null) {
            $gratis = $service->deriveGratisStatus($user, $termId, $rules);
            $fellowship = $service->deriveFellowshipStatus($user, $termId, $rules);
            $caregroup = $service->deriveCaregroupStatus($user, $termId, $rules);
            $devotionMonths = $service->devotionMonthlyStatus($user, $termId);
            $devotionApproved = collect($devotionMonths)->where('status', 'approved')->count();
            $devotionPending = collect($devotionMonths)->where('status', 'pending')->count();
            $devotionRejected = collect($devotionMonths)->where('status', 'rejected')->count();
            $devotionStatus = match (true) {
                $devotionApproved >= $requiredDevotion => 'complete',
                $devotionRejected > 0 => 'rejected',
                $devotionApproved > 0 || $devotionPending > 0 => 'in_progress',
                default => 'not_started',
            };
            $gradeSlipMeta = $service->gradeSlipStatusWithDescription($user, $termId);
            $gradeSlip = [
                'status' => $gradeSlipMeta['status'] ?? 'not_started',
                'gwa' => GradeSlipSubmission::query()
                    ->forCurrentUser()
                    ->forTerm($termId)
                    ->latest('submission_date')
                    ->value('gwa'),
            ];
        } else {
            $gratis = ['status' => 'not_started', 'totalHours' => 0.0, 'verifiedHours' => 0.0];
            $fellowship = ['status' => 'not_started', 'attended' => 0, 'total' => 0];
            $caregroup = ['status' => 'not_started', 'attended' => 0, 'totalMeetings' => 0];
            $devotionApproved = 0;
            $devotionStatus = 'not_started';
            $gradeSlip = ['status' => 'not_started', 'gwa' => null];
        }

        return view('livewire.student-compliance-hub', [
            'currentTermLabel' => $term?->label ?? 'No Active Term',
            'summary' => [
                'gratis' => [
                    'status' => $gratis['status'],
                    'current' => (int) round((float) ($gratis['totalHours'] ?? 0)),
                    'verified' => (int) round((float) ($gratis['verifiedHours'] ?? 0)),
                    'required' => $requiredGratis,
                ],
                'fellowship' => [
                    'status' => $fellowship['status'],
                    'current' => (int) ($fellowship['attended'] ?? 0),
                    'required' => $requiredFellowships,
                ],
                'caregroup' => [
                    'status' => $caregroup['status'],
                    'current' => (int) ($caregroup['attended'] ?? 0),
                    'required' => $requiredCaregroup,
                ],
                'devotion' => [
                    'status' => $devotionStatus,
                    'current' => $devotionApproved,
                    'required' => $requiredDevotion,
                ],
                'gradeSlip' => [
                    'status' => $gradeSlip['status'],
                    'gwa' => $gradeSlip['gwa'] ?? null,
                    'maximumGwa' => $maximumGwa,
                ],
            ],
        ]);
    }
}
