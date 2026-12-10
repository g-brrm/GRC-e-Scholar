@php
    $displayTimezone = \App\Support\SystemSettings::string('app.display_timezone', 'Asia/Manila');
@endphp

<div class="admin-page min-w-0" wire:poll.visible.{{ $tablePollingIntervalSeconds }}s="$refresh">
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Scholarship Operations</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Attendance Logs</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="clipboard-document-list" class="size-5" />
            </div>
            <flux:heading size="xl">Attendance Logs</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Track time in, time out, status, and recorder details across attendance logs.</flux:text>
    </div>

    <div class="admin-header">
        <div>
            <flux:heading>Attendance Log Records</flux:heading>
            <flux:subheading>Filter by term, status, department, or date range and export CSV or PDF reports.</flux:subheading>
        </div>
        <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-full sm:flex-wrap sm:items-center sm:justify-end min-[1700px]:w-auto">
            @if ($selectedLogIds !== [])
                <flux:button
                    type="button"
                    size="sm"
                    variant="primary"
                    icon="arrow-down-tray"
                    wire:click="exportSelectedCsv"
                    wire:loading.attr="disabled"
                    wire:target="exportSelectedCsv"
                >
                    Export Selected CSV ({{ count($selectedLogIds) }})
                </flux:button>
                <flux:button
                    :href="$selectedPrintExportUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    size="sm"
                    variant="outline"
                    icon="printer"
                >
                    Print Selected / PDF
                </flux:button>
            @endif
            <flux:button
                type="button"
                size="sm"
                variant="primary"
                icon="arrow-down-tray"
                wire:click="exportCsv"
                wire:loading.attr="disabled"
                wire:target="exportCsv"
            >
                Export CSV
            </flux:button>
            <flux:button
                :href="$printExportUrl"
                target="_blank"
                rel="noopener noreferrer"
                size="sm"
                variant="outline"
                icon="printer"
            >
                Print / PDF
            </flux:button>
        </div>
    </div>

    <flux:separator class="mb-6" />

    <section class="grid gap-4 md:grid-cols-2 lg:grid-cols-3" aria-label="Attendance logs summary">
        @foreach ([
            ['label' => 'Total logs', 'value' => $logStats['total'], 'icon' => 'clipboard-document-list', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Completed', 'value' => $logStats['completed'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Open (No time out)', 'value' => $logStats['open'], 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ] as $stat)
            <section class="admin-stat" wire:key="log-stat-{{ $loop->index }}">
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ number_format($stat['value']) }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </section>
        @endforeach
    </section>

    @if ($notice)
        @php
            $noticeClasses = $noticeType === 'success'
                ? 'border-emerald-300/60 bg-emerald-500/10 text-emerald-700 dark:border-emerald-500/40 dark:text-emerald-300'
                : 'border-sky-300/60 bg-sky-500/10 text-sky-700 dark:border-sky-500/40 dark:text-sky-300';
        @endphp
        <div class="flex items-center justify-between gap-3 rounded-xl border px-4 py-2 text-sm font-medium {{ $noticeClasses }}">
            <span>{{ $notice }}</span>
            <flux:button type="button" size="xs" variant="ghost" wire:click="dismissNotice">Dismiss</flux:button>
        </div>
    @endif

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Attendance log filters">
        <div class="admin-filters-label">Filters</div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <label class="sr-only" for="logs-search">Search attendance logs by name, ID, or email</label>
            <input
                id="logs-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name, code, or email"
                aria-label="Search attendance logs by name, ID, or email"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
            @if ($canViewAcademicTermFilter)
                <x-filter-dropdown model="termScope" :value="$termScope" :options="$termOptions" />
            @endif
            <x-filter-dropdown model="statusFilter" :value="$statusFilter" :options="$statusOptions" label="Filter attendance logs by status" />
            <x-filter-dropdown model="departmentFilter" :value="$departmentFilter" :options="collect(['all' => 'All Departments'])->merge($departmentOptions)->all()" label="Filter attendance logs by department" />
            <x-filter-dropdown model="typeFilter" :value="$typeFilter" :options="$typeOptions" />
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <flux:button type="button" size="xs" variant="outline" wire:click="setDateRange('today')">Today</flux:button>
                <flux:button type="button" size="xs" variant="outline" wire:click="setDateRange('7days')">7 Days</flux:button>
                <flux:button type="button" size="xs" variant="outline" wire:click="setDateRange('30days')">30 Days</flux:button>
                <input type="date" wire:model.live="fromDate" aria-label="Start date" class="h-8 rounded-lg border border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <input type="date" wire:model.live="toDate" aria-label="End date" class="h-8 rounded-lg border border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
            </div>
            <flux:button type="button" size="xs" variant="outline" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4" data-responsive-table="scroll">
        <span class="sr-only">Attendance Log Entries</span>
        <div class="w-full overflow-x-auto scrollbar-hide">
            <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column class="w-10">
                        <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                    </flux:table.column>
                    <flux:table.column>Student ID</flux:table.column>
                    <flux:table.column>Type</flux:table.column>
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Time In / Out</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Recorded</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($logs as $log)
                        @php
                            $status = $log->status ?? 'No Status';
                            $normalizedStatus = strtolower($status);
                            $isNegative = str_contains($normalizedStatus, 'late')
                                || str_contains($normalizedStatus, 'undertime')
                                || str_contains($normalizedStatus, 'invalid')
                                || str_contains($normalizedStatus, 'absent');
                            $isPositive = str_contains($normalizedStatus, 'on_time')
                                || str_contains($normalizedStatus, 'on-time')
                                || str_contains($normalizedStatus, 'complete')
                                || str_contains($normalizedStatus, 'present');
                            $statusColor = $isNegative ? 'rose' : ($isPositive ? 'emerald' : 'zinc');
                        @endphp
                        <flux:table.row wire:key="attendance-log-row-{{ $log->id }}">
                            <flux:table.cell>
                                <input type="checkbox" value="{{ $log->id }}" wire:model.live="selectedLogIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $log->user?->name ?? '-' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $log->user?->user_code ?? '-' }}</div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $log->scannerType() }}</flux:table.cell>
                            <flux:table.cell>
                                <div>{{ $log->user?->department?->name ?? '-' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $log->academicTerm?->label ?? '-' }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap tabular-nums">{{ $log->log_date?->format('M d, Y') ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap tabular-nums">
                                <div>In: {{ $log->time_in?->setTimezone($displayTimezone)->format('h:i A') ?? '—' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">Out: {{ $log->time_out?->setTimezone($displayTimezone)->format('h:i A') ?? '—' }}</div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="$statusColor">{{ $status }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div>{{ \Illuminate\Support\Str::of((string) $log->method)->replace(['_', '-'], ' ')->headline() }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $log->recorder?->name ?? '-' }}</div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-0">
                                <x-attendance-empty-state icon="clipboard-document-list" title="No attendance logs found for the selected filters." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination
            :paginator="$logs"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>
</div>

