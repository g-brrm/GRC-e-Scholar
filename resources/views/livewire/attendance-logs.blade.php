@php
    $displayTimezone = \App\Support\SystemSettings::string('app.display_timezone', 'Asia/Manila');
@endphp

<div class="admin-page" wire:poll.visible.{{ $tablePollingIntervalSeconds }}s="$refresh">
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Attendance Logs</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Attendance Logs</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Track time in, time out, status, and recorder details.</p>
        </div>
        <div class="flex items-center gap-2">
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

    <section class="admin-card admin-card-pad mt-4 border-white/10">
        <span class="sr-only">Attendance Log Entries</span>
        <div class="admin-filters-label">Filters</div>
        @if ($notice)
            @php
                $noticeClasses = $noticeType === 'success'
                    ? 'border-emerald-300/60 bg-emerald-500/10 text-emerald-700 dark:border-emerald-500/40 dark:text-emerald-300'
                    : 'border-sky-300/60 bg-sky-500/10 text-sky-700 dark:border-sky-500/40 dark:text-sky-300';
            @endphp
            <div class="mb-4 flex items-center justify-between gap-3 rounded-xl border px-4 py-2 text-sm font-medium {{ $noticeClasses }}">
                <span>{{ $notice }}</span>
                <flux:button type="button" size="xs" variant="ghost" wire:click="dismissNotice">Dismiss</flux:button>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <flux:button type="button" size="xs" variant="outline" wire:click="setDateRange('today')">Today</flux:button>
                <flux:button type="button" size="xs" variant="outline" wire:click="setDateRange('7days')">Last 7 Days</flux:button>
                <flux:button type="button" size="xs" variant="outline" wire:click="setDateRange('30days')">Last 30 Days</flux:button>
            </div>
            <flux:button type="button" size="sm" variant="outline" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
        </div>

        <div class="mt-3 grid gap-3 md:grid-cols-3 lg:grid-cols-4">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name, code, email"
                class="rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
            >
            @if ($canViewAcademicTermFilter)
                <x-filter-dropdown
                    model="termScope"
                    :value="$termScope"
                    :options="$termOptions"
                />
            @endif
            <x-filter-dropdown
                model="statusFilter"
                :value="$statusFilter"
                :options="$statusOptions"
            />
            <x-filter-dropdown
                model="departmentFilter"
                :value="$departmentFilter"
                :options="collect(['all' => 'All Departments'])->merge($departmentOptions)->all()"
            />
            <x-filter-dropdown
                model="roleFilter"
                :value="$roleFilter"
                :options="$roleOptions"
            />
            <input
                type="date"
                wire:model.live="fromDate"
                class="rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
            <input
                type="date"
                wire:model.live="toDate"
                class="rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4" data-responsive-table="scroll">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </flux:table.column>
                        <flux:table.column>Student ID</flux:table.column>
                        <flux:table.column>Name</flux:table.column>
                        <flux:table.column>Role</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Academic Term</flux:table.column>
                        <flux:table.column>Log Date</flux:table.column>
                        <flux:table.column>Time In</flux:table.column>
                        <flux:table.column>Time Out</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Method</flux:table.column>
                        <flux:table.column>Recorded By</flux:table.column>
                        <flux:table.column>Updated</flux:table.column>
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
                            $statusClass = $isNegative
                                ? 'grc-status-inactive'
                                : ($isPositive ? 'grc-status-active' : 'grc-status-neutral');
@endphp
                        <flux:table.row wire:key="attendance-log-row-{{ $log->id }}">
                            <flux:table.cell>
                                <input type="checkbox" value="{{ $log->id }}" wire:model.live="selectedLogIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </flux:table.cell>
                            <flux:table.cell>{{ $log->user?->user_code ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $log->user?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex flex-wrap gap-1">
                                    @forelse (($log->user?->roles ?? collect()) as $role)
                                        <span class="grc-tag grc-role-badge">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">-</span>
                                    @endforelse
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $log->user?->department?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $log->academicTerm?->label ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $log->log_date?->format('Y-m-d') ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $log->time_in?->setTimezone($displayTimezone)->format('h:i:s A') ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $log->time_out?->setTimezone($displayTimezone)->format('h:i:s A') ?? '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag grc-status-badge {{ $statusClass }}">
                                    {{ $status }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>{{ \Illuminate\Support\Str::of((string) $log->method)->replace(['_', '-'], ' ')->headline() }}</flux:table.cell>
                            <flux:table.cell>{{ $log->recorder?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $log->updated_at?->setTimezone($displayTimezone)->format('Y-m-d h:i:s A') ?? '-' }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="13" class="py-0">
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

