<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Support\SystemSettings as SystemSettingsStore;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('System Settings')]
class SystemSettings extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;

    public string $displayTimezone = 'Asia/Manila';

    public int $tablePollingIntervalSeconds = 10;

    public int $departmentTerminalDelegateLimit = 2;

    public ?string $notice = null;

    public string $noticeType = 'success';

    public function mount(): void
    {
        $this->ensurePermissionAccess('system_settings.manage');
        $this->loadSettings();
    }

    public function save(): void
    {
        $this->ensurePermissionAccess('system_settings.manage');

        $validated = $this->validate([
            'displayTimezone' => ['required', 'string', 'timezone'],
            'tablePollingIntervalSeconds' => ['required', 'integer', 'min:5', 'max:300'],
            'departmentTerminalDelegateLimit' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $updatedBy = auth()->id();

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

        $this->noticeType = 'success';
        $this->notice = 'System settings updated successfully.';
    }

    public function resetToDefaults(): void
    {
        $this->ensurePermissionAccess('system_settings.manage');

        $this->displayTimezone = (string) config('app.display_timezone', 'Asia/Manila');
        $this->tablePollingIntervalSeconds = max((int) config('app.table_polling_interval_seconds', 10), 5);
        $this->departmentTerminalDelegateLimit = max((int) config('app.department_terminal_delegate_limit', 2), 1);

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
            'timezoneOptions' => $this->timezoneOptions(),
        ]);
    }

    private function loadSettings(): void
    {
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
}
