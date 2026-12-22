<?php

namespace App\Livewire;

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use App\Support\SystemSettings as SystemSettingsStore;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('System Settings')]
class SystemSettings extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;

    public string $applicationName = '';

    public string $displayTimezone = 'Asia/Manila';

    public int $tablePollingIntervalSeconds = 10;

    public int $departmentTerminalDelegateLimit = 2;

    public int $gratisRequiredHours = StudentComplianceService::MIN_GRATIS_HOURS;

    public int $fellowshipRequiredCount = StudentComplianceService::MIN_FELLOWSHIP_COUNT;

    public int $caregroupRequiredCount = StudentComplianceService::MIN_CAREGROUP_COUNT;

    public int $devotionRequiredMonths = StudentComplianceService::MAX_DEVOTION_MONTHS;

    public float $maximumGwa = StudentComplianceService::MIN_GWA;

    public int $ruleSetVersion = 1;

    public ?string $notice = null;

    public bool $showActivityLogsModal = false;

    public string $noticeType = 'success';

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['system_settings.manage', 'scholarship.rules.manage']);
        $this->loadSettings();
    }

    public function openActivityLogs(): void
    {
        $this->ensureSuperAdminAccess();
        $this->showActivityLogsModal = true;
    }

    public function closeActivityLogs(): void
    {
        $this->showActivityLogsModal = false;
    }

    public function save(): void
    {
        $this->ensureAnyPermissionAccess(['system_settings.manage', 'scholarship.rules.manage']);

        $canManageFull = $this->canManageFullSystemSettings();

        $rules = [
            'gratisRequiredHours' => ['required', 'integer', 'min:1', 'max:1000'],
            'fellowshipRequiredCount' => ['required', 'integer', 'min:1', 'max:100'],
            'caregroupRequiredCount' => ['required', 'integer', 'min:1', 'max:100'],
            'devotionRequiredMonths' => ['required', 'integer', 'min:1', 'max:24'],
            'maximumGwa' => ['required', 'numeric', 'between:1,5'],
        ];

        if ($canManageFull) {
            $rules = [
                ...$rules,
                'applicationName' => ['required', 'string', 'max:120'],
                'displayTimezone' => ['required', 'string', 'timezone'],
                'tablePollingIntervalSeconds' => ['required', 'integer', 'min:5', 'max:300'],
                'departmentTerminalDelegateLimit' => ['required', 'integer', 'min:1', 'max:20'],
            ];
        }

        $validated = $this->validate($rules);

        $updatedBy = auth()->id();
        $previousRuleSet = ScholarshipRuleSet::query()
            ->active()
            ->whereNull('academic_term_id')
            ->whereNull('purpose')
            ->orderByDesc('version')
            ->first();

        $ruleSet = ScholarshipRuleSet::createVersion([
            'gratis_required_hours' => (int) $validated['gratisRequiredHours'],
            'fellowship_required_count' => (int) $validated['fellowshipRequiredCount'],
            'caregroup_required_count' => (int) $validated['caregroupRequiredCount'],
            'devotion_required_months' => (int) $validated['devotionRequiredMonths'],
            'maximum_gwa' => (float) $validated['maximumGwa'],
        ], $updatedBy);

        if ($previousRuleSet === null || $ruleSet->version !== $previousRuleSet->version) {
            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'rule_set_published',
                auth()->user(),
                $ruleSet,
                [
                    'version' => $ruleSet->version,
                    'previous_version' => $previousRuleSet?->version,
                ],
            );
        }

        $this->ruleSetVersion = $ruleSet->version;

        if (! $canManageFull) {
            $this->noticeType = 'success';
            $this->notice = 'Scholarship requirement rules updated successfully.';

            return;
        }

        SystemSettingsStore::set(
            'app.name',
            trim((string) $validated['applicationName']),
            type: 'string',
            group: 'system',
            description: 'Application name shown in page titles and authentication layouts',
            updatedBy: $updatedBy,
        );

        SystemSettingsStore::set(
            'app.display_timezone',
            (string) $validated['displayTimezone'],
            type: 'string',
            group: 'system',
            description: 'Display timezone for attendance timestamps',
            updatedBy: $updatedBy,
        );

        SystemSettingsStore::set(
            'app.table_polling_interval_seconds',
            (string) $validated['tablePollingIntervalSeconds'],
            type: 'integer',
            group: 'system',
            description: 'Auto-refresh polling interval (seconds)',
            updatedBy: $updatedBy,
        );

        SystemSettingsStore::set(
            'app.department_terminal_delegate_limit',
            (string) $validated['departmentTerminalDelegateLimit'],
            type: 'integer',
            group: 'system',
            description: 'Maximum delegated terminal users per department',
            updatedBy: $updatedBy,
        );

        app(SecurityAuditService::class)->record(
            'system_settings',
            'system_settings_updated',
            auth()->user(),
            null,
            [
                'app.name' => trim((string) $validated['applicationName']),
                'app.display_timezone' => (string) $validated['displayTimezone'],
                'app.table_polling_interval_seconds' => (int) $validated['tablePollingIntervalSeconds'],
                'app.department_terminal_delegate_limit' => (int) $validated['departmentTerminalDelegateLimit'],
            ],
        );

        $this->noticeType = 'success';
        $this->notice = 'System settings updated successfully.';
    }

    public bool $showResetDefaultsModal = false;

    public function confirmResetToDefaults(): void
    {
        $this->ensureAnyPermissionAccess(['system_settings.manage', 'scholarship.rules.manage']);
        $this->showResetDefaultsModal = true;
    }

    public function cancelResetToDefaults(): void
    {
        $this->showResetDefaultsModal = false;
    }

    public function proceedResetToDefaults(): void
    {
        $this->showResetDefaultsModal = false;
        $this->resetToDefaults();
    }

    public function resetToDefaults(): void
    {
        $this->ensureAnyPermissionAccess(['system_settings.manage', 'scholarship.rules.manage']);

        if ($this->canManageFullSystemSettings()) {
            $this->applicationName = (string) config('app.name', 'Laravel');
            $this->displayTimezone = (string) config('app.display_timezone', 'Asia/Manila');
            $this->tablePollingIntervalSeconds = max((int) config('app.table_polling_interval_seconds', 10), 5);
            $this->departmentTerminalDelegateLimit = max((int) config('app.department_terminal_delegate_limit', 2), 1);
        }
        $this->gratisRequiredHours = StudentComplianceService::MIN_GRATIS_HOURS;
        $this->fellowshipRequiredCount = StudentComplianceService::MIN_FELLOWSHIP_COUNT;
        $this->caregroupRequiredCount = StudentComplianceService::MIN_CAREGROUP_COUNT;
        $this->devotionRequiredMonths = StudentComplianceService::MAX_DEVOTION_MONTHS;
        $this->maximumGwa = StudentComplianceService::MIN_GWA;

        $this->noticeType = 'success';
        $this->notice = 'Form reset to default configuration values.';
    }

    public function dismissNotice(): void
    {
        $this->notice = null;
    }

    protected function filterDropdownProperties(): array
    {
        return ['displayTimezone'];
    }

    public function render(): View
    {
        return view('livewire.system-settings', [
            'canManageFullSystemSettings' => $this->canManageFullSystemSettings(),
            'timezoneOptions' => $this->timezoneOptions(),
            'updatingPeriodCount' => $this->updatingPeriodCount(),
            'gratisQrStatus' => Route::has('attendance-terminal')
                ? 'Existing terminal route available'
                : 'Terminal route unavailable',
            'googleDriveStatus' => $this->googleDriveStatus(),
        ]);
    }

    private function canManageFullSystemSettings(): bool
    {
        return $this->canAccessPermission('system_settings.manage');
    }

    private function loadSettings(): void
    {
        $this->applicationName = SystemSettingsStore::string(
            'app.name',
            (string) config('app.name', 'Laravel')
        );

        $this->displayTimezone = SystemSettingsStore::string(
            'app.display_timezone',
            (string) config('app.display_timezone', 'Asia/Manila')
        );

        $this->tablePollingIntervalSeconds = SystemSettingsStore::integer(
            'app.table_polling_interval_seconds',
            (int) config('app.table_polling_interval_seconds', 10),
            5
        );

        $this->departmentTerminalDelegateLimit = SystemSettingsStore::integer(
            'app.department_terminal_delegate_limit',
            (int) config('app.department_terminal_delegate_limit', 2),
            1
        );

        $rules = ScholarshipRuleSet::query()
            ->active()
            ->whereNull('academic_term_id')
            ->whereNull('purpose')
            ->orderByDesc('version')
            ->first();
        $this->gratisRequiredHours = $rules?->gratis_required_hours ?? StudentComplianceService::MIN_GRATIS_HOURS;
        $this->fellowshipRequiredCount = $rules?->fellowship_required_count ?? StudentComplianceService::MIN_FELLOWSHIP_COUNT;
        $this->caregroupRequiredCount = $rules?->caregroup_required_count ?? StudentComplianceService::MIN_CAREGROUP_COUNT;
        $this->devotionRequiredMonths = $rules?->devotion_required_months ?? StudentComplianceService::MAX_DEVOTION_MONTHS;
        $this->maximumGwa = $rules?->maximum_gwa ?? StudentComplianceService::MIN_GWA;
        $this->ruleSetVersion = $rules?->version ?? 0;
    }

    /**
     * @return array<string, string>
     */
    private function timezoneOptions(): array
    {
        return [
            'Asia/Manila' => 'Asia/Manila (PHT)',
            'Asia/Singapore' => 'Asia/Singapore (SGT)',
            'UTC' => 'UTC',
        ];
    }

    private function updatingPeriodCount(): ?int
    {
        $termId = AcademicTerm::activeId();

        if ($termId === null) {
            return null;
        }

        return ScholarshipCycle::query()
            ->where('academic_term_id', $termId)
            ->whereIn('purpose', [
                ScholarshipApplicationPurpose::UpdatingMidterm->value,
                ScholarshipApplicationPurpose::UpdatingFinals->value,
            ])
            ->count();
    }

    private function googleDriveStatus(): string
    {
        $configured = (bool) config('services.google_drive.enabled')
            && filled(config('services.google_drive.folder_id'))
            && filled(config('services.google_drive.client_id'))
            && filled(config('services.google_drive.client_secret'))
            && filled(config('services.google_drive.refresh_token'));

        return $configured
            ? 'Private Google Drive storage configured'
            : 'Private Google Drive storage not configured';
    }
}
