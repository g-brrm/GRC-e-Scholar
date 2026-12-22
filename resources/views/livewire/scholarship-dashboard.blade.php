@php
    $stats = [
        ['label' => 'Total Scholars', 'value' => $totalScholars, 'caption' => 'Scholar accounts in scope', 'accent' => '#3b82f6', 'badge' => 'Scope', 'badgeClass' => 'dash-badge-maroon', 'url' => auth()->user()?->can('scholarship.scholars.view') ? route('scholarship.scholars') : null],
        ['label' => 'Active Scholars', 'value' => $activeScholars, 'caption' => 'Accounts currently active', 'accent' => '#10b981', 'badge' => 'Healthy', 'badgeClass' => 'dash-badge-green', 'url' => auth()->user()?->can('scholarship.scholars.view') ? route('scholarship.scholars') : null],
        ['label' => 'Inactive Scholars', 'value' => $inactiveScholars, 'caption' => 'Accounts needing review', 'accent' => '#ef4444', 'badge' => 'Review', 'badgeClass' => 'dash-badge-red', 'url' => auth()->user()?->can('scholarship.scholars.view') ? route('scholarship.scholars') : null],
        ['label' => 'Pending Scholarship Reviews', 'value' => $pendingReviewCount, 'caption' => 'Updating, renewals, documents, and Gratis records', 'accent' => '#AB0A0A', 'badge' => 'Queue', 'badgeClass' => 'dash-badge-maroon', 'url' => auth()->user()?->can('scholarship.applications.review') ? route('admin.queues.updating-approvals') : null],
    ];
@endphp

<div class="dash" data-dashboard-shell="scholarship" wire:poll.visible.60s="refreshDashboard">
    <header class="dash-header">
        <div>
            <flux:heading level="1" size="xl" class="dash-title">Scholarship Overview</flux:heading>
            <flux:subheading class="dash-subtitle">A live view of scholars, compliance activity, and renewal work.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <span class="dash-freshness" aria-live="polite"><span class="dash-freshness-dot"></span>Live dashboard</span>

            <flux:button type="button" size="sm" variant="outline" icon="arrow-path" wire:click="refreshDashboard" wire:loading.attr="disabled" wire:target="refreshDashboard">
                <span wire:loading.remove wire:target="refreshDashboard">Refresh</span>
                <span wire:loading wire:target="refreshDashboard">Refreshing…</span>
            </flux:button>

            <details class="group relative z-40 w-56">
                <summary class="flex h-9 cursor-pointer list-none items-center justify-between rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] px-3 text-xs font-medium text-[var(--admin-text)] transition hover:border-[var(--admin-link)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/30">
                    <span class="truncate">{{ $selectedTermLabel }}</span>
                    <flux:icon.chevron-down class="size-4 shrink-0 text-[var(--admin-text-subtle)] transition group-open:rotate-180" />
                </summary>

                <div class="absolute right-0 z-30 mt-2 w-full rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] p-1 shadow-xl" role="listbox">
                    <button type="button" wire:click="$set('termScope', 'active')" class="term-option term-option-primary" data-selected="{{ $termScope === 'active' ? 'true' : 'false' }}">
                        <span class="inline-flex items-center gap-2"><flux:icon.check-circle class="size-4 text-emerald-500" />Current Active Term</span>
                    </button>
                    <button type="button" wire:click="$set('termScope', 'all')" class="term-option term-option-muted mt-1" data-selected="{{ $termScope === 'all' ? 'true' : 'false' }}">
                        <span class="inline-flex items-center gap-2"><flux:icon.squares-2x2 class="size-4 text-[var(--admin-text-subtle)]" />Show All Academic Terms</span>
                    </button>

                    @foreach ($academicTerms as $term)
                        <button type="button" wire:click="$set('termScope', 'term:{{ $term['id'] }}')" class="term-option term-option-primary mt-1" data-selected="{{ $termScope === 'term:'.$term['id'] ? 'true' : 'false' }}" wire:key="scholarship-term-option-{{ $term['id'] }}">
                            <span class="flex items-center gap-2">
                                <flux:icon.calendar-days class="size-4 shrink-0 text-sky-500" />
                                <span class="truncate">{{ $term['label'] }}</span>
                                @if ($term['is_active'])
                                    <flux:badge class="grc-tag dash-badge dash-badge-green ml-auto" size="sm">Active</flux:badge>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </details>

            @can('scholarship.scholars.view')
                <flux:button variant="primary" icon="users" :href="route('scholarship.scholars')" wire:navigate>View scholars</flux:button>
            @endcan
        </div>
    </header>

    <flux:separator variant="subtle" />

    <div class="dash-stats">
        @foreach ($stats as $stat)
            @if ($stat['url'])
                <a href="{{ $stat['url'] }}" wire:navigate class="block transition hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40 rounded-xl" wire:key="scholarship-stat-{{ $stat['label'] }}">
                    <flux:card class="dash-stat !p-0 h-full hover:border-[var(--admin-link)]">
                        <div class="dash-stat-accent" style="background-color: {{ $stat['accent'] }}"></div>
                        <div class="dash-stat-body">
                            <div>
                                <div class="dash-stat-value">{{ number_format($stat['value']) }}</div>
                                <div class="dash-stat-label">{{ $stat['label'] }}</div>
                                <span class="dash-stat-caption block">{{ $stat['caption'] }}</span>
                            </div>
                            <flux:badge class="grc-tag dash-badge {{ $stat['badgeClass'] }}" size="sm">{{ $stat['badge'] }}</flux:badge>
                        </div>
                    </flux:card>
                </a>
            @else
                <flux:card class="dash-stat !p-0" wire:key="scholarship-stat-{{ $stat['label'] }}">
                    <div class="dash-stat-accent" style="background-color: {{ $stat['accent'] }}"></div>
                    <div class="dash-stat-body">
                        <div>
                            <div class="dash-stat-value">{{ number_format($stat['value']) }}</div>
                            <div class="dash-stat-label">{{ $stat['label'] }}</div>
                            <span class="dash-stat-caption block">{{ $stat['caption'] }}</span>
                        </div>
                        <flux:badge class="grc-tag dash-badge {{ $stat['badgeClass'] }}" size="sm">{{ $stat['badge'] }}</flux:badge>
                    </div>
                </flux:card>
            @endif
        @endforeach
    </div>

    <section class="dash-card !p-0" data-dashboard-action-center aria-labelledby="scholarship-action-center-title">
        <header class="dash-card-head">
            <div>
                <flux:heading id="scholarship-action-center-title" level="2" size="lg" class="dash-card-title">Needs attention</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Open the next review task for {{ $selectedTermLabel }}.</flux:subheading>
            </div>
            <flux:badge class="grc-tag dash-badge {{ $pendingReviewCount > 0 ? 'dash-badge-amber' : 'dash-badge-green' }}" size="sm" aria-live="polite">
                {{ number_format($pendingReviewCount) }} open
            </flux:badge>
        </header>

        <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-5">
            @can('scholarship.applications.review')
                <a
                    href="{{ route('admin.queues.updating-approvals') }}"
                    wire:navigate
                    data-action-card="updating"
                    aria-label="Open Updating applications review queue"
                    class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 transition hover:-translate-y-0.5 hover:border-[var(--admin-link)] hover:bg-[var(--admin-action-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex size-9 items-center justify-center rounded-lg bg-amber-500/12 text-amber-600 dark:text-amber-300"><flux:icon.clipboard-document-check class="size-4" /></span>
                        <span class="text-xl font-semibold text-[var(--admin-text)]">{{ number_format($pendingUpdatingApplications) }}</span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Updating applications</p>
                    <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Review submitted Midterm and Finals work.</p>
                    <span class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[var(--admin-link)]">Open queue <flux:icon.arrow-up-right class="size-3.5 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" /></span>
                </a>
            @endcan

            @can('renewal.requests.review')
                <a
                    href="{{ route('admin.queues.renewal-approvals') }}"
                    wire:navigate
                    data-action-card="renewal"
                    aria-label="Open Renewal requests review queue"
                    class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 transition hover:-translate-y-0.5 hover:border-[var(--admin-link)] hover:bg-[var(--admin-action-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex size-9 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-300"><flux:icon.arrow-path class="size-4" /></span>
                        <span class="text-xl font-semibold text-[var(--admin-text)]">{{ number_format($pendingRenewals) }}</span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Renewal requests</p>
                    <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Check eligibility, evidence, and approval status.</p>
                    <span class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[var(--admin-link)]">Open queue <flux:icon.arrow-up-right class="size-3.5 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" /></span>
                </a>
            @endcan

            @can('grade.slips.verify')
                <a
                    href="{{ route('admin.queues.grade-slips') }}"
                    wire:navigate
                    data-action-card="documents"
                    aria-label="Open documents to verify"
                    class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 transition hover:-translate-y-0.5 hover:border-[var(--admin-link)] hover:bg-[var(--admin-action-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex size-9 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-300"><flux:icon.document-magnifying-glass class="size-4" /></span>
                        <span class="text-xl font-semibold text-[var(--admin-text)]">{{ number_format($pendingDocuments) }}</span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Documents to verify</p>
                    <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Review Gradeslips and supporting evidence.</p>
                    <span class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[var(--admin-link)]">Open records <flux:icon.arrow-up-right class="size-3.5 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" /></span>
                </a>
            @endcan

            @can('gratis.hours.verify')
                <a
                    href="{{ route('duty-schedules', ['panel' => 'attendance-records']) }}"
                    wire:navigate
                    data-action-card="gratis"
                    aria-label="Open Gratis exceptions"
                    class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 transition hover:-translate-y-0.5 hover:border-[var(--admin-link)] hover:bg-[var(--admin-action-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex size-9 items-center justify-center rounded-lg bg-rose-500/12 text-rose-600 dark:text-rose-300"><flux:icon.clock class="size-4" /></span>
                        <span class="text-xl font-semibold text-[var(--admin-text)]">{{ number_format($unverifiedGratis) }}</span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Gratis exceptions</p>
                    <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Verify unconfirmed duty records before approval.</p>
                    <span class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[var(--admin-link)]">Open records <flux:icon.arrow-up-right class="size-3.5 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" /></span>
                </a>
            @endcan

            @can('scholarship.scholars.view')
                <a
                    href="{{ route('admin.reports', ['tab' => 'at_risk']) }}"
                    wire:navigate
                    data-action-card="compliance"
                    aria-label="Open incomplete compliance scholars"
                    class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 transition hover:-translate-y-0.5 hover:border-[var(--admin-link)] hover:bg-[var(--admin-action-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex size-9 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-300"><flux:icon.exclamation-triangle class="size-4" /></span>
                        <span class="text-xl font-semibold text-[var(--admin-text)]">{{ number_format($incompleteCompliance) }}</span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Incomplete compliance</p>
                    <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Find scholars who still need a requirement.</p>
                    <span class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[var(--admin-link)]">Open scholars <flux:icon.arrow-up-right class="size-3.5 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" /></span>
                </a>
            @endcan
        </div>

        <div class="grid gap-3 border-t border-[var(--admin-border)] bg-[var(--admin-surface)] px-4 py-3 sm:grid-cols-3" data-triage-strip>
            <a href="{{ route('admin.queues.updating-approvals') }}" wire:navigate class="flex items-center justify-between rounded-lg border border-[var(--admin-border)] px-3 py-2 transition hover:border-[var(--admin-link)]">
                <span class="text-xs text-[var(--admin-text-muted)]">Waiting &gt; 3 days</span>
                <span class="text-sm font-semibold {{ $waitingOver3DaysCount > 0 ? 'text-amber-600 dark:text-amber-300' : 'text-[var(--admin-text)]' }}">{{ number_format($waitingOver3DaysCount) }}</span>
            </a>
            <a href="{{ route('admin.queues.grade-slips') }}" wire:navigate class="flex items-center justify-between rounded-lg border border-[var(--admin-border)] px-3 py-2 transition hover:border-[var(--admin-link)]">
                <span class="text-xs text-[var(--admin-text-muted)]">Rejected docs (needs re-upload)</span>
                <span class="text-sm font-semibold {{ $rejectedDocsCount > 0 ? 'text-rose-600 dark:text-rose-300' : 'text-[var(--admin-text)]' }}">{{ number_format($rejectedDocsCount) }}</span>
            </a>
            <a href="{{ route('admin.queues.updating-approvals', ['applicationFilter' => 'auto_approved']) }}" wire:navigate class="flex items-center justify-between rounded-lg border border-[var(--admin-border)] px-3 py-2 transition hover:border-[var(--admin-link)]">
                <span class="text-xs text-[var(--admin-text-muted)]">Updating auto-approved</span>
                <span class="text-sm font-semibold text-emerald-600 dark:text-emerald-300">{{ number_format($autoApprovedCount) }}</span>
            </a>
        </div>

        @if ($recentBulkRuns->isNotEmpty())
            <div class="space-y-2 border-t border-[var(--admin-border)] px-4 py-3" data-bulk-runs-strip>
                <p class="text-xs font-semibold uppercase tracking-wide text-[var(--admin-text-subtle)]">Recent bulk approval runs</p>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach ($recentBulkRuns as $run)
                        <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] px-3 py-2 text-xs" wire:key="bulk-run-{{ $run->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[var(--admin-text)]">{{ ucfirst($run->workflow) }}</span>
                                <flux:badge size="sm" :color="$run->status === 'completed' ? 'green' : ($run->status === 'failed' ? 'red' : 'amber')">{{ ucfirst($run->status) }}</flux:badge>
                            </div>
                            <div class="mt-1 flex items-center justify-between text-[var(--admin-text-muted)]">
                                <span>{{ number_format($run->processed_count) }} / {{ number_format($run->requested_count) }} processed</span>
                                <span>{{ number_format($run->approved_count) }} ok · {{ number_format($run->skipped_count) }} skip</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $run->progressPercent() }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($pendingReviewCount === 0)
            <div class="mx-4 mb-4 flex items-start gap-3 rounded-lg border border-emerald-500/25 bg-emerald-500/8 p-3 text-sm text-emerald-700 dark:text-emerald-300" role="status">
                <flux:icon.check-circle class="mt-0.5 size-4 shrink-0" />
                <span>No review items need attention in this term scope.</span>
            </div>
        @endif
    </section>

    <div class="dash-mid">
        <section class="dash-card">
            <div class="dash-card-head">
                <div>
                    <h2 class="dash-card-title">Scholarship Overview</h2>
                    <p class="admin-user-meta">Compliance readiness and review workload</p>
                </div>
                <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live</span>
            </div>

            @foreach ($overviewRows as $row)
                <div class="dash-dept" wire:key="scholarship-overview-{{ $row['name'] }}">
                    <div class="dash-dept-icon" style="background: {{ $row['icon_bg'] }}; color: {{ $row['icon_color'] }}">
                        <flux:icon name="chart-bar" class="size-4" />
                    </div>
                    <div class="dash-dept-main">
                        <div class="dash-dept-row">
                            <span class="dash-dept-name">{{ $row['name'] }}</span>
                            <span class="dash-dept-pct">{{ $row['percent'] }}%</span>
                        </div>
                        <div class="dash-progress-track">
                            <div class="dash-progress-fill" style="width: {{ $row['percent'] }}%; background: {{ $row['bar'] }}"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>

        <div class="dash-right scholarship-dash-right">
            <section class="dash-card dash-pad">
                <div class="dash-card-head dash-card-head-compact">
                    <h2 class="dash-card-title">Scholarship Activity</h2>
                    <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live</span>
                </div>
                <p class="admin-user-meta" style="margin-top:0.2rem;">Submissions and verification records · {{ $selectedTermLabel }}</p>

                @php
                    $lastChartIndex = max(1, count($activitySeries) - 1);
                    $chartPoints = collect($activitySeries)->values()->map(function (int $value, int $index) use ($lastChartIndex, $maxActivityValue, $activityLabels): array {
                        $height = min(88, max(8, (int) round(($value / max(1, $maxActivityValue)) * 88)));

                        return [
                            'x' => round($index * (700 / $lastChartIndex), 2),
                            'y' => round(92 - ($height * 0.78), 2),
                            'day' => $activityLabels[$index] ?? '',
                            'index' => $index,
                        ];
                    })->all();

                    $linePath = '';

                    if (count($chartPoints) > 1) {
                        $linePath = sprintf('M %.2f %.2f', $chartPoints[0]['x'], $chartPoints[0]['y']);

                        for ($index = 1; $index < count($chartPoints); $index++) {
                            $previous = $chartPoints[$index - 1];
                            $current = $chartPoints[$index];
                            $controlOffset = ($current['x'] - $previous['x']) * 0.45;

                            $linePath .= sprintf(
                                ' C %.2f %.2f %.2f %.2f %.2f %.2f',
                                $previous['x'] + $controlOffset,
                                $previous['y'],
                                $current['x'] - $controlOffset,
                                $current['y'],
                                $current['x'],
                                $current['y'],
                            );
                        }
                    }

                    $areaPath = $linePath !== ''
                        ? $linePath.' L '.$chartPoints[array_key_last($chartPoints)]['x'].' 92 L '.$chartPoints[0]['x'].' 92 Z'
                        : '';
                @endphp

                <div class="dash-line-chart">
                    @if ($linePath !== '')
                        <svg
                            class="dash-chart-svg"
                            viewBox="0 0 700 100"
                            role="img"
                            aria-labelledby="scholarship-activity-title scholarship-activity-description"
                        >
                            <title id="scholarship-activity-title">Scholarship activity line chart</title>
                            <desc id="scholarship-activity-description">Scholarship submissions and verification records for the last seven days.</desc>

                            <g class="dash-chart-grid" aria-hidden="true">
                                <line x1="0" y1="24" x2="700" y2="24" />
                                <line x1="0" y1="58" x2="700" y2="58" />
                                <line x1="0" y1="92" x2="700" y2="92" />
                            </g>

                            <path class="dash-chart-area" d="{{ $areaPath }}" />
                            <path class="dash-chart-line" pathLength="1000" d="{{ $linePath }}" />

                            @foreach ($chartPoints as $point)
                                <circle
                                    wire:key="scholarship-chart-point-{{ $point['day'] }}"
                                    class="dash-chart-point"
                                    cx="{{ $point['x'] }}"
                                    cy="{{ $point['y'] }}"
                                    r="4"
                                    style="--chart-point-delay: {{ $point['index'] * 75 }}ms"
                                >
                                    <title>{{ $point['day'] }} activity</title>
                                </circle>
                            @endforeach
                        </svg>

                        <div class="dash-chart-labels" aria-hidden="true">
                            @foreach ($chartPoints as $point)
                                <span wire:key="scholarship-chart-label-{{ $point['day'] }}" class="dash-chart-label">{{ $point['day'] }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section class="dash-card dash-pad">
                <div class="dash-card-head dash-card-head-compact">
                    <h2 class="dash-card-title">Quick Actions</h2>
                    <span class="dash-freshness"><span class="dash-freshness-dot"></span>Ready</span>
                </div>
                <p class="admin-user-meta" style="margin-top:0.2rem;">Frequently used scholarship tasks</p>
                <div class="dash-actions">
                    @can('scholarship.scholars.view')
                        <a href="{{ route('scholarship.scholars') }}" class="dash-action-btn" wire:navigate><flux:icon.users class="size-4" /><span>Review scholars</span></a>
                    @endcan
                    @can('scholarship.applications.review')
                        <a href="{{ route('admin.queues.updating-approvals') }}" class="dash-action-btn" wire:navigate><flux:icon.bolt class="size-4" /><span>Updating queue</span></a>
                    @endcan
                    @can('renewal.requests.review')
                        <a href="{{ route('admin.queues.renewal-approvals', ['panel' => 'history']) }}" class="dash-action-btn" wire:navigate><flux:icon.clipboard-document-list class="size-4" /><span>Review renewals</span></a>
                    @endcan
                    @can('grade.slips.verify')
                        <a href="{{ route('admin.queues.grade-slips') }}" class="dash-action-btn" wire:navigate><flux:icon.document-text class="size-4" /><span>Review grade slips</span></a>
                    @endcan
                    @can('devotion.notebooks.review')
                        <a href="{{ route('admin.queues.devotion-notebooks') }}" class="dash-action-btn" wire:navigate><flux:icon.book-open class="size-4" /><span>Review devotion</span></a>
                    @endcan
                    @canany(['gratis.hours.manage', 'gratis.hours.verify'])
                        <a href="{{ route('duty-schedules', ['panel' => 'attendance-records']) }}" class="dash-action-btn" wire:navigate><flux:icon.clock class="size-4" /><span>Duty schedules</span></a>
                    @endcanany
                    @canany(['renewal.requests.review', 'renewal.requests.approve'])
                        <a href="{{ route('scholarship.vouchers') }}" class="dash-action-btn" wire:navigate><flux:icon.ticket class="size-4" /><span>Vouchers</span></a>
                    @endcanany
                </div>
            </section>

            <section class="dash-card dash-pad scholarship-upcoming-card">
                <div class="dash-card-head dash-card-head-compact">
                    <h2 class="dash-card-title">Upcoming Activities</h2>
                    @can('fellowship.schedules.manage')
                        <a href="{{ route('admin.fellowship-caregroup') }}" wire:navigate class="text-xs font-medium text-[var(--admin-link)] hover:underline">Manage →</a>
                    @else
                        <span class="dash-freshness"><span class="dash-freshness-dot"></span>Next</span>
                    @endcan
                </div>
                <p class="admin-user-meta" style="margin-top:0.2rem;">Scheduled fellowship activities · {{ $selectedTermLabel }}</p>

                <div class="dash-upcoming-list">
                    @forelse ($upcomingActivities as $activity)
                        @can('fellowship.schedules.manage')
                            <a href="{{ route('admin.fellowship-caregroup') }}" wire:navigate class="dash-queue-item transition hover:bg-[var(--admin-action-hover)]" wire:key="scholarship-upcoming-{{ $activity->id }}">
                                <span class="admin-user-name" style="font-size:0.72rem;">{{ $activity->title }}</span>
                                <span class="admin-user-meta">{{ $activity->scheduled_date?->format('M d') }}</span>
                            </a>
                        @else
                            <div class="dash-queue-item" wire:key="scholarship-upcoming-{{ $activity->id }}">
                                <span class="admin-user-name" style="font-size:0.72rem;">{{ $activity->title }}</span>
                                <span class="admin-user-meta">{{ $activity->scheduled_date?->format('M d') }}</span>
                            </div>
                        @endcan
                    @empty
                        <div class="dash-queue-item"><span class="admin-user-meta">No upcoming fellowship activities.</span></div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <flux:card class="dash-card admin-table-panel !p-0">
        <header class="dash-card-head">
            <div>
                <flux:heading level="2" size="lg" class="dash-card-title">Recent Activities</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Latest scholarship records in the selected term scope</flux:subheading>
            </div>
            @if (auth()->user()?->isSuperAdmin())
                <flux:button size="xs" variant="ghost" icon="clipboard-document-list" :href="route('admin.activity-logs')" wire:navigate>Activity Logs</flux:button>
            @else
                <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live</span>
            @endif
        </header>

        <div class="overflow-x-auto">
            <flux:table class="min-w-[820px] text-sm">
                <flux:table.columns>
                    <flux:table.column>Recorded</flux:table.column>
                    <flux:table.column>Scholar</flux:table.column>
                    <flux:table.column>Requirement</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Activity Date</flux:table.column>
                    <flux:table.column>Academic Term</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($recentActivities as $activity)
                        @php
                            $badgeClass = match ($activity['status_tone']) {
                                'danger' => 'dash-badge-red',
                                'success' => 'dash-badge-green',
                                default => 'dash-badge-amber',
                            };
                        @endphp
                        <flux:table.row wire:key="scholarship-table-activity-{{ $activity['id'] }}">
                            <flux:table.cell>{{ $activity['recorded'] }}</flux:table.cell>
                            <flux:table.cell><span class="admin-user-name">{{ $activity['user'] }}</span></flux:table.cell>
                            <flux:table.cell>
                                @if (! empty($activity['url']))
                                    <a href="{{ $activity['url'] }}" wire:navigate class="font-medium text-[var(--admin-link)] hover:underline">{{ $activity['category'] }}</a>
                                @else
                                    {{ $activity['category'] }}
                                @endif
                            </flux:table.cell>
                            <flux:table.cell><flux:badge class="grc-tag dash-badge {{ $badgeClass }}" size="sm">{{ $activity['status'] }}</flux:badge></flux:table.cell>
                            <flux:table.cell>{{ $activity['activity_date'] }}</flux:table.cell>
                            <flux:table.cell>{{ $activity['term'] }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state
                                    icon="clipboard-document-list"
                                    title="No scholarship activity found."
                                    description="New submissions and verification records will appear here."
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>
</div>
