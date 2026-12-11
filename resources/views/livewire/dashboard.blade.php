@php
    $stats = [
        ['label' => 'Total Users', 'value' => $totalUsers, 'caption' => 'All registered accounts', 'accent' => '#3b82f6', 'badge' => 'Scope', 'badgeClass' => 'dash-badge-maroon'],
        ['label' => 'Active Users', 'value' => $activeUsers, 'caption' => 'Accounts that can log in', 'accent' => '#10b981', 'badge' => 'Healthy', 'badgeClass' => 'dash-badge-green'],
        ['label' => 'Inactive Users', 'value' => $inactiveUsers, 'caption' => 'Accounts currently disabled', 'accent' => '#ef4444', 'badge' => 'Review', 'badgeClass' => 'dash-badge-red'],
        ['label' => "Today's Attendance Logs", 'value' => $todayAttendanceLogs, 'caption' => 'Recorded entries today', 'accent' => '#AB0A0A', 'badge' => 'Today', 'badgeClass' => 'dash-badge-maroon'],
    ];

    $overviewRows = [
        [
            'name' => 'Active Accounts',
            'detail' => sprintf('%d of %d accounts', $activeUsers, $totalUsers),
            'percent' => $totalUsers > 0 ? (int) round(($activeUsers / $totalUsers) * 100) : 0,
            'iconBg' => '#3b82f61a',
            'iconColor' => '#60a5fa',
            'bar' => '#3b82f6',
        ],
        [
            'name' => "Today's Log Coverage",
            'detail' => sprintf('%d entries · %d active accounts in scope', $todayAttendanceLogs, $activeUsers),
            'percent' => $activeUsers > 0 ? min(100, (int) round(($todayAttendanceLogs / $activeUsers) * 100)) : 0,
            'iconBg' => '#10b9811a',
            'iconColor' => '#34d399',
            'bar' => '#10b981',
        ],
        [
            'name' => '14-Day Log Completion',
            'detail' => sprintf('%d of %d logs completed', array_sum($completedLogsSeries), array_sum($totalLogsSeries)),
            'percent' => array_sum($totalLogsSeries) > 0
                ? (int) round((array_sum($completedLogsSeries) / array_sum($totalLogsSeries)) * 100)
                : 0,
            'iconBg' => '#8b5cf61a',
            'iconColor' => '#a78bfa',
            'bar' => '#8b5cf6',
        ],
    ];

    $activityValues = array_slice($totalLogsSeries, -7);
    $activityLabels = array_slice($trendLabels, -7);
    $activityMax = max(1, ...$activityValues);
    $activityTotal = array_sum($activityValues);
    $activityPeak = count($activityValues) > 0 ? max($activityValues) : 0;

    $chartWidth = 640;
    $chartHeight = 200;
    $padLeft = 34;
    $padRight = 20;
    $padTop = 22;
    $padBottom = 30;
    $plotWidth = $chartWidth - $padLeft - $padRight;
    $plotHeight = $chartHeight - $padTop - $padBottom;
    $pointCount = max(1, count($activityLabels));

    $chartPoints = collect($activityLabels)->values()->map(function (string $day, int $index) use ($activityValues, $activityMax, $pointCount, $padLeft, $padTop, $plotWidth, $plotHeight): array {
        $value = (int) ($activityValues[$index] ?? 0);
        $x = $pointCount > 1
            ? $padLeft + ($index * ($plotWidth / ($pointCount - 1)))
            : $padLeft + ($plotWidth / 2);
        $y = $padTop + $plotHeight - (($value / $activityMax) * $plotHeight);

        return [
            'day' => $day,
            'value' => $value,
            'x' => round($x, 1),
            'y' => round($y, 1),
        ];
    })->all();

    $polylinePoints = collect($chartPoints)
        ->map(fn (array $point): string => $point['x'].','.$point['y'])
        ->implode(' ');

    $baselineY = $padTop + $plotHeight;
    $areaPath = count($chartPoints) > 0
        ? 'M '.$chartPoints[0]['x'].','.$baselineY.' L '.collect($chartPoints)->map(fn (array $point): string => $point['x'].','.$point['y'])->implode(' L ').' L '.$chartPoints[count($chartPoints) - 1]['x'].','.$baselineY.' Z'
        : '';
@endphp

<div class="dash" data-dashboard-shell="admin" wire:poll.visible.60s="refreshDashboardData">
    <header class="dash-header">
        <div>
            <flux:heading level="1" size="xl" class="dash-title">Admin Operations</flux:heading>
            <flux:subheading class="dash-subtitle">Attendance Overview and the daily tools for scholars, attendance, and fellowship structure.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <span class="dash-freshness" aria-live="polite"><span class="dash-freshness-dot"></span>Live dashboard</span>

            <details class="group relative w-56">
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
                        <button type="button" wire:click="$set('termScope', 'term:{{ $term['id'] }}')" class="term-option term-option-primary mt-1" data-selected="{{ $termScope === 'term:'.$term['id'] ? 'true' : 'false' }}" wire:key="term-option-{{ $term['id'] }}">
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

            <flux:button variant="primary" icon="clipboard-document-list" :href="route('attendance-logs')" wire:navigate>View attendance logs</flux:button>
        </div>
    </header>

    <flux:separator variant="subtle" />

    <div class="dash-stats">
        @foreach ($stats as $stat)
            <flux:card class="dash-stat !p-0" wire:key="dashboard-stat-{{ $stat['label'] }}">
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
        @endforeach
    </div>

    @canany(['scholarship.scholars.view', 'attendance_terminal.manage', 'attendance.terminal.use', 'fellowship.structure.manage', 'attendance_logs.manage', 'academic_terms.manage'])
        <section class="dash-card !p-0" data-admin-operations aria-labelledby="admin-operations-title">
            <header class="dash-card-head">
                <div>
                    <flux:heading id="admin-operations-title" level="2" size="lg" class="dash-card-title">Admin Operations</flux:heading>
                    <flux:subheading size="sm" class="admin-user-meta">Open the focused workspace for each agreed workflow.</flux:subheading>
                </div>
                <span class="dash-freshness"><span class="dash-freshness-dot"></span>Ready</span>
            </header>

            <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
                @can('scholarship.scholars.view')
                    <a
                        href="{{ route('scholarship.scholars') }}"
                        wire:navigate
                        data-admin-workspace="student-records"
                        class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 transition hover:-translate-y-0.5 hover:border-[var(--admin-link)] hover:bg-[var(--admin-action-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-300"><flux:icon.users class="size-4" /></span>
                            <flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5" />
                        </div>
                        <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Student Records</p>
                        <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Edit scholar data from the Excel-style records table.</p>
                    </a>
                @endcan

                @canany(['attendance_terminal.manage', 'attendance.terminal.use'])
                    <a
                        href="{{ route('scholarship.attendance.station') }}"
                        wire:navigate
                        data-admin-workspace="attendance-station"
                        class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 transition hover:-translate-y-0.5 hover:border-[var(--admin-link)] hover:bg-[var(--admin-action-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-300"><flux:icon.qr-code class="size-4" /></span>
                            <flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5" />
                        </div>
                        <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Attendance Station</p>
                        <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Use manual Student ID input when the department scanner is unavailable.</p>
                    </a>
                @endcanany

                @can('fellowship.structure.manage')
                    <a
                        href="{{ route('admin.fellowship-caregroup') }}"
                        wire:navigate
                        data-admin-workspace="fellowship-caregroup"
                        class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4 transition hover:-translate-y-0.5 hover:border-[var(--admin-link)] hover:bg-[var(--admin-action-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-300"><flux:icon.user-group class="size-4" /></span>
                            <flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5" />
                        </div>
                        <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Fellowship &amp; Caregroup</p>
                        <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Connect pastors, caregroups, cell leaders, and scholars.</p>
                    </a>
                @endcan

                @canany(['attendance_logs.manage', 'academic_terms.manage', 'fellowship.schedules.manage'])
                    <div data-admin-workspace="reviews-setup" class="rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-amber-500/12 text-amber-600 dark:text-amber-300"><flux:icon.clipboard-document-check class="size-4" /></span>
                            <span class="text-xs font-semibold uppercase tracking-wide text-[var(--admin-text-subtle)]">Tools</span>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Reviews &amp; Setup</p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                            @can('scholarship.dashboard.access')
                                <a href="{{ route('scholarship.dashboard') }}" wire:navigate class="text-[var(--admin-link)] hover:underline">Scholarship review center</a>
                            @endcan
                            @can('attendance_logs.manage')
                                <a href="{{ route('attendance-logs') }}" wire:navigate class="text-[var(--admin-link)] hover:underline">Attendance logs</a>
                            @endcan
                            @can('fellowship.schedules.manage')
                                <a href="{{ route('admin.fellowship-schedules') }}" wire:navigate class="text-[var(--admin-link)] hover:underline">Fellowship schedules</a>
                            @endcan
                            @can('academic_terms.manage')
                                <a href="{{ route('academic-year-semester') }}" wire:navigate class="text-[var(--admin-link)] hover:underline">Academic terms</a>
                            @endcan
                        </div>
                    </div>
                @endcanany
            </div>
        </section>
    @endcanany

    <div class="grid grid-cols-1 items-stretch gap-3 xl:grid-cols-12">
        <div class="flex flex-col gap-3 xl:col-span-5">
            <section class="dash-card flex-1">
                <div class="dash-card-head">
                    <div>
                        <h2 class="dash-card-title">System Overview</h2>
                        <p class="admin-user-meta">Current attendance activity and account readiness</p>
                    </div>
                    <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live</span>
                </div>

                @foreach ($overviewRows as $row)
                    <div class="dash-dept">
                        <div class="dash-dept-icon" style="background: {{ $row['iconBg'] }}; color: {{ $row['iconColor'] }}">
                            <flux:icon name="chart-bar" class="size-4" />
                        </div>
                        <div class="dash-dept-main">
                            <div class="dash-dept-row">
                                <span class="dash-dept-name">{{ $row['name'] }}</span>
                                <span class="dash-dept-pct">{{ $row['percent'] }}%</span>
                            </div>
                            <p class="admin-user-meta mt-1">{{ $row['detail'] }}</p>
                            <div class="dash-progress-track">
                                <div class="dash-progress-fill" style="width: {{ $row['percent'] }}%; background: {{ $row['bar'] }}"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>

            <section class="dash-card dash-pad">
                <div class="dash-card-head dash-card-head-compact">
                    <h2 class="dash-card-title">Quick Actions</h2>
                    <span class="dash-freshness"><span class="dash-freshness-dot"></span>Ready</span>
                </div>
                <p class="admin-user-meta mt-1">Frequently used administrator tasks</p>
                <div class="dash-actions">
                    <a href="{{ route('attendance-logs') }}" class="dash-action-btn" wire:navigate><flux:icon.clipboard-document-list class="size-4" /><span>Review attendance</span></a>
                    <a href="{{ route('academic-year-semester') }}" class="dash-action-btn" wire:navigate><flux:icon.calendar-days class="size-4" /><span>Manage terms</span></a>
                </div>
            </section>
        </div>

        <section class="dash-card dash-pad flex flex-col justify-between xl:col-span-7">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="dash-card-title">Attendance Trend</h2>
                        <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live</span>
                    </div>
                    <p class="admin-user-meta mt-1">Daily logs · last 7 days · {{ $selectedTermLabel }}</p>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] px-3 py-1.5">
                        <span class="text-[var(--admin-text-subtle)]">7d Total:</span>
                        <span class="ml-1 font-semibold tabular-nums text-[var(--admin-text)]">{{ number_format($activityTotal) }}</span>
                    </div>
                    <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] px-3 py-1.5">
                        <span class="text-[var(--admin-text-subtle)]">Peak:</span>
                        <span class="ml-1 font-semibold tabular-nums text-[var(--admin-text)]">{{ number_format($activityPeak) }}</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex-1" role="img" aria-label="Attendance log totals line graph for the last seven days">
                <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" class="h-full min-h-[210px] w-full overflow-visible">
                    <defs>
                        <linearGradient id="attendanceTrendArea" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#dc2626" stop-opacity="0.28" />
                            <stop offset="100%" stop-color="#dc2626" stop-opacity="0.02" />
                        </linearGradient>
                    </defs>

                    @foreach ([0, 0.5, 1] as $tick)
                        @php
                            $gridY = round($padTop + $plotHeight - ($tick * $plotHeight), 1);
                            $tickValue = (int) round($tick * $activityMax);
                        @endphp
                        <line x1="{{ $padLeft }}" y1="{{ $gridY }}" x2="{{ $chartWidth - $padRight }}" y2="{{ $gridY }}" stroke="currentColor" class="text-zinc-200 dark:text-zinc-800" stroke-dasharray="3 3" stroke-width="1" />
                        <text x="{{ $padLeft - 8 }}" y="{{ $gridY + 3.5 }}" text-anchor="end" class="fill-zinc-500 text-[10px] tabular-nums dark:fill-zinc-400">{{ $tickValue }}</text>
                    @endforeach

                    @if ($areaPath !== '')
                        <path d="{{ $areaPath }}" fill="url(#attendanceTrendArea)" />
                    @endif

                    @if ($polylinePoints !== '')
                        <polyline fill="none" stroke="#dc2626" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $polylinePoints }}" />
                    @endif

                    @foreach ($chartPoints as $point)
                        <g wire:key="attendance-point-{{ $point['day'] }}">
                            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4.5" fill="#dc2626" stroke="var(--admin-surface)" stroke-width="2">
                                <title>{{ $point['day'] }}: {{ number_format($point['value']) }} logs</title>
                            </circle>
                            @if ($point['value'] > 0)
                                <text x="{{ $point['x'] }}" y="{{ $point['y'] - 10 }}" text-anchor="middle" class="fill-zinc-700 text-[10px] font-semibold tabular-nums dark:fill-zinc-200">{{ $point['value'] }}</text>
                            @endif
                            <text x="{{ $point['x'] }}" y="{{ $chartHeight - 8 }}" text-anchor="middle" class="fill-zinc-500 text-[10.5px] dark:fill-zinc-400">{{ $point['day'] }}</text>
                        </g>
                    @endforeach
                </svg>
            </div>
        </section>
    </div>

    <flux:card class="dash-card admin-table-panel !p-0">
        <header class="dash-card-head">
            <div>
                <flux:heading level="2" size="lg" class="dash-card-title">Recent Activities</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Latest attendance records in the system</flux:subheading>
            </div>
            <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live</span>
        </header>

        <div class="overflow-x-auto">
            <flux:table class="min-w-[760px] text-sm">
                <flux:table.columns>
                    <flux:table.column>Recorded</flux:table.column>
                    <flux:table.column>User</flux:table.column>
                    <flux:table.column>Attendance Date</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Method</flux:table.column>
                    <flux:table.column>Recorded By</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($recentActivities as $activity)
                        @php
                            $badgeClass = match ($activity['status_tone']) {
                                'danger' => 'dash-badge-red',
                                'success' => 'dash-badge-green',
                                default => 'dash-badge-maroon',
                            };
                        @endphp
                        <flux:table.row wire:key="activity-{{ $activity['id'] }}">
                            <flux:table.cell>{{ $activity['recorded'] }}</flux:table.cell>
                            <flux:table.cell><span class="admin-user-name">{{ $activity['user'] }}</span></flux:table.cell>
                            <flux:table.cell>{{ $activity['attendance_date'] }}</flux:table.cell>
                            <flux:table.cell><flux:badge class="grc-tag dash-badge {{ $badgeClass }}" size="sm">{{ $activity['status'] }}</flux:badge></flux:table.cell>
                            <flux:table.cell><flux:badge class="grc-tag dash-badge dash-badge-amber" size="sm">{{ $activity['method'] }}</flux:badge></flux:table.cell>
                            <flux:table.cell>{{ $activity['recorded_by'] }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state
                                    icon="clipboard-document-list"
                                    :title="$hasAttendanceLogs ? 'No attendance logs found for the selected term filter.' : 'Attendance logs table not found yet.'"
                                    :description="$hasAttendanceLogs ? 'Try changing the selected term filter.' : 'Run the attendance module migrations first.'"
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>
</div>
