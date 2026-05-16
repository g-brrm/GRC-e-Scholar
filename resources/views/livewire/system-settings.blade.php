<div class="space-y-6">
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
            <button
                type="button"
                class="rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:bg-zinc-800"
                wire:click="resetToDefaults"
            >
                Reset Form
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400"
                wire:click="save"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7" />
                </svg>
                Save Changes
            </button>
        </div>
    </div>

    @if ($notice)
        <div class="flex items-center justify-between gap-3 rounded-xl border px-4 py-2 text-sm
            {{ $noticeType === 'success'
                ? 'border-emerald-400/45 bg-emerald-500/10 text-emerald-200'
                : 'border-rose-400/45 bg-rose-500/10 text-rose-200' }}">
            <span>{{ $notice }}</span>
            <button type="button" class="font-semibold hover:text-white" wire:click="dismissNotice">Dismiss</button>
        </div>
    @endif

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Attendance & Interface Configuration</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">These values are used by attendance logs, terminal, and auto-refresh behavior.</p>
        </header>

        <div class="grid gap-4 px-5 py-4 md:grid-cols-3">
            <div>
                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Display Timezone</label>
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
                    min="1"
                    max="20"
                    wire:model="departmentTerminalDelegateLimit"
                    class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                @error('departmentTerminalDelegateLimit') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>
</div>

