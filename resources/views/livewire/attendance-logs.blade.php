@php
    $displayTimezone = \App\Support\SystemSettings::string('app.display_timezone', 'Asia/Manila');
@endphp

<div class="admin-page min-w-0" wire:poll.visible.{{ $tablePollingIntervalSeconds }}s="$refresh">
    @if ($isDepartmentScoped)
        <div class="space-y-3 lg:hidden" data-mobile-duty-logs-header>
            <div class="flex gap-2">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search scholar"
                    aria-label="Search scholar duty logs"
                    class="min-h-10 min-w-0 flex-1 rounded-xl border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                <select wire:model.live="datePreset" aria-label="Filter by date range" class="min-h-10 w-28 shrink-0 rounded-xl border border-zinc-300 bg-white px-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <option value="">All dates</option>
                    <option value="today">Today</option>
                    <option value="7days">7 days</option>
                    <option value="30days">30 days</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    wire:click="exportCsv"
                    wire:loading.attr="disabled"
                    wire:target="exportCsv"
                    class="inline-flex min-h-9 items-center justify-center rounded-xl border border-zinc-300 bg-white px-3 text-xs font-medium text-zinc-900 transition active:scale-[0.98] dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                    Export CSV
                </button>
                <a
                    href="{{ $printExportUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-9 items-center justify-center rounded-xl border border-zinc-300 bg-white px-3 text-xs font-medium text-zinc-900 transition active:scale-[0.98] dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                    Print PDF
                </a>
            </div>
        </div>
    @endif

    <div class="{{ $isDepartmentScoped ? 'hidden lg:block' : '' }}">
        <x-admin-module-header
            :title="$isDepartmentScoped ? 'Duty Logs' : 'Attendance Logs'"
            icon="clipboard-document-list"
            :description="$isDepartmentScoped ? 'Read-only gratis duty scan logs for scholars scheduled in your department.' : 'Track time in, time out, status, and recorder details across attendance logs.'"
            :management-title="$isDepartmentScoped ? 'Department Duty Log Records' : 'Attendance Log Records'"
            :management-description="$isDepartmentScoped ? 'Filter by term, status, or date range and export CSV or PDF reports.' : 'Filter by term, status, department, or date range and export CSV or PDF reports.'"
        >
        <x-slot:actions>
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
                variant="filled"
                icon="printer"
            >
                Print / PDF
            </flux:button>
            <x-filter-clear-button variant="filled" wire:click="clearFilters" />
        </x-slot:actions>
    </x-admin-module-header>
    </div>

    <div class="{{ $isDepartmentScoped ? 'hidden lg:block' : '' }}">
    <x-admin-stat-strip
        label="Attendance logs summary"
        key-prefix="log-stat"
        :stats="[
            ['label' => 'Total logs', 'value' => $logStats['total'], 'icon' => 'clipboard-document-list', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Completed', 'value' => $logStats['completed'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Open (No time out)', 'value' => $logStats['open'], 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ]"
    />
    </div>

    @if ($notice)
        @php
            $noticeClasses = $noticeType === 'success'
                ? 'border-emerald-300/60 bg-emerald-500/10 text-emerald-700 dark:border-emerald-500/40 dark:text-emerald-300'
                : 'border-sky-300/60 bg-sky-500/10 text-sky-700 dark:border-sky-500/40 dark:text-sky-300';
        @endphp
        <div class="mt-4 flex items-center justify-between gap-3 rounded-xl border px-4 py-2 text-sm font-medium {{ $noticeClasses }}">
            <span>{{ $notice }}</span>
            <flux:button type="button" size="xs" variant="ghost" wire:click="dismissNotice">Dismiss</flux:button>
        </div>
    @endif

    <section class="{{ $isDepartmentScoped ? 'hidden lg:block ' : '' }}admin-card admin-card-pad mt-4 min-w-0" aria-label="Attendance log filters">
        <div class="admin-filters-label">Filters</div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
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
                <select wire:model.live="termScope" aria-label="Filter by academic term" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @foreach ($termOptions as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            @endif
            <select wire:model.live="statusFilter" aria-label="Filter attendance logs by status" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @foreach ($statusOptions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
            @if (! $isDepartmentScoped)
                <select wire:model.live="departmentFilter" aria-label="Filter attendance logs by department" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="all">All Departments</option>
                    @foreach ($departmentOptions as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
                <select wire:model.live="typeFilter" aria-label="Filter attendance logs by type" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @foreach ($typeOptions as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            @endif
            <select wire:model.live="datePreset" aria-label="Filter by date range preset" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="">All dates</option>
                <option value="today">Today</option>
                <option value="7days">Last 7 Days</option>
                <option value="30days">Last 30 Days</option>
                <option value="custom">Custom range</option>
            </select>
            @if ($datePreset === 'custom' || $fromDate !== '' || $toDate !== '')
                <input type="date" wire:model.live="fromDate" aria-label="Start date" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <input type="date" wire:model.live="toDate" aria-label="End date" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
            @endif
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="{{ $isDepartmentScoped ? 'hidden lg:flex ' : '' }}reference-table-toolbar" data-table-selection-toolbar>
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select attendance logs on this page">
                    Select page
                </label>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedLogIds) }} selected</span>
                @if ($selectedLogIds !== [])
                    <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearSelection">Clear Selection</flux:button>
                @endif
            </div>
            <x-bulk-action-menu
                :selected-count="count($selectedLogIds)"
                selected-label="attendance logs"
                single-selection-message="Select at least one more attendance log to open bulk actions."
            >
                <flux:menu.item as="button" type="button" icon="arrow-down-tray" class="w-full cursor-pointer" wire:click="exportSelectedCsv" wire:loading.attr="disabled" wire:target="exportSelectedCsv">Export selected CSV</flux:menu.item>
                <flux:menu.item :href="$selectedPrintExportUrl" target="_blank" rel="noopener noreferrer" icon="printer">Print selected / PDF</flux:menu.item>
                @can('attendance_logs.manage')
                    <flux:menu.separator />
                    <flux:menu.item as="button" type="button" icon="no-symbol" class="w-full cursor-pointer text-rose-600" wire:click="confirmBulkVoidLogs">Void selected</flux:menu.item>
                @endcan
            </x-bulk-action-menu>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <span class="sr-only">Attendance Log Entries</span>
        @if ($isDepartmentScoped)
            <div class="divide-y divide-zinc-200 lg:hidden dark:divide-zinc-800" data-mobile-duty-logs>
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
                    <div wire:key="mobile-log-row-{{ $log->id }}" class="px-3.5 py-3">
                        <div class="flex items-center justify-between gap-3">
                            <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $log->user?->name ?? '-' }}</span>
                            <span class="shrink-0 text-xs font-medium {{ $isNegative ? 'text-rose-600 dark:text-rose-400' : ($isPositive ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400') }}">{{ \Illuminate\Support\Str::of((string) $status)->replace(['_', '-'], ' ')->ucfirst() }}</span>
                        </div>
                        <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                            {{ $log->log_date?->format('M d') ?? '-' }} · In {{ $log->time_in?->setTimezone($displayTimezone)->format('g:i A') ?? '—' }} · Out {{ $log->time_out?->setTimezone($displayTimezone)->format('g:i A') ?? '—' }}
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">
                        No duty logs found for the selected filters.
                    </div>
                @endforelse
            </div>
        @endif
        <div class="{{ $isDepartmentScoped ? 'hidden lg:block ' : '' }}w-full overflow-x-auto scrollbar-hide" data-responsive-table="scroll" role="region" aria-label="Attendance logs table" tabindex="0">
            <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column class="w-10"></flux:table.column>
                    <flux:table.column>Student ID</flux:table.column>
                    <flux:table.column>Type</flux:table.column>
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Time In / Out</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Recorded</flux:table.column>
                    @can('attendance_logs.manage')
                        <flux:table.column align="end">Actions</flux:table.column>
                    @endcan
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
                            @can('attendance_logs.manage')
                                <flux:table.cell class="text-right">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            <flux:menu.item wire:click="openEditLogModal({{ $log->id }})" icon="pencil-square">Edit / Correct</flux:menu.item>
                                            <flux:menu.item wire:click="confirmVoidLog({{ $log->id }})" icon="trash" variant="danger">Void Log</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            @endcan
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9" class="py-0">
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

    <div x-show="$wire.showEditLogModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Edit attendance log">
        <div class="grc-modal-shell max-w-md" x-on:click.stop>
            <div class="grc-modal-header">
                <h3>Edit / Correct Attendance Log</h3>
            </div>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $editingLogLabel }}</p>
            <form wire:submit="saveLogCorrection" class="mt-4 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <flux:input type="time" wire:model="editTimeIn" label="Time In" />
                    </div>
                    <div>
                        <flux:input type="time" wire:model="editTimeOut" label="Time Out" />
                    </div>
                </div>
                <div>
                    <flux:select wire:model="editStatus" label="Status" required>
                        <option value="on_time">On Time</option>
                        <option value="late">Late</option>
                        <option value="undertime">Undertime</option>
                        <option value="completed">Completed</option>
                        <option value="absent">Absent</option>
                    </flux:select>
                </div>
                <div>
                    <flux:textarea wire:model="editReason" label="Reason for correction" rows="2" placeholder="e.g. Scanner offline during time-out" required />
                </div>
                <div class="grc-modal-footer">
                    <flux:button type="button" variant="filled" wire:click="closeEditLogModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveLogCorrection">Save Correction</flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="$wire.showVoidLogModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Void attendance log">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Void Attendance Log</h3>
            <p class="mt-1.5 text-sm text-zinc-600 dark:text-zinc-300">Permanently remove the log for <strong class="font-semibold">{{ $voidingLogLabel }}</strong>? This action is recorded in Activity Logs.</p>
            <form wire:submit="proceedVoidLog" class="mt-4 space-y-4">
                <div>
                    <flux:textarea wire:model="voidReason" label="Reason for voiding" rows="2" placeholder="e.g. Duplicate scan entry" required />
                </div>
                <div class="grc-modal-footer">
                    <flux:button type="button" variant="filled" wire:click="cancelVoidLog">Cancel</flux:button>
                    <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="proceedVoidLog">Void Log</flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="$wire.showBulkVoidLogsModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Void selected attendance logs">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Void Selected Attendance Logs</h3>
            <p class="mt-1.5 text-sm text-zinc-600 dark:text-zinc-300">Permanently remove <strong class="font-semibold">{{ count($selectedLogIds) }}</strong> selected log(s)? Every voided entry is recorded in Activity Logs.</p>
            <form wire:submit="proceedBulkVoidLogs" class="mt-4 space-y-4">
                <div>
                    <flux:textarea wire:model="bulkVoidReason" label="Reason for voiding" rows="2" placeholder="e.g. Duplicate batch scan from terminal" required />
                </div>
                <div class="grc-modal-footer">
                    <flux:button type="button" variant="filled" wire:click="cancelBulkVoidLogs">Cancel</flux:button>
                    <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="proceedBulkVoidLogs">Void Selected</flux:button>
                </div>
            </form>
        </div>
    </div>
</div>
