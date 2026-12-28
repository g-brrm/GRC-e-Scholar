@if ($isDepartmentScoped)
    @include("livewire.reports-dept-head-partial")
@else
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
        <h1 class="text-xl font-semibold text-zinc-900">GRC e-Scholar Summary Report — {{ ucfirst($tab) }}</h1>
        <p class="text-xs text-zinc-600">
            Generated: {{ now()->format('M d, Y h:i A') }} | Term Scope: {{ $termFilter === 'active' ? 'Active Academic Term' : ($termFilter === 'all' ? 'All Terms' : 'Selected Term') }}
            @if ($fromDate !== '' || $toDate !== '')
                | Range: {{ $fromDate ?: 'Start' }} to {{ $toDate ?: 'Now' }}
            @endif
        </p>
    </div>

    <div data-print-hide="true" class="{{ $isDepartmentScoped ? 'hidden lg:block' : '' }}">
        <x-admin-module-header
            section="System Setup & Audit"
            title="Scholarship Reports"
            icon="chart-bar"
            description="Filtered reporting with analytics summary, department breakdown, drill-down records, and audited XLSX / CSV exports."
            management-title="Reports & Exports"
            management-description="Switch report categories, apply filters, and export Excel, CSV, or printable reports."
        >
            <x-slot:actions>
                <flux:button type="button" size="sm" variant="filled" icon="arrow-path" wire:click="$refresh" wire:loading.attr="disabled" wire:target="$refresh">
                    Refresh
                </flux:button>
                <flux:button type="button" size="sm" variant="filled" icon="printer" x-on:click="window.print()">
                    Print Report
                </flux:button>
                <flux:button type="button" size="sm" variant="filled" icon="document-text" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv">
                    <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                    <span wire:loading wire:target="exportCsv">Exporting…</span>
                </flux:button>
                <flux:button type="button" size="sm" variant="primary" icon="arrow-down-tray" wire:click="exportXlsx" wire:loading.attr="disabled" wire:target="exportXlsx">
                    <span wire:loading.remove wire:target="exportXlsx">Export XLSX</span>
                    <span wire:loading wire:target="exportXlsx">Exporting…</span>
                </flux:button>
            </x-slot:actions>
        </x-admin-module-header>
    </div>

    <div data-print-card="true" class="{{ $isDepartmentScoped ? 'hidden lg:block' : '' }}">
        <x-admin-stat-strip
            label="Report summary"
            key-prefix="report-stat"
            :stats="$stats"
        />
    </div>

    <section class="{{ $isDepartmentScoped ? 'hidden lg:block ' : '' }}admin-card admin-card-pad mt-4 min-w-0" data-print-card="true" aria-label="Analytics summary">
        <div class="mb-4">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Analytics Summary</h2>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">Performance metrics based on the selected academic term scope.</p>
        </div>

        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            @foreach ($analyticsSummary as $card)
                <div class="rounded-lg border border-zinc-200 bg-zinc-50/70 p-3.5 dark:border-[#2a2a32] dark:bg-[#0e0e11]" wire:key="analytics-card-{{ $loop->index }}">
                    <div class="flex items-center gap-3">
                        <div class="admin-stat-icon {{ $card['iconClass'] }}">
                            <flux:icon :name="$card['icon']" class="size-4" />
                        </div>
                        <div class="min-w-0">
                            <div class="text-lg font-bold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $card['value'] }}</div>
                            <div class="truncate text-xs font-medium text-zinc-600 dark:text-zinc-300">{{ $card['label'] }}</div>
                            <div class="truncate text-[11px] text-zinc-500 dark:text-zinc-400">{{ $card['hint'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-2">
            <div>
                <div class="mb-2.5 flex items-center justify-between gap-3">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Compliance Bottlenecks (Active Scholars)</h3>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">% completed</span>
                </div>
                <div class="space-y-2.5">
                    @foreach ($complianceBottlenecks as $item)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $item['label'] }}</span>
                                <span class="shrink-0 font-semibold tabular-nums text-zinc-700 dark:text-zinc-300">{{ $item['completed'] }}/{{ $item['total'] }} ({{ $item['percent'] }}%)</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                <div class="h-full rounded-full {{ $item['percent'] >= 75 ? 'bg-emerald-500' : ($item['percent'] >= 40 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $item['percent'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <div class="mb-2.5 flex items-center justify-between gap-3">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Top Action-Required / Rejection Reasons</h3>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($topBreakdown) }} item{{ count($topBreakdown) === 1 ? '' : 's' }}</span>
                </div>

                @if ($topBreakdown === [])
                    <div class="rounded-lg border border-dashed border-zinc-300 px-4 py-4 text-xs text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                        No rejection remarks recorded for the selected term scope.
                    </div>
                @else
                    @php
                        $maxReason = max(array_column($topBreakdown, 'value'));
                    @endphp
                    <div class="space-y-2.5">
                        @foreach ($topBreakdown as $reason)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $reason['label'] }}</span>
                                    <span class="shrink-0 font-semibold tabular-nums text-zinc-700 dark:text-zinc-300">{{ number_format($reason['value']) }}</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                    <div class="h-full rounded-full bg-rose-500" style="width: {{ $maxReason > 0 ? round(($reason['value'] / $maxReason) * 100, 2) : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($termTrends !== [])
            @php
                $maxTermSubmitted = max(1, max(array_column($termTrends, 'submitted')));
            @endphp
            <div class="mt-5 border-t border-zinc-200 pt-4 dark:border-[#2a2a32]">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Term-over-Term Renewal Trend</h3>
                    <div class="flex items-center gap-3 text-[11px] text-zinc-500 dark:text-zinc-400">
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-zinc-400 dark:bg-zinc-600"></span>Submitted</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-emerald-500"></span>Approved</span>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    @foreach ($termTrends as $trend)
                        @php
                            $submittedPct = round(($trend['submitted'] / $maxTermSubmitted) * 100, 1);
                            $approvedPct = round(($trend['approved'] / $maxTermSubmitted) * 100, 1);
                        @endphp
                        <div class="rounded-lg border border-zinc-200 bg-zinc-50/70 p-3 dark:border-[#2a2a32] dark:bg-[#0e0e11]" wire:key="term-trend-{{ $loop->index }}">
                            <div class="truncate text-xs font-semibold text-zinc-800 dark:text-zinc-200" title="{{ $trend['label'] }}">{{ $trend['label'] }}</div>
                            <div class="mt-2 space-y-1.5">
                                <div class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                    <div class="h-full rounded-full bg-zinc-400 dark:bg-zinc-500" style="width: {{ $submittedPct }}%"></div>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $approvedPct }}%"></div>
                                </div>
                            </div>
                            <div class="mt-2 flex items-center justify-between text-[11px] tabular-nums text-zinc-500 dark:text-zinc-400">
                                <span>{{ $trend['approved'] }}/{{ $trend['submitted'] }}</span>
                                <span class="font-semibold text-zinc-700 dark:text-zinc-300">{{ $trend['approval_rate'] }}%</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Report filters" data-print-hide="true">
        <div class="flex items-center justify-between gap-2">
            <div class="admin-filters-label">Filters</div>
            @if ($this->hasActiveFilters())
                <x-filter-clear-button size="xs" variant="ghost" wire:click="clearFilters" />
            @endif
        </div>
        <div class="mb-3 flex flex-wrap gap-2 border-b border-zinc-200 pb-3 dark:border-[#2a2a32]" role="tablist" aria-label="Report categories">
            @foreach ([
                'compliance' => ['label' => 'Scholar Compliance', 'icon' => 'users'],
                'at_risk' => ['label' => 'At-Risk / Incomplete', 'icon' => 'exclamation-triangle'],
                'department_breakdown' => ['label' => 'Department Breakdown', 'icon' => 'building-office-2'],
                'applications' => ['label' => 'Updating & Renewal', 'icon' => 'document-check'],
                'vouchers' => ['label' => 'Vouchers', 'icon' => 'ticket'],
                'attendance' => ['label' => 'Attendance Logs', 'icon' => 'clipboard-document-list'],
            ] as $key => $meta)
                <flux:button
                    type="button"
                    size="sm"
                    :variant="$tab === $key ? 'primary' : 'filled'"
                    :icon="$meta['icon']"
                    wire:click="selectTab('{{ $key }}')"
                    role="tab"
                    :aria-selected="$tab === $key ? 'true' : 'false'"
                >
                    {{ $meta['label'] }}
                </flux:button>
            @endforeach
        </div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name or ID..."
                aria-label="Search report records"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >

            <select wire:model.live="termFilter" aria-label="Filter by academic term" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="active">Active Academic Term</option>
                <option value="all">All Academic Terms</option>
                @foreach ($termOptions as $term)
                    <option value="{{ $term->id }}">AY {{ $term->academic_year_start }}-{{ $term->academic_year_end }} · {{ $term->semester }}</option>
                @endforeach
            </select>

            @unless ($isDepartmentScoped)
                <select wire:model.live="departmentFilter" aria-label="Filter by department" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="all">All departments</option>
                    @foreach ($departmentOptions as $deptId => $deptName)
                        <option value="{{ $deptId }}">{{ $deptName }}</option>
                    @endforeach
                </select>
            @endunless

            @if ($tab === 'applications')
                <select wire:model.live="applicationType" aria-label="Application type" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="renewal">Renewal Requests</option>
                    <option value="updating">Updating Applications</option>
                </select>
            @endif

            @if (! in_array($tab, ['at_risk', 'department_breakdown'], true))
                <select wire:model.live="statusFilter" aria-label="Filter by status" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="all">All statuses</option>
                    @if ($tab === 'compliance')
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    @elseif ($tab === 'applications')
                        <option value="submitted">Submitted</option>
                        <option value="pending_review">Pending Review</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    @elseif ($tab === 'vouchers')
                        <option value="issued">Issued</option>
                        <option value="redeemed">Redeemed</option>
                        <option value="void">Void</option>
                        <option value="expired">Expired</option>
                    @else
                        <option value="on_time">On Time</option>
                        <option value="late">Late</option>
                        <option value="absent">Absent</option>
                    @endif
                </select>
            @endif

            @if ($tab === 'attendance')
                <input type="date" wire:model.live="fromDate" aria-label="From date" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <input type="date" wire:model.live="toDate" aria-label="To date" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
            @endif

            <select wire:model.live="perPage" aria-label="Rows per page" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="10">10 / page</option>
                <option value="15">15 / page</option>
                <option value="25">25 / page</option>
                <option value="50">50 / page</option>
                <option value="100">100 / page</option>
            </select>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="min-w-0 overflow-x-auto" data-responsive-table="scroll">
            @if ($tab === 'compliance')
                <flux:table class="min-w-[820px] text-sm">
                    <flux:table.columns>
                        <flux:table.column>Scholar</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Gratis Hrs</flux:table.column>
                        <flux:table.column>Fellowships</flux:table.column>
                        <flux:table.column>Caregroup</flux:table.column>
                        <flux:table.column>Devotion</flux:table.column>
                        <flux:table.column align="end">Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($records as $scholar)
                            <flux:table.row wire:key="rep-comp-{{ $scholar->id }}">
                                <flux:table.cell>
                                    <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $scholar->name }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $scholar->user_code ?? '—' }}</div>
                                </flux:table.cell>
                                <flux:table.cell>{{ $scholar->department?->name ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="tabular-nums">{{ number_format((float) ($scholar->gratis_hours_sum_hours ?? 0), 1) }}</flux:table.cell>
                                <flux:table.cell class="tabular-nums">{{ (int) ($scholar->fellowship_attended_count ?? 0) }}</flux:table.cell>
                                <flux:table.cell class="tabular-nums">{{ (int) ($scholar->caregroup_attended_count ?? 0) }}</flux:table.cell>
                                <flux:table.cell class="tabular-nums">{{ (int) ($scholar->devotion_approved_count ?? 0) }}</flux:table.cell>
                                <flux:table.cell class="text-right"><x-status-badge :status="$scholar->status" class="grc-tag" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row><flux:table.cell colspan="7" class="py-0"><x-attendance-empty-state icon="users" title="No scholar compliance records match." /></flux:table.cell></flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            @elseif ($tab === 'at_risk')
                <flux:table class="min-w-[820px] text-sm">
                    <flux:table.columns>
                        <flux:table.column>Scholar</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Missing Requirements</flux:table.column>
                        <flux:table.column align="end">Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($records as $scholar)
                            @php
                                $missingList = $this->missingRequirementsFor($scholar, $thresholds);
                            @endphp
                            <flux:table.row wire:key="rep-risk-{{ $scholar->id }}">
                                <flux:table.cell>
                                    <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $scholar->name }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $scholar->user_code ?? '—' }}</div>
                                </flux:table.cell>
                                <flux:table.cell>{{ $scholar->department?->name ?? '—' }}</flux:table.cell>
                                <flux:table.cell>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($missingList as $missingItem)
                                            <flux:badge class="grc-tag" size="sm" color="amber">{{ $missingItem }}</flux:badge>
                                        @endforeach
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell class="text-right"><x-status-badge status="incomplete" class="grc-tag" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row><flux:table.cell colspan="4" class="py-0"><x-attendance-empty-state icon="check-circle" title="All active scholars in this scope are compliant!" /></flux:table.cell></flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            @elseif ($tab === 'department_breakdown')
                <flux:table class="min-w-[820px] text-sm">
                    <flux:table.columns>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Active Scholars</flux:table.column>
                        <flux:table.column>Fully Compliant</flux:table.column>
                        <flux:table.column>At-Risk</flux:table.column>
                        <flux:table.column>Compliance %</flux:table.column>
                        <flux:table.column>Pending Renewals</flux:table.column>
                        <flux:table.column align="end">Active Vouchers</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($records as $dept)
                            <flux:table.row wire:key="rep-dept-{{ $loop->index }}">
                                <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $dept['department_name'] }}</flux:table.cell>
                                <flux:table.cell class="tabular-nums">{{ number_format($dept['total_scholars']) }}</flux:table.cell>
                                <flux:table.cell class="tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($dept['compliant_count']) }}</flux:table.cell>
                                <flux:table.cell class="tabular-nums text-rose-600 dark:text-rose-400">{{ number_format($dept['at_risk_count']) }}</flux:table.cell>
                                <flux:table.cell class="tabular-nums font-semibold">{{ number_format($dept['compliance_rate'], 1) }}%</flux:table.cell>
                                <flux:table.cell class="tabular-nums">{{ number_format($dept['pending_renewals']) }}</flux:table.cell>
                                <flux:table.cell class="text-right tabular-nums">{{ number_format($dept['active_vouchers']) }}</flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row><flux:table.cell colspan="7" class="py-0"><x-attendance-empty-state icon="building-office-2" title="No department breakdown data for the selected filters." /></flux:table.cell></flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            @elseif ($tab === 'applications')
                <flux:table class="min-w-[760px] text-sm">
                    <flux:table.columns>
                        <flux:table.column>Scholar</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Term</flux:table.column>
                        <flux:table.column>Submitted</flux:table.column>
                        <flux:table.column align="end">Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($records as $app)
                            <flux:table.row wire:key="rep-app-{{ $app->id }}">
                                <flux:table.cell>
                                    <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $app->user?->name ?? '—' }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $app->user?->user_code ?? '—' }}</div>
                                </flux:table.cell>
                                <flux:table.cell>{{ $app->user?->department?->name ?? '—' }}</flux:table.cell>
                                <flux:table.cell>{{ $app->academicTerm?->label ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap">{{ $app->created_at?->format('M d, Y') ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="text-right"><x-status-badge :status="$app->status" class="grc-tag" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row><flux:table.cell colspan="5" class="py-0"><x-attendance-empty-state icon="document-text" title="No applications match the selected filters." /></flux:table.cell></flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            @elseif ($tab === 'vouchers')
                <flux:table class="min-w-[760px] text-sm">
                    <flux:table.columns>
                        <flux:table.column>Scholar</flux:table.column>
                        <flux:table.column>Voucher Reference</flux:table.column>
                        <flux:table.column>Term</flux:table.column>
                        <flux:table.column>Issued</flux:table.column>
                        <flux:table.column align="end">Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($records as $voucher)
                            <flux:table.row wire:key="rep-vch-{{ $voucher->id }}">
                                <flux:table.cell>
                                    <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $voucher->renewalRequest?->user?->name ?? '—' }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $voucher->renewalRequest?->user?->user_code ?? '—' }}</div>
                                </flux:table.cell>
                                <flux:table.cell><code class="font-mono text-xs font-semibold">{{ $voucher->code_reference }}</code></flux:table.cell>
                                <flux:table.cell>{{ $voucher->renewalRequest?->academicTerm?->label ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap">{{ $voucher->issued_at?->format('M d, Y') ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="text-right"><x-status-badge :status="$voucher->status" class="grc-tag" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row><flux:table.cell colspan="5" class="py-0"><x-attendance-empty-state icon="ticket" title="No vouchers match the selected filters." /></flux:table.cell></flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            @else
                <flux:table class="min-w-[760px] text-sm">
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>User</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Time In / Out</flux:table.column>
                        <flux:table.column align="end">Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($records as $log)
                            <flux:table.row wire:key="rep-att-{{ $log->id }}">
                                <flux:table.cell class="whitespace-nowrap">{{ $log->log_date?->format('M d, Y') ?? $log->created_at?->format('M d, Y') ?? '—' }}</flux:table.cell>
                                <flux:table.cell>
                                    <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $log->user?->name ?? '—' }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $log->user?->user_code ?? '—' }}</div>
                                </flux:table.cell>
                                <flux:table.cell>{{ $log->user?->department?->name ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap tabular-nums">
                                    {{ $log->time_in?->format('h:i A') ?? '—' }} / {{ $log->time_out?->format('h:i A') ?? 'Open' }}
                                </flux:table.cell>
                                <flux:table.cell class="text-right"><x-status-badge :status="$log->status" class="grc-tag" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row><flux:table.cell colspan="5" class="py-0"><x-attendance-empty-state icon="clipboard-document-list" title="No attendance logs match the selected filters." /></flux:table.cell></flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            @endif
        </div>

        <x-attendance-pagination :paginator="$records" class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800" />
    </div>

    <div data-print-only="true" class="mt-10 grid grid-cols-2 gap-12 pt-6 text-xs text-zinc-700">
        <div>
            <p class="font-semibold uppercase tracking-wide text-zinc-500">Prepared by:</p>
            <div class="mt-8 border-t border-zinc-400 pt-1.5 font-semibold text-zinc-900">{{ auth()->user()?->name ?? 'System Administrator' }}</div>
            <p class="text-zinc-500">{{ now()->format('F d, Y') }}</p>
        </div>
        <div>
            <p class="font-semibold uppercase tracking-wide text-zinc-500">Noted by:</p>
            <div class="mt-8 border-t border-zinc-400 pt-1.5 font-semibold text-zinc-900">Scholarship Office Head</div>
            <p class="text-zinc-500">Signature over printed name</p>
        </div>
    </div>
</div>

@endif
