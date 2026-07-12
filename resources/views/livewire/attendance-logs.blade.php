@php
    $displayTimezone = \App\Support\SystemSettings::string('app.display_timezone', 'Asia/Manila');
@endphp

<div class="space-y-6" wire:poll.visible.{{ $tablePollingIntervalSeconds }}s="$refresh">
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
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
                    wire:click="exportSelectedCsv"
                    wire:loading.attr="disabled"
                    wire:target="exportSelectedCsv"
                >
                    Export Selected CSV ({{ count($selectedLogIds) }})
                </button>
                <a
                    href="{{ $selectedPrintExportUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                >
                    Print Selected / PDF
                </a>
            @endif
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400"
                wire:click="exportCsv"
                wire:loading.attr="disabled"
                wire:target="exportCsv"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 2v7h7" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 12v6M9 15l3 3 3-3" />
                </svg>
                Export CSV
            </button>
            <a
                href="{{ $printExportUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
            >
                Print / PDF
            </a>
        </div>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Attendance Log Entries</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Filtered view of recorded attendance transactions.</p>
        </header>

        @if ($notice)
            @php
                $noticeClasses = $noticeType === 'success'
                    ? 'border-emerald-300/60 bg-emerald-500/10 text-emerald-700 dark:border-emerald-500/40 dark:text-emerald-300'
                    : 'border-sky-300/60 bg-sky-500/10 text-sky-700 dark:border-sky-500/40 dark:text-sky-300';
            @endphp
            <div class="mx-5 mt-4 flex items-center justify-between gap-3 rounded-xl border px-4 py-2 text-sm font-medium {{ $noticeClasses }}">
                <span>{{ $notice }}</span>
                <button type="button" class="font-semibold hover:text-white" wire:click="dismissNotice">Dismiss</button>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800" wire:click="setDateRange('today')">Today</button>
                <button type="button" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800" wire:click="setDateRange('7days')">Last 7 Days</button>
                <button type="button" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800" wire:click="setDateRange('30days')">Last 30 Days</button>
            </div>
            <button type="button" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800" wire:click="clearFilters">Clear Filters</button>
        </div>

        <div class="grid gap-3 border-b border-zinc-200 px-5 py-3 md:grid-cols-3 lg:grid-cols-4 dark:border-zinc-800">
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

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </th>
                        <th class="px-4 py-3 text-left">User Code</th>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">Role</th>
                        <th class="px-4 py-3 text-left">Department</th>
                        <th class="px-4 py-3 text-left">Academic Term</th>
                        <th class="px-4 py-3 text-left">Log Date</th>
                        <th class="px-4 py-3 text-left">Time In</th>
                        <th class="px-4 py-3 text-left">Time Out</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Method</th>
                        <th class="px-4 py-3 text-left">Recorded By</th>
                        <th class="px-4 py-3 text-left">Updated</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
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
                        <tr wire:key="attendance-log-row-{{ $log->id }}">
                            <td class="px-4 py-3">
                                <input type="checkbox" value="{{ $log->id }}" wire:model.live="selectedLogIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $log->user?->user_code ?? '-' }}</td>
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $log->user?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse (($log->user?->roles ?? collect()) as $role)
                                        <span class="grc-role-badge">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $log->user?->department?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $log->academicTerm?->label ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $log->log_date?->format('Y-m-d') ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $log->time_in?->setTimezone($displayTimezone)->format('h:i:s A') ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $log->time_out?->setTimezone($displayTimezone)->format('h:i:s A') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="grc-status-badge {{ $statusClass }}">
                                    @if ($statusClass === 'grc-status-active')
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                    @elseif ($statusClass === 'grc-status-inactive')
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                    @endif
                                    {{ $status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ \Illuminate\Support\Str::of((string) $log->method)->replace(['_', '-'], ' ')->headline() }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $log->recorder?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $log->updated_at?->setTimezone($displayTimezone)->format('Y-m-d h:i:s A') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No attendance logs found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $logs->links() }}
        </div>
    </section>
</div>

