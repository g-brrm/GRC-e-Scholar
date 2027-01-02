@php
    $canViewUsers = auth()->user()?->can('users.admins.manage')
        || auth()->user()?->can('users.employees.manage')
        || auth()->user()?->can('user_access.manage');
    $canViewLogs = auth()->user()?->can('attendance.logs.view.all')
        || auth()->user()?->can('attendance.logs.view.department')
        || auth()->user()?->can('attendance_logs.manage');
    $userCardUrl = $canViewUsers ? route('user-management') : null;
    $logsCardUrl = $canViewLogs ? route('attendance-logs') : null;
    $isDepartmentHead = auth()->user()?->primaryRoleName() === 'department_head';

    $stats = [
        ['label' => 'Total Users', 'value' => $totalUsers, 'caption' => 'All registered accounts', 'accent' => '#3b82f6', 'badge' => 'Scope', 'badgeClass' => 'dash-badge-maroon', 'url' => $userCardUrl],
        ['label' => 'Active Users', 'value' => $activeUsers, 'caption' => 'Accounts that can log in', 'accent' => '#10b981', 'badge' => 'Healthy', 'badgeClass' => 'dash-badge-green', 'url' => $userCardUrl],
        ['label' => 'Inactive Users', 'value' => $inactiveUsers, 'caption' => 'Accounts currently disabled', 'accent' => '#ef4444', 'badge' => 'Review', 'badgeClass' => 'dash-badge-red', 'url' => $userCardUrl],
        ['label' => "Today's Attendance Logs", 'value' => $todayAttendanceLogs, 'caption' => 'Recorded entries today', 'accent' => '#AB0A0A', 'badge' => 'Today', 'badgeClass' => 'dash-badge-maroon', 'url' => $logsCardUrl],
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

    $lastChartIndex = max(1, count($activityValues) - 1);
    $chartPoints = collect($activityValues)->values()->map(function (int $value, int $index) use ($lastChartIndex, $activityMax, $activityLabels): array {
        $height = min(88, max(8, (int) round(($value / max(1, $activityMax)) * 88)));

        return [
            'x' => round($index * (700 / $lastChartIndex), 2),
            'y' => round(92 - ($height * 0.78), 2),
            'day' => $activityLabels[$index] ?? '',
            'value' => $value,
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

<div class="dash" data-dashboard-shell="admin" wire:poll.visible.60s="refreshDashboardData">
    <header class="dash-header">
        <div>
            <flux:heading level="1" size="xl" class="dash-title">{{ $isDepartmentHead ? 'Department Operations' : 'Admin Operations' }}</flux:heading>
            <flux:subheading class="dash-subtitle">Attendance Overview and the daily tools for scholars, attendance, and fellowship structure.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <span class="dash-freshness" aria-live="polite"><span class="dash-freshness-dot"></span>Live dashboard</span>

            <flux:button type="button" size="sm" variant="outline" icon="arrow-path" wire:click="refreshDashboardData" wire:loading.attr="disabled" wire:target="refreshDashboardData">
                <span wire:loading.remove wire:target="refreshDashboardData">Refresh</span>
                <span wire:loading wire:target="refreshDashboardData">Refreshing…</span>
            </flux:button>

            <flux:dropdown position="bottom" align="end" class="w-full sm:w-56">
                <flux:button
                    type="button"
                    size="sm"
                    variant="outline"
                    icon-trailing="chevron-down"
                    class="w-full justify-between"
                >
                    <span class="truncate">{{ $selectedTermLabel }}</span>
                </flux:button>

                <flux:menu class="w-72 max-w-[calc(100vw-2rem)] overflow-x-hidden">
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="check-circle"
                        wire:click="$set('termScope', 'active')"
                        :class="$termScope === 'active' ? 'bg-zinc-100 dark:bg-zinc-800 font-semibold' : ''"
                    >
                        Current Active Term
                    </flux:menu.item>
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="squares-2x2"
                        wire:click="$set('termScope', 'all')"
                        :class="$termScope === 'all' ? 'bg-zinc-100 dark:bg-zinc-800 font-semibold' : ''"
                    >
                        Show All Academic Terms
                    </flux:menu.item>

                    @if ($academicTerms !== [])
                        <flux:menu.separator />
                    @endif

                    @foreach ($academicTerms as $term)
                        <flux:menu.item
                            as="button"
                            type="button"
                            icon="calendar-days"
                            wire:click="$set('termScope', 'term:{{ $term['id'] }}')"
                            wire:key="term-option-{{ $term['id'] }}"
                            :class="$termScope === 'term:'.$term['id'] ? 'bg-zinc-100 dark:bg-zinc-800 font-semibold' : ''"
                        >
                            <span class="flex w-full min-w-0 items-center gap-2">
                                <span class="min-w-0 flex-1 truncate">{{ $term['label'] }}</span>
                                @if ($term['is_active'])
                                    <flux:badge class="grc-tag dash-badge dash-badge-green shrink-0" size="sm">Active</flux:badge>
                                @endif
                            </span>
                        </flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>

            @canany(['attendance.logs.view.all', 'attendance.logs.view.department', 'attendance_logs.manage'])
                <flux:button variant="primary" icon="clipboard-document-list" :href="route('attendance-logs')" wire:navigate>View attendance logs</flux:button>
            @endcanany
        </div>
    </header>

    <flux:separator variant="subtle" />

    <div class="lg:hidden" data-mobile-term-selector>
        <flux:dropdown position="bottom" align="start" class="w-full">
            <flux:button
                type="button"
                size="sm"
                variant="outline"
                icon-trailing="chevron-down"
                class="min-h-11 w-full justify-between"
            >
                <span class="truncate">{{ $selectedTermLabel }}</span>
            </flux:button>

            <flux:menu class="w-72 max-w-[calc(100vw-2rem)] overflow-x-hidden">
                <flux:menu.item
                    as="button"
                    type="button"
                    icon="check-circle"
                    wire:click="$set('termScope', 'active')"
                    :class="$termScope === 'active' ? 'bg-zinc-100 dark:bg-zinc-800 font-semibold' : ''"
                >
                    Current Active Term
                </flux:menu.item>
                <flux:menu.item
                    as="button"
                    type="button"
                    icon="squares-2x2"
                    wire:click="$set('termScope', 'all')"
                    :class="$termScope === 'all' ? 'bg-zinc-100 dark:bg-zinc-800 font-semibold' : ''"
                >
                    Show All Academic Terms
                </flux:menu.item>

                @if ($academicTerms !== [])
                    <flux:menu.separator />
                @endif

                @foreach ($academicTerms as $term)
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="calendar-days"
                        wire:click="$set('termScope', 'term:{{ $term['id'] }}')"
                        wire:key="mobile-term-option-{{ $term['id'] }}"
                        :class="$termScope === 'term:'.$term['id'] ? 'bg-zinc-100 dark:bg-zinc-800 font-semibold' : ''"
                    >
                        <span class="flex w-full min-w-0 items-center gap-2">
                            <span class="min-w-0 flex-1 truncate">{{ $term['label'] }}</span>
                            @if ($term['is_active'])
                                <flux:badge class="grc-tag dash-badge dash-badge-green shrink-0" size="sm">Active</flux:badge>
                            @endif
                        </span>
                    </flux:menu.item>
                @endforeach
            </flux:menu>
        </flux:dropdown>
    </div>

    <div class="dash-stats">
        @foreach ($stats as $stat)
            @if ($stat['url'])
                <a href="{{ $stat['url'] }}" wire:navigate class="block rounded-xl transition hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40" wire:key="dashboard-stat-{{ $stat['label'] }}">
                    <flux:card class="dash-stat h-full !p-0 hover:border-[var(--admin-link)]">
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
            @endif
        @endforeach
    </div>

    @can('scholarship.dashboard.access')
        <section class="dash-card !p-0" data-admin-scholarship-summary aria-labelledby="admin-scholarship-summary-title">
            <header class="dash-card-head">
                <div>
                    <flux:heading id="admin-scholarship-summary-title" level="2" size="lg" class="dash-card-title">Scholarship &amp; Automation</flux:heading>
                    <flux:subheading size="sm" class="admin-user-meta">Live workflow counts for {{ $selectedTermLabel }}.</flux:subheading>
                </div>
                <flux:badge class="grc-tag dash-badge {{ config('scholarship.automation.enabled', true) ? 'dash-badge-green' : 'dash-badge-amber' }}" size="sm">
                    {{ config('scholarship.automation.enabled', true) ? 'Updating auto-pilot on' : 'Automation paused' }}
                </flux:badge>
            </header>

            <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
                @canany(['scholarship.applications.review', 'scholarship.applications.approve'])
                    <a href="{{ route('admin.queues.updating-approvals', ['applicationFilter' => 'auto_approved']) }}" wire:navigate class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-3.5 transition hover:border-[var(--admin-link)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-[var(--admin-text-muted)]">Updating auto-approved</span>
                            <flux:badge class="grc-tag dash-badge dash-badge-green" size="sm">Auto</flux:badge>
                        </div>
                        <p class="mt-1.5 text-xl font-semibold tabular-nums text-emerald-600 dark:text-emerald-300">{{ number_format($autoApprovedUpdatingCount) }}</p>
                    </a>

                    <a href="{{ route('admin.queues.updating-approvals') }}" wire:navigate class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-3.5 transition hover:border-[var(--admin-link)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-[var(--admin-text-muted)]">Pending Updating</span>
                            <flux:icon.arrow-up-right class="size-3.5 text-[var(--admin-text-subtle)] transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                        </div>
                        <p class="mt-1.5 text-xl font-semibold tabular-nums text-[var(--admin-text)]">{{ number_format($pendingUpdatingCount) }}</p>
                    </a>
                @endcanany

                @canany(['renewal.requests.review', 'renewal.requests.approve'])
                    <a href="{{ route('admin.queues.renewal-approvals') }}" wire:navigate class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-3.5 transition hover:border-[var(--admin-link)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-[var(--admin-text-muted)]">Pending Renewals</span>
                            <flux:badge class="grc-tag dash-badge dash-badge-amber" size="sm">Manual</flux:badge>
                        </div>
                        <p class="mt-1.5 text-xl font-semibold tabular-nums text-[var(--admin-text)]">{{ number_format($pendingRenewalCount) }}</p>
                    </a>
                @endcanany

                @can('grade.slips.verify')
                    <a href="{{ route('admin.queues.grade-slips') }}" wire:navigate class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-3.5 transition hover:border-[var(--admin-link)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-[var(--admin-text-muted)]">Docs &amp; Gratis to verify</span>
                            <flux:icon.arrow-up-right class="size-3.5 text-[var(--admin-text-subtle)] transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                        </div>
                        <p class="mt-1.5 text-xl font-semibold tabular-nums text-[var(--admin-text)]">{{ number_format($pendingDocsAndGratisCount) }}</p>
                    </a>
                @elsecanany(['gratis.hours.manage', 'gratis.hours.verify'])
                    <a href="{{ route('duty-schedules', ['panel' => 'attendance-records']) }}" wire:navigate class="group rounded-xl border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-3.5 transition hover:border-[var(--admin-link)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-[var(--admin-text-muted)]">Docs &amp; Gratis to verify</span>
                            <flux:icon.arrow-up-right class="size-3.5 text-[var(--admin-text-subtle)] transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                        </div>
                        <p class="mt-1.5 text-xl font-semibold tabular-nums text-[var(--admin-text)]">{{ number_format($pendingDocsAndGratisCount) }}</p>
                    </a>
                @endcan
            </div>
        </section>
    @endcan

    @canany(['scholarship.scholars.view', 'attendance_terminal.manage', 'attendance.terminal.use', 'fellowship.structure.manage', 'attendance_logs.manage', 'academic_terms.manage'])
        <section class="dash-card !p-0" data-admin-operations aria-labelledby="admin-operations-title">
            <header class="dash-card-head">
                <div>
                    <flux:heading id="admin-operations-title" level="2" size="lg" class="dash-card-title">Operations Workspaces</flux:heading>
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
                        <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Fellowship</p>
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
                                <a href="{{ route('admin.fellowship-caregroup') }}" wire:navigate class="text-[var(--admin-link)] hover:underline">Fellowship schedules</a>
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
                    @canany(['attendance.logs.view.all', 'attendance.logs.view.department', 'attendance_logs.manage'])
                        <a href="{{ route('attendance-logs') }}" class="dash-action-btn" wire:navigate><flux:icon.clipboard-document-list class="size-4" /><span>Review attendance</span></a>
                    @endcanany
                    @canany(['attendance_terminal.manage', 'attendance.terminal.use'])
                        <a href="{{ route('attendance-terminal') }}" class="dash-action-btn" wire:navigate><flux:icon.qr-code class="size-4" /><span>Attendance terminal</span></a>
                    @endcanany
                    @canany(['gratis.hours.manage', 'gratis.hours.verify'])
                        <a href="{{ route('duty-schedules') }}" class="dash-action-btn" wire:navigate><flux:icon.clock class="size-4" /><span>Duty schedules</span></a>
                    @endcanany
                    @canany(['departments.manage', 'attendance.terminal.assign.department'])
                        <a href="{{ route('departments') }}" class="dash-action-btn" wire:navigate><flux:icon.building-office-2 class="size-4" /><span>Departments</span></a>
                    @endcanany
                    @can('academic_terms.manage')
                        <a href="{{ route('academic-year-semester') }}" class="dash-action-btn" wire:navigate><flux:icon.calendar-days class="size-4" /><span>Manage terms</span></a>
                    @endcan
                    @canany(['users.admins.manage', 'users.employees.manage', 'user_access.manage'])
                        <a href="{{ route('user-management') }}" class="dash-action-btn" wire:navigate><flux:icon.users class="size-4" /><span>Staff &amp; employees</span></a>
                    @endcanany
                    @canany(['roles.manage', 'permissions.manage'])
                        <a href="{{ route('roles-permissions') }}" class="dash-action-btn" wire:navigate><flux:icon.shield-check class="size-4" /><span>Roles &amp; permissions</span></a>
                    @endcanany
                    @canany(['system_settings.manage', 'scholarship.rules.manage'])
                        <a href="{{ route('system-settings') }}" class="dash-action-btn" wire:navigate><flux:icon.cog-6-tooth class="size-4" /><span>System settings</span></a>
                    @endcanany
                    @can('audit.logs.view')
                        <a href="{{ route('admin.activity-logs') }}" class="dash-action-btn" wire:navigate><flux:icon.document-text class="size-4" /><span>Activity logs</span></a>
                    @endcan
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

            <div class="dash-line-chart">
                @if ($linePath !== '')
                    <svg
                        class="dash-chart-svg"
                        viewBox="0 0 700 100"
                        preserveAspectRatio="none"
                        role="img"
                        aria-labelledby="attendance-trend-title attendance-trend-description"
                    >
                        <title id="attendance-trend-title">Attendance trend line chart</title>
                        <desc id="attendance-trend-description">Attendance log totals for the last seven days.</desc>

                        <g class="dash-chart-grid" aria-hidden="true">
                            <line x1="0" y1="24" x2="700" y2="24" />
                            <line x1="0" y1="58" x2="700" y2="58" />
                            <line x1="0" y1="92" x2="700" y2="92" />
                        </g>

                        <path class="dash-chart-area" d="{{ $areaPath }}" />
                        <path class="dash-chart-line" pathLength="1000" d="{{ $linePath }}" />

                        @foreach ($chartPoints as $point)
                            <circle
                                wire:key="attendance-chart-point-{{ $point['day'] }}"
                                class="dash-chart-point"
                                cx="{{ $point['x'] }}"
                                cy="{{ $point['y'] }}"
                                r="4"
                                style="--chart-point-delay: {{ $point['index'] * 75 }}ms"
                            >
                                <title>{{ $point['day'] }}: {{ number_format($point['value']) }} logs</title>
                            </circle>
                        @endforeach
                    </svg>

                    <div class="dash-chart-labels" aria-hidden="true">
                        @foreach ($chartPoints as $point)
                            <span wire:key="attendance-chart-label-{{ $point['day'] }}" class="dash-chart-label">{{ $point['day'] }}</span>
                        @endforeach
                    </div>
                @endif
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
                            <flux:table.cell>
                                @if ($canViewLogs)
                                    <a href="{{ route('attendance-logs') }}" wire:navigate class="admin-user-name text-[var(--admin-link)] hover:underline">{{ $activity['user'] }}</a>
                                @else
                                    <span class="admin-user-name">{{ $activity['user'] }}</span>
                                @endif
                            </flux:table.cell>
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
