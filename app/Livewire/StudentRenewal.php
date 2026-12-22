<?php

namespace App\Livewire;

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Services\ScholarshipApplicationService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

#[Title('Renewal')]
class StudentRenewal extends StudentBaseComponent
{
    use WithFileUploads;

    public array $checklist = [];

    public bool $isAllComplete = false;

    public ?string $selectedRenewalDate = null;

    public string $minDate = '';

    public bool $hasActiveRenewalWindow = false;

    public ?RenewalWindow $renewalScheduleWindow = null;

    public mixed $existingRequest = null;

    public mixed $reusedVerifiedGradeSlip = null;

    public mixed $oldCorFile = null;

    public mixed $gradeslipFile = null;

    public function render(): View
    {
        $this->authorizeStudentAccess();

        $service = app(StudentComplianceService::class);
        $user = auth()->user();
        $termId = AcademicTerm::activeId();

        $this->checklist = [];
        $this->existingRequest = null;
        $this->isAllComplete = false;
        $this->minDate = now('Asia/Manila')->format('Y-m-d');
        $this->hasActiveRenewalWindow = false;
        $this->renewalScheduleWindow = null;

        if ($termId !== null) {
            $activeWindow = RenewalWindow::query()
                ->where('academic_term_id', $termId)
                ->active()
                ->orderBy('opens_at')
                ->first();
            $this->hasActiveRenewalWindow = $activeWindow !== null;
            $this->renewalScheduleWindow = $activeWindow
                ?? RenewalWindow::query()
                    ->where('academic_term_id', $termId)
                    ->where('is_active', true)
                    ->where('opens_at', '>', now())
                    ->orderBy('opens_at')
                    ->first()
                ?? RenewalWindow::query()
                    ->where('academic_term_id', $termId)
                    ->latest('opens_at')
                    ->first();

            $this->existingRequest = RenewalRequest::query()
                ->with(['renewalDocuments', 'scholarshipRuleSet', 'scholarshipVoucher', 'renewalWindow', 'overrideDecisions'])
                ->where('user_id', $user->id)
                ->where('academic_term_id', $termId)
                ->latest()
                ->first();

            $this->checklist = $service->renewalChecklist(
                $user,
                $termId,
                $this->existingRequest?->scholarshipRuleSet,
                $this->existingRequest,
            );
            $this->isAllComplete = collect($this->checklist)->every(fn (array $item): bool => $item['isComplete']);

            $maxGwa = $service->maximumGwa($this->existingRequest?->scholarshipRuleSet);
            $this->reusedVerifiedGradeSlip = GradeSlipSubmission::query()
                ->where('user_id', $user->id)
                ->where('academic_term_id', $termId)
                ->where('status', 'verified')
                ->where('gwa', '<=', $maxGwa)
                ->latest('id')
                ->first();
        } else {
            $this->reusedVerifiedGradeSlip = null;
        }

        $renewalProgress = null;
        if ($this->existingRequest instanceof RenewalRequest) {
            $documents = $this->existingRequest->renewalDocuments->keyBy('type');
            $documentsVerified = ($documents->get('old_cor')?->status === 'verified')
                && ($documents->get('gradeslip')?->status === 'verified' || $this->reusedVerifiedGradeSlip !== null);
            $requestSubmitted = $this->existingRequest->submitted_at !== null
                || in_array($this->existingRequest->status, ['submitted', 'pending_review', 'approved', 'rejected'], true);

            $renewalProgress = [
                'submitted' => $requestSubmitted,
                'documents_verified' => $documentsVerified,
                'approved' => $this->existingRequest->status === 'approved',
                'voucher_issued' => $this->existingRequest->scholarshipVoucher !== null,
            ];
        }

        return view('livewire.student-renewal', [
            'renewalScheduleWindow' => $this->renewalScheduleWindow,
            'renewalProgress' => $renewalProgress,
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

        $window = RenewalWindow::query()
            ->where('academic_term_id', $termId)
            ->active()
            ->first();

        if ($window === null) {
            $this->addError('renewalWindow', 'Renewal applications are currently closed.');

            return;
        }

        $draft = RenewalRequest::query()
            ->with(['scholarshipRuleSet', 'renewalDocuments'])
            ->where('user_id', $user->id)
            ->where('academic_term_id', $termId)
            ->where('status', 'draft')
            ->latest('id')
            ->first();

        if ($draft === null) {
            $rules = app(StudentComplianceService::class)->ruleSetFor(
                $termId,
                ScholarshipApplicationPurpose::Renewal->value,
            );

            if (! app(StudentComplianceService::class)->isEligibleForRenewal($user, $termId, $rules)) {
                $this->addError('eligibility', 'Complete all renewal requirements before applying.');

                return;
            }
        }

        $cycle = app(ScholarshipApplicationService::class)->cycleForRenewalWindow($window);
        app(ScholarshipApplicationService::class)->submitRenewal($user, $cycle);

        $this->dispatch('toast', message: 'Renewal application submitted for review.', type: 'success');
    }

    public function startRenewal(): void
    {
        $this->authorizeStudentAccess();

        $termId = AcademicTerm::activeId();
        abort_if($termId === null, 400, 'No active academic term.');
        $user = auth()->user();

        $window = RenewalWindow::query()
            ->where('academic_term_id', $termId)
            ->active()
            ->first();

        if ($window === null) {
            $this->addError('renewalWindow', 'Renewal applications are currently closed.');

            return;
        }

        $cycle = app(ScholarshipApplicationService::class)->cycleForRenewalWindow($window);
        app(ScholarshipApplicationService::class)->startRenewal($user, $cycle);

        $this->dispatch('toast', message: 'Renewal draft started. Review the attached documents and submit when ready.', type: 'success');
    }

    public function uploadDocument(string $type): void
    {
        $this->authorizeStudentAccess();

        if (! $this->existingRequest instanceof RenewalRequest) {
            $this->addError('document', 'Start a Renewal application before uploading documents.');

            return;
        }

        $property = $type === 'old_cor' ? 'oldCorFile' : ($type === 'gradeslip' ? 'gradeslipFile' : null);

        if ($property === null) {
            $this->addError('document', 'Select a valid Renewal document.');

            return;
        }

        $this->validate([
            $property => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:20480',
        ]);

        app(ScholarshipApplicationService::class)->attachRenewalDocument(
            $this->existingRequest,
            $type,
            $this->{$property},
            auth()->user(),
        );

        $this->reset($property);
        $this->dispatch('toast', message: 'Document uploaded and queued for verification.', type: 'success');
    }
}
