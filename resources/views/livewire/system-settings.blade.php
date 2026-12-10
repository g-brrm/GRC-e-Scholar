<div class="admin-page">
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>System Settings</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Configuration</span>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">System Settings</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Manage global behavior used by attendance and admin modules.</p>
        </div>
        <div class="flex items-center gap-2">
            @if (auth()->user()?->hasRole('superadmin'))
                <flux:button type="button" wire:click="openActivityLogs" size="sm" variant="outline" icon="clipboard-document-list">Activity Logs</flux:button>
            @endif
            <flux:button type="button" size="sm" variant="outline" icon="arrow-path" wire:click="resetToDefaults">Reset Form</flux:button>
            <flux:button type="button" size="sm" variant="primary" icon="check" wire:click="save">Save Changes</flux:button>
        </div>
    </div>

    @if ($notice)
        <div class="flex items-center justify-between gap-3 rounded-xl border px-4 py-2 text-sm
            {{ $noticeType === 'success'
                ? 'border-emerald-400/45 bg-emerald-500/10 text-emerald-200'
                : 'border-rose-400/45 bg-rose-500/10 text-rose-200' }}">
            <span>{{ $notice }}</span>
            <flux:button type="button" size="xs" variant="ghost" wire:click="dismissNotice">Dismiss</flux:button>
        </div>
    @endif

    <section class="admin-card">
        <header class="admin-card-head">
            <h2 class="admin-card-title">Application & Interface Configuration</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Manage the application label, attendance display timezone, and interface behavior.</p>
        </header>

        <div class="grid gap-4 px-5 py-4 md:grid-cols-3">
            <div>
                <label for="applicationName" class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Application Name</label>
                <input
                    id="applicationName"
                    type="text"
                    required
                    maxlength="120"
                    wire:model="applicationName"
                    class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                @error('applicationName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="displayTimezone" class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Display Timezone</label>
                <x-filter-dropdown
                    model="displayTimezone"
                    :value="$displayTimezone"
                    containerClass="mt-1"
                    :options="$timezoneOptions"
                />
                @error('displayTimezone') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Table Polling Interval (seconds)</label>
                <input
                    type="number"
                    required
                    min="5"
                    max="300"
                    wire:model="tablePollingIntervalSeconds"
                    class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                @error('tablePollingIntervalSeconds') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Department Terminal Delegate Limit</label>
                <input
                    type="number"
                    required
                    min="1"
                    max="20"
                    wire:model="departmentTerminalDelegateLimit"
                    class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                @error('departmentTerminalDelegateLimit') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="admin-card">
        <header class="admin-card-head">
            <h2 class="admin-card-title">Attendance Integrations</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Read-only connection status; existing attendance contexts stay separate.</p>
        </header>
        <div class="grid gap-4 px-5 py-4 md:grid-cols-2">
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Existing Gratis QR flow</p>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $gratisQrStatus }}</p>
            </div>
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Google Drive private storage</p>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $googleDriveStatus }}</p>
            </div>
        </div>
    </section>

    <section class="admin-card">
        <header class="admin-card-head flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="admin-card-title">Updating Periods</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Each Updating cycle remains a one-week window of seven calendar dates.</p>
            </div>
            <flux:button type="button" size="sm" variant="outline" :href="route('admin.queues.updating-approvals', ['panel' => 'periods'])" wire:navigate>
                Manage Periods
            </flux:button>
        </header>
        <div class="px-5 py-4 text-sm text-zinc-600 dark:text-zinc-300">
            @if ($updatingPeriodCount === null)
                No current active academic term; period count is unavailable.
            @else
                {{ $updatingPeriodCount }} Updating period{{ $updatingPeriodCount === 1 ? '' : 's' }} recorded for the current active term.
            @endif
        </div>
    </section>

    <section class="admin-card">
        <header class="admin-card-head flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="admin-card-title">Scholarship Requirement Rules</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">New values create a new active rule-set version. Existing renewal requests keep the version used when submitted.</p>
            </div>
            <span class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Version {{ $ruleSetVersion }}</span>
        </header>

        <div class="grid gap-4 px-5 py-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Gratis Hours</label>
                <input type="number" required min="1" max="1000" wire:model="gratisRequiredHours" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @error('gratisRequiredHours') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Fellowship Count</label>
                <input type="number" required min="1" max="100" wire:model="fellowshipRequiredCount" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @error('fellowshipRequiredCount') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Caregroup Count</label>
                <input type="number" required min="1" max="100" wire:model="caregroupRequiredCount" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @error('caregroupRequiredCount') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Devotion Months</label>
                <input type="number" required min="1" max="24" wire:model="devotionRequiredMonths" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @error('devotionRequiredMonths') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Maximum GWA</label>
                <input type="number" required min="1" max="5" step="0.01" wire:model="maximumGwa" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @error('maximumGwa') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>
    <flux:modal :closable="false" wire:model.self="showActivityLogsModal" class="w-[95vw] max-w-7xl">
        @if ($showActivityLogsModal)
            <div class="max-h-[82vh] overflow-y-auto">
                <div class="mb-4 flex justify-end">
                    <flux:button type="button" size="sm" variant="ghost" wire:click="closeActivityLogs">Close</flux:button>
                </div>
                <livewire:activity-logs :key="'activity-logs-inline'" />
            </div>
        @endif
    </flux:modal>
</div>

