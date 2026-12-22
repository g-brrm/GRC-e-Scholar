<?php

namespace App\Livewire;

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\AcademicTerm;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Services\ScholarshipApplicationService;
use App\Services\SecurityAuditService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Scholarship Periods')]
class ScholarshipPeriods extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    public bool $showCycleModal = false;

    public bool $showRuleModal = false;

    public string $cycleAcademicTermId = '';

    public string $cyclePurpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;

    public string $cycleOpensAt = '';

    public string $cycleClosesAt = '';

    public bool $cycleIsActive = true;

    public bool $cycleAutoApproveUpdating = true;

    public bool $cycleAutoApproveRenewal = false;

    public string $ruleAcademicTermId = '';

    public string $rulePurpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;

    public int $gratisRequiredHours = 60;

    public int $fellowshipRequiredCount = 4;

    public int $caregroupRequiredCount = 8;

    public int $devotionRequiredMonths = 4;

    public float $maximumGwa = 2.50;

    public string $approvalPolicyReference = '';

    public bool $embedded = false;

    public bool $showDeleteCycleModal = false;

    public ?int $pendingDeleteCycleId = null;

    public function toggleCycleStatus(int $cycleId): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');
        $cycle = ScholarshipCycle::query()->findOrFail($cycleId);
        $cycle->update(['is_active' => ! (bool) $cycle->is_active]);

        app(SecurityAuditService::class)->record(
            'scholarship',
            $cycle->is_active ? 'scholarship_cycle_activated' : 'scholarship_cycle_deactivated',
            auth()->user(),
            $cycle,
            ['purpose' => $cycle->purpose, 'academic_term_id' => $cycle->academic_term_id],
        );

        $this->dispatch('toast', message: $cycle->is_active ? 'Application period activated.' : 'Application period deactivated.', type: 'success');
    }

    public function toggleCycleAutoApproval(int $cycleId): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');
        $cycle = DB::transaction(function () use ($cycleId): array {
            $cycle = ScholarshipCycle::query()->whereKey($cycleId)->lockForUpdate()->firstOrFail();

            if ($cycle->isRenewal()) {
                return [null, false, 'Renewal'];
            }

            if ($cycle->isUpdating()) {
                $cycle->forceFill(['auto_approve_updating' => ! $cycle->auto_approve_updating])->save();
                $enabled = $cycle->auto_approve_updating;
                $label = 'Updating';
            } else {
                abort(404);
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $enabled
                    ? 'scholarship_cycle_auto_approval_enabled'
                    : 'scholarship_cycle_auto_approval_disabled',
                auth()->user(),
                $cycle,
                ['purpose' => $cycle->purpose, 'academic_term_id' => $cycle->academic_term_id],
            );

            return [$cycle, $enabled, $label];
        });

        [$updatedCycle, $enabled, $label] = $cycle;

        if ($updatedCycle === null) {
            $this->dispatch(
                'toast',
                message: 'Renewal cycles require manual approval because voucher issuance is gated on human review.',
                type: 'warning',
            );

            return;
        }

        $this->dispatch(
            'toast',
            message: $enabled
                ? "Automatic {$label} approval enabled for this cycle."
                : "Automatic {$label} approval disabled for this cycle.",
            type: 'success',
        );
    }

    public function confirmDeleteCycle(int $cycleId): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');
        $this->pendingDeleteCycleId = $cycleId;
        $this->showDeleteCycleModal = true;
    }

    public function cancelDeleteCycle(): void
    {
        $this->showDeleteCycleModal = false;
        $this->pendingDeleteCycleId = null;
    }

    public function proceedDeleteCycle(): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');
        if ($this->pendingDeleteCycleId !== null) {
            $cycle = ScholarshipCycle::query()->findOrFail($this->pendingDeleteCycleId);
            app(SecurityAuditService::class)->record(
                'scholarship',
                'scholarship_cycle_deleted',
                auth()->user(),
                $cycle,
                ['purpose' => $cycle->purpose, 'academic_term_id' => $cycle->academic_term_id],
            );
            $cycle->delete();
            $this->dispatch('toast', message: 'Application period deleted.', type: 'success');
        }

        $this->cancelDeleteCycle();
        $this->resetPage('cyclesPage');
    }

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->ensurePermissionAccess('renewal.window.manage');
        $this->resetCycleForm();
        $this->resetRuleForm();
    }

    public function render(): View
    {
        return view('livewire.scholarship-periods', [
            'academicTerms' => AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByDesc('id')
                ->get(),
            'cycles' => ScholarshipCycle::query()
                ->with('academicTerm')
                ->orderByDesc('opens_at')
                ->paginate(12, pageName: 'cyclesPage'),
            'rules' => ScholarshipRuleSet::query()
                ->whereNotNull('academic_term_id')
                ->with('academicTerm')
                ->orderByDesc('published_at')
                ->limit(30)
                ->get(),
            'purposeOptions' => $this->purposeOptions(),
        ]);
    }

    public function openCycleModal(): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');
        $this->resetCycleForm();
        $this->showOnlyModal('showCycleModal');
    }

    public function closeCycleModal(): void
    {
        $this->showCycleModal = false;
        $this->resetValidation();
        $this->resetCycleForm();
    }

    public function openRuleModal(): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');
        $this->resetRuleForm();
        $this->showOnlyModal('showRuleModal');
    }

    public function closeRuleModal(): void
    {
        $this->showRuleModal = false;
        $this->resetValidation();
        $this->resetRuleForm();
    }

    public function saveRule(): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');

        $validated = $this->validate([
            'ruleAcademicTermId' => ['required', Rule::exists('academic_terms', 'id')],
            'rulePurpose' => ['required', Rule::in(array_keys($this->purposeOptions()))],
            'gratisRequiredHours' => ['required', 'integer', 'min:0', 'max:1000'],
            'fellowshipRequiredCount' => ['required', 'integer', 'min:0', 'max:100'],
            'caregroupRequiredCount' => ['required', 'integer', 'min:0', 'max:100'],
            'devotionRequiredMonths' => ['required', 'integer', 'min:0', 'max:24'],
            'maximumGwa' => ['required', 'numeric', 'between:1,5'],
            'approvalPolicyReference' => ['nullable', 'string', 'max:255'],
        ]);

        $ruleSet = ScholarshipRuleSet::createPublished(
            (int) $validated['ruleAcademicTermId'],
            (string) $validated['rulePurpose'],
            [
                'gratis_required_hours' => (int) $validated['gratisRequiredHours'],
                'fellowship_required_count' => (int) $validated['fellowshipRequiredCount'],
                'caregroup_required_count' => (int) $validated['caregroupRequiredCount'],
                'devotion_required_months' => (int) $validated['devotionRequiredMonths'],
                'maximum_gwa' => (float) $validated['maximumGwa'],
                'configuration' => [
                    'approval_policy' => filled($validated['approvalPolicyReference'])
                        ? trim((string) $validated['approvalPolicyReference'])
                        : null,
                ],
            ],
            auth()->id(),
        );

        app(SecurityAuditService::class)->recordRequired(
            'scholarship',
            'scoped_rule_set_published',
            auth()->user(),
            $ruleSet,
            [
                'academic_term_id' => $ruleSet->academic_term_id,
                'purpose' => $ruleSet->purpose,
                'version' => $ruleSet->version,
            ],
        );

        $this->closeRuleModal();
        $this->dispatch('toast', message: 'Scoped scholarship rules published.', type: 'success');
    }

    public function saveCycle(): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');

        $validated = $this->validate([
            'cycleAcademicTermId' => ['required', Rule::exists('academic_terms', 'id')],
            'cyclePurpose' => ['required', Rule::in(array_keys($this->purposeOptions()))],
            'cycleOpensAt' => ['required', 'date'],
            'cycleClosesAt' => ['required', 'date', 'after:cycleOpensAt'],
            'cycleIsActive' => ['boolean'],
            'cycleAutoApproveUpdating' => ['boolean'],
            'cycleAutoApproveRenewal' => ['boolean'],
        ]);

        $termId = (int) $validated['cycleAcademicTermId'];
        $purpose = (string) $validated['cyclePurpose'];

        if (ScholarshipRuleSet::forTermAndPurpose($termId, $purpose) === null) {
            $this->addError('cycleAcademicTermId', 'Publish scoped rules for this term and purpose before opening the period.');

            return;
        }

        try {
            $opensAt = CarbonImmutable::parse((string) $validated['cycleOpensAt'], 'Asia/Manila');
            $closesAt = CarbonImmutable::parse((string) $validated['cycleClosesAt'], 'Asia/Manila');
        } catch (\Throwable) {
            $this->addError('cycleClosesAt', 'Enter valid opening and closing dates.');

            return;
        }

        if (! $this->isValidUpdatingWindow($purpose, $opensAt, $closesAt)) {
            $this->addError('cycleClosesAt', 'Updating periods must cover exactly seven calendar dates in Asia/Manila.');

            return;
        }

        DB::transaction(function () use ($termId, $purpose, $opensAt, $closesAt, $validated): void {
            $cycle = app(ScholarshipApplicationService::class)->createCycle([
                'academic_term_id' => $termId,
                'purpose' => $purpose,
                'opens_at' => $opensAt,
                'closes_at' => $closesAt,
                'is_active' => (bool) $validated['cycleIsActive'],
                'auto_approve_updating' => (bool) $validated['cycleAutoApproveUpdating'],
                'auto_approve_renewal' => false,
            ], auth()->user());

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scholarship_cycle_created',
                auth()->user(),
                $cycle,
                [
                    'academic_term_id' => $cycle->academic_term_id,
                    'purpose' => $cycle->purpose,
                    'opens_at' => $cycle->opens_at?->toIso8601String(),
                    'closes_at' => $cycle->closes_at?->toIso8601String(),
                    'auto_approve_updating' => $cycle->auto_approve_updating,
                    'auto_approve_renewal' => $cycle->auto_approve_renewal,
                ],
            );
        });

        $this->closeCycleModal();
        $this->resetPage('cyclesPage');
        $this->dispatch('toast', message: 'Scholarship application period created.', type: 'success');
    }

    /**
     * @return array<string, string>
     */
    private function purposeOptions(): array
    {
        return [
            ScholarshipApplicationPurpose::UpdatingMidterm->value => 'Updating · Midterm',
            ScholarshipApplicationPurpose::UpdatingFinals->value => 'Updating · Finals',
            ScholarshipApplicationPurpose::Renewal->value => 'Renewal · Enrollment-linked',
        ];
    }

    private function isValidUpdatingWindow(string $purpose, CarbonImmutable $opensAt, CarbonImmutable $closesAt): bool
    {
        return ! str_starts_with($purpose, 'updating_')
            || $closesAt->toDateString() === $opensAt->addDays(6)->toDateString();
    }

    private function resetCycleForm(): void
    {
        $this->cycleAcademicTermId = (string) (AcademicTerm::activeId() ?? '');
        $this->cyclePurpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
        $this->cycleOpensAt = '';
        $this->cycleClosesAt = '';
        $this->cycleIsActive = true;
        $this->cycleAutoApproveUpdating = true;
        $this->cycleAutoApproveRenewal = false;
    }

    private function resetRuleForm(): void
    {
        $this->ruleAcademicTermId = (string) (AcademicTerm::activeId() ?? '');
        $this->rulePurpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
        $this->gratisRequiredHours = 60;
        $this->fellowshipRequiredCount = 4;
        $this->caregroupRequiredCount = 8;
        $this->devotionRequiredMonths = 4;
        $this->maximumGwa = 2.50;
        $this->approvalPolicyReference = '';
    }
}
