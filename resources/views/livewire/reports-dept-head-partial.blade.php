@php
    $mDeptName = auth()->user()?->department?->name ?? 'Unassigned';
        $mScholarCount = (int) ($stats[0]['value'] ?? 0);
        $mCompletedCount = (int) ($stats[1]['value'] ?? 0);
        $mIncompleteCount = (int) ($stats[2]['value'] ?? 0);
        $mCompletionRate = $dutyCompletionRate ?? '0%';
        $deptTabs = [
            'duty_hours' => 'Duty Hours Summary',
            'duty_incomplete' => 'Behind / Incomplete',
            'attendance' => 'Duty Attendance Logs',
        ];
    @endphp
    <div class="admin-page min-w-0" wire:poll.30s>
        <style>
            @media print {
                [data-print-hide="true"] { display: none !important; }
                [data-print-only="true"] { display: block !important; }
                [data-print-card="true"] { break-inside: avoid; }
            }
            [data-print-only="true"] { display: none; }
        </style>

        <div data-print-only="true" class="mb-4 space-y-1 border-b border-zinc-300 pb-3">
            <h1 class="text-xl font-semibold text-zinc-900">GRC Gratis Duty Report — {{ $mDeptName }}</h1>
            <p class="text-xs text-zinc-600">
                Section: {{ $deptTabs[$tab] ?? 'Duty Hours Summary' }} | Generated: {{ now()->format('M d, Y h:i A') }}
            </p>
        </div>

        {{-- Mobile Gratis-only reports --}}
        <div class="space-y-3 lg:hidden" data-print-hide="true" data-mobile-dept-reports>
            <div class="flex items-center justify-between gap-3 rounded-2xl bg-zinc-100 px-3.5 py-3 dark:bg-zinc-800/70">
                <div class="min-w-0">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Scoped department</div>
                    <div class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $mDeptName }}</div>
                </div>
                <span class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $mScholarCount }} {{ $mScholarCount === 1 ? 'scholar' : 'scholars' }}</span>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Hours completed</div>
                    <div class="mt-0.5 text-xl font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $mCompletionRate }}</div>
                </div>
                <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Behind / incomplete</div>
                    <div class="mt-0.5 text-xl font-semibold tabular-nums text-amber-600 dark:text-amber-400">{{ $mIncompleteCount }}</div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <button type="button" x-on:click="window.print()" class="inline-flex min-h-9 items-center justify-center rounded-xl border border-zinc-300 bg-white px-2 text-xs font-medium text-zinc-900 transition active:scale-[0.98] dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    Print
                </button>
                <button type="button" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv" class="inline-flex min-h-9 items-center justify-center rounded-xl border border-zinc-300 bg-white px-2 text-xs font-medium text-zinc-900 transition active:scale-[0.98] dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    CSV
                </button>
                <button type="button" wire:click="exportXlsx" wire:loading.attr="disabled" wire:target="exportXlsx" class="inline-flex min-h-9 items-center justify-center rounded-xl bg-[#AB0A0A] px-2 text-xs font-semibold text-white transition active:scale-[0.98]">
                    XLSX
                </button>
            </div>

            <section class="admin-card overflow-hidden">
                <div class="border-b border-zinc-200 px-3.5 py-2.5 text-xs font-semibold text-zinc-900 dark:border-zinc-800 dark:text-zinc-100">
                    Report sections
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($deptTabs as $tabKey => $tabLabel)
                        <button type="button" wire:click="selectTab('{{ $tabKey }}')" class="mobile-list-row flex w-full items-center justify-between px-3.5 py-3 text-left text-sm {{ $tab === $tabKey ? 'font-semibold text-[#AB0A0A] dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100' }}">
                            <span>{{ $tabLabel }}</span>
                            <flux:icon name="chevron-right" class="size-4 text-zinc-400" />
                        </button>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Desktop header --}}
        <div class="hidden lg:block" data-print-hide="true">
            <x-admin-module-header
                section="Department Operations"
                title="Gratis Duty Reports"
                icon="chart-bar"
                :description="'Gratis duty hours and attendance logs for scholars assigned to '.$mDeptName.'.'"
            >
                <x-slot:actions>
                    <flux:button type="button" size="sm" variant="filled" icon="arrow-path" wire:click="$refresh" wire:loading.attr="disabled" wire:target="$refresh">
                        Refresh
                    </flux:button>
                    <flux:button type="button" size="sm" variant="filled" icon="printer" x-on:click="window.print()">
                        Print Report
                    </flux:button>
                    <flux:button type="button" size="sm" variant="filled" icon="document-text" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv">
                        Export CSV
                    </flux:button>
                    <flux:button type="button" size="sm" variant="primary" icon="arrow-down-tray" wire:click="exportXlsx" wire:loading.attr="disabled" wire:target="exportXlsx">
                        Export XLSX
                    </flux:button>
                </x-slot:actions>
            </x-admin-module-header>

            <x-admin-stat-strip
                label="Department duty report summary"
                key-prefix="dept-report-stat"
                :stats="$stats"
            />
        </div>

        {{-- Filters & Tabs --}}
        <section class="admin-card admin-card-pad mt-3 min-w-0 lg:mt-4" data-print-hide="true" aria-label="Duty report filters">
            <div class="hidden flex-wrap gap-2 pb-3 lg:flex">
                @foreach ($deptTabs as $tabKey => $tabLabel)
                    <flux:button
                        type="button"
                        size="sm"
                        :variant="$tab === $tabKey ? 'primary' : 'filled'"
                        wire:click="selectTab('{{ $tabKey }}')"
                    >
                        {{ $tabLabel }}
                    </flux:button>
                @endforeach
            </div>
            <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search scholar name or ID"
                    aria-label="Search scholar name or ID"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <select wire:model.live="termFilter" aria-label="Academic term" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="active">Active Academic Term</option>
                    <option value="all">All Terms</option>
                    @foreach ($termOptions as $termOption)
                        <option value="{{ $termOption->id }}">AY {{ $termOption->academic_year_start }}-{{ $termOption->academic_year_end }} · {{ $termOption->semester }}</option>
                    @endforeach
                </select>
                @if ($tab === 'attendance')
                    <input type="date" wire:model.live="fromDate" aria-label="Start date" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <input type="date" wire:model.live="toDate" aria-label="End date" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @endif
            </div>
        </section>

        {{-- Records --}}
        <section class="admin-card mt-3 min-w-0 overflow-hidden lg:mt-4" data-print-card="true">
            @if ($tab === 'attendance')
                {{-- Mobile list --}}
                <div class="divide-y divide-zinc-200 lg:hidden dark:divide-zinc-800">
                    @forelse ($records as $log)
                        <div class="px-3.5 py-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $log->user?->name ?? '—' }}</span>
                                <span class="shrink-0 text-zinc-500 dark:text-zinc-400">{{ $log->status ?? '—' }}</span>
                            </div>
                            <div class="mt-1 text-zinc-500 dark:text-zinc-400 tabular-nums">
                                {{ $log->log_date?->format('M d, Y') ?? '—' }} · In {{ $log->time_in?->format('g:i A') ?? '—' }} · Out {{ $log->time_out?->format('g:i A') ?? '—' }}
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">No duty attendance logs found.</div>
                    @endforelse
                </div>

                {{-- Desktop table --}}
                <div class="hidden overflow-x-auto lg:block">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                        <thead class="bg-zinc-50 text-left text-xs font-medium uppercase tracking-wide text-zinc-500 dark:bg-zinc-900/60 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-4 py-3">Student ID</th>
                                <th class="px-4 py-3">Scholar Name</th>
                                <th class="px-4 py-3">Time In</th>
                                <th class="px-4 py-3">Time Out</th>
                                <th class="px-5 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @forelse ($records as $log)
                                <tr>
                                    <td class="px-5 py-3 whitespace-nowrap tabular-nums">{{ $log->log_date?->format('M d, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $log->user?->user_code ?? '—' }}</td>
                                    <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $log->user?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $log->time_in?->format('g:i A') ?? '—' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $log->time_out?->format('g:i A') ?? '—' }}</td>
                                    <td class="px-5 py-3 text-right">{{ $log->status ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No duty attendance logs found for this scope.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                {{-- Mobile list --}}
                <div class="divide-y divide-zinc-200 lg:hidden dark:divide-zinc-800">
                    @forelse ($records as $row)
                        <div class="px-3.5 py-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $row['student_name'] }}</span>
                                <span class="shrink-0 text-xs font-medium {{ $row['is_complete'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $row['status_label'] }}</span>
                            </div>
                            <div class="mt-1 flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                                <span>{{ $row['student_code'] }}</span>
                                <span class="tabular-nums">{{ $row['rendered'] }} / {{ $row['required'] }} hrs ({{ $row['percent'] }}%)</span>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">No scholars assigned to {{ $mDeptName }} for this term.</div>
                    @endforelse
                </div>

                {{-- Desktop table --}}
                <div class="hidden overflow-x-auto lg:block">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                        <thead class="bg-zinc-50 text-left text-xs font-medium uppercase tracking-wide text-zinc-500 dark:bg-zinc-900/60 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3">Student ID</th>
                                <th class="px-4 py-3">Scholar Name</th>
                                <th class="px-4 py-3 text-right">Required</th>
                                <th class="px-4 py-3 text-right">Rendered</th>
                                <th class="px-4 py-3 text-right">Remaining</th>
                                <th class="px-4 py-3 text-right">Progress</th>
                                <th class="px-5 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @forelse ($records as $row)
                                <tr>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ $row['student_code'] }}</td>
                                    <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $row['student_name'] }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $row['required'] }} hrs</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $row['rendered'] }} hrs</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $row['remaining'] }} hrs</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $row['percent'] }}%</td>
                                    <td class="px-5 py-3 text-right">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $row['is_complete'] ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : ($row['percent'] >= 50 ? 'bg-sky-500/15 text-sky-700 dark:text-sky-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300') }}">
                                            {{ $row['status_label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-5 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No scholars have duty schedules assigned to {{ $mDeptName }} for this term.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($records->hasPages())
                <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800" data-print-hide="true">
                    {{ $records->links() }}
                </div>
            @endif
        </section>
    </div>
