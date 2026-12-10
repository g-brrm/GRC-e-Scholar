<div class="flex w-full flex-1 flex-col gap-4 rounded-xl" data-activity-logs>
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Dashboard</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Activity Logs</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="clipboard-document-list" class="size-5" />
            </div>
            <flux:heading size="xl">Activity Logs</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Read-only history of administrative actions recorded by the system.</flux:text>
    </div>

    <section class="admin-page">
        <div class="admin-header">
            <div>
                <flux:heading>Administrative Activity</flux:heading>
                <flux:subheading>Read-only records, newest first.</flux:subheading>
            </div>
        </div>

        <form wire:submit="applyFilters" class="grid gap-3 rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 sm:grid-cols-2 xl:grid-cols-5">
            <flux:input wire:model="search" size="sm" label="Search" placeholder="Actor, action, or record" />

            <flux:select wire:model="moduleFilter" size="sm" label="Module">
                <option value="">All modules</option>
                @foreach ($modules as $module)
                    <option value="{{ $module }}">{{ \Illuminate\Support\Str::headline(str_replace(['_', '-'], ' ', $module)) }}</option>
                @endforeach
            </flux:select>

            <flux:input wire:model="dateFrom" type="date" size="sm" label="From date" />
            <flux:input wire:model="dateTo" type="date" size="sm" label="To date" />

            <div class="flex items-end gap-2">
                <flux:button type="submit" variant="primary" icon="funnel" class="flex-1">Apply</flux:button>
                <flux:button type="button" variant="outline" wire:click="resetFilters" aria-label="Clear activity filters">Clear</flux:button>
            </div>
        </form>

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
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($logs as $log)
                                <flux:table.row wire:key="activity-log-{{ $log->id }}">
                                    <flux:table.cell class="whitespace-nowrap">{{ $log->created_at?->timezone(config('app.timezone'))->format('M d, Y g:i A') ?? '—' }}</flux:table.cell>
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
    </section>
</div>
