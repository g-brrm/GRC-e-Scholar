<div class="admin-page min-w-0" data-activity-logs>
    <x-admin-module-header
        section="System Setup & Audit"
        title="Activity Logs"
        icon="clipboard-document-list"
        description="Read-only history of administrative actions recorded by the system."
        management-title="Administrative Activity"
        management-description="Filter by actor, module, or date range — newest first."
    >
        <x-slot:actions>
            <flux:button type="button" size="sm" variant="filled" icon="arrow-path" wire:click="$refresh" wire:loading.attr="disabled" wire:target="$refresh">
                Refresh
            </flux:button>
            <flux:button type="button" size="sm" variant="filled" icon="arrow-down-tray" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv">
                <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                <span wire:loading wire:target="exportCsv">Exporting…</span>
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Activity log filters">
        <div class="admin-filters-label">Filters</div>
        <form wire:submit="applyFilters" class="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <flux:input wire:model="search" size="sm" placeholder="Actor, action, or record" aria-label="Search activity logs" />

            <flux:select wire:model="moduleFilter" size="sm" aria-label="Filter by module">
                <option value="">All modules</option>
                @foreach ($modules as $module)
                    <option value="{{ $module }}">{{ \Illuminate\Support\Str::headline(str_replace(['_', '-'], ' ', $module)) }}</option>
                @endforeach
            </flux:select>

            <flux:input wire:model="dateFrom" type="date" size="sm" aria-label="From date" />
            <flux:input wire:model="dateTo" type="date" size="sm" aria-label="To date" />

            <div class="flex items-center gap-2">
                <flux:button type="submit" variant="primary" size="sm" icon="funnel" class="flex-1" wire:loading.attr="disabled" wire:target="applyFilters">Apply</flux:button>
                <flux:button type="button" variant="outline" size="sm" wire:click="resetFilters" aria-label="Clear activity filters">Clear</flux:button>
            </div>
        </form>
        @if ($errors->any())
            <p role="alert" class="mt-2 text-xs text-rose-500">{{ $errors->first() }}</p>
        @endif
    </section>

    <div class="admin-card admin-table-panel mt-4">
            @if ($logs->isEmpty())
                <div class="px-4 py-10 text-center">
                    <flux:heading size="lg">No activity found</flux:heading>
                    <flux:text class="mt-2">Adjust the filters or check again after new actions are recorded.</flux:text>
                </div>
            @else
                <div class="overflow-x-auto scrollbar-hide">
                    <flux:table class="min-w-[760px] text-sm">
                        <flux:table.columns>
                            <flux:table.column>Recorded</flux:table.column>
                            <flux:table.column>Responsible User</flux:table.column>
                            <flux:table.column>Module</flux:table.column>
                            <flux:table.column>Action</flux:table.column>
                            <flux:table.column>Affected Record</flux:table.column>
                            <flux:table.column align="end">Details</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($logs as $log)
                                <flux:table.row wire:key="activity-log-{{ $log->id }}">
                                    <flux:table.cell class="whitespace-nowrap tabular-nums">{{ $log->created_at?->timezone($displayTimezone)->format('M d, Y g:i A') ?? '—' }}</flux:table.cell>
                                    <flux:table.cell>{{ $log->user?->name ?? 'System' }}</flux:table.cell>
                                    <flux:table.cell>{{ \Illuminate\Support\Str::headline(str_replace(['_', '-'], ' ', $log->module)) }}</flux:table.cell>
                                    <flux:table.cell>{{ \Illuminate\Support\Str::headline(str_replace(['_', '-'], ' ', $log->action)) }}</flux:table.cell>
                                    <flux:table.cell>
                                        @if ($log->target_type)
                                            {{ class_basename($log->target_type) }}{{ $log->target_id ? ' '.$log->target_id : '' }}
                                        @else
                                            —
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell class="text-right">
                                        <flux:button type="button" size="xs" variant="outline" icon="eye" class="neu-btn-outline" wire:click="inspectLog({{ $log->id }})">
                                            View
                                        </flux:button>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>
            @endif

            @if ($logs->hasPages())
                <div class="border-t border-[var(--admin-border)] p-4">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

    @if ($showInspectModal && $inspectingLog)
        <div
            class="grc-modal-backdrop z-[60]"
            role="dialog"
            aria-modal="true"
            aria-label="Activity log details"
            x-on:keydown.escape.window="$wire.closeInspectModal()"
            x-on:click.self="$wire.closeInspectModal()"
        >
            <div class="grc-modal-shell max-w-lg space-y-4" x-on:click.stop>
                <div class="grc-modal-header">
                    <h3>Activity Log #{{ $inspectingLog['id'] }}</h3>
                </div>
                <dl class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <dt class="text-zinc-500 dark:text-zinc-400">Recorded</dt>
                        <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ $inspectingLog['recorded'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500 dark:text-zinc-400">Actor</dt>
                        <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ $inspectingLog['actor'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500 dark:text-zinc-400">Module / Action</dt>
                        <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ $inspectingLog['module'] }} · {{ $inspectingLog['action'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500 dark:text-zinc-400">IP Address</dt>
                        <dd class="mt-0.5 font-mono text-zinc-900 dark:text-zinc-100">{{ $inspectingLog['ip_address'] }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-zinc-500 dark:text-zinc-400">Target</dt>
                        <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ $inspectingLog['target'] }}</dd>
                    </div>
                </dl>
                <div>
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Context Payload</div>
                        <flux:button
                            type="button"
                            size="xs"
                            variant="ghost"
                            icon="clipboard-document"
                            x-on:click="navigator.clipboard?.writeText({{ Js::from($inspectingLog['context'] === [] ? '{}' : json_encode($inspectingLog['context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) }}); $dispatch('toast', { message: 'Context JSON copied.', type: 'success' })"
                        >
                            Copy JSON
                        </flux:button>
                    </div>
                    <pre class="max-h-60 overflow-auto rounded-lg border border-zinc-200 bg-zinc-50 p-3 font-mono text-[11px] text-zinc-800 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-200">{{ $inspectingLog['context'] === [] ? '{}' : json_encode($inspectingLog['context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
                <div class="grc-modal-footer">
                    <flux:button type="button" variant="filled" wire:click="closeInspectModal">Close</flux:button>
                </div>
            </div>
        </div>
    @endif
</div>
