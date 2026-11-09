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
    $activityMax = max(1, ...$activityValues);
    $activityLabels = array_slice($trendLabels, -7);
    $activityBars = collect($activityLabels)->values()->map(fn (string $day, int $index): array => [
        'day' => $day,
        'height' => max(8, min(88, (int) round((($activityValues[$index] ?? 0) / $activityMax) * 88))),
    ])->all();
@endphp

<div class="dash" data-dashboard-shell="admin" wire:poll.visible.60s="refreshDashboardData">
    <header class="dash-header">
        <div>
            <flux:heading level="1" size="xl" class="dash-title">Attendance Overview</flux:heading>
            <flux:subheading class="dash-subtitle">A live view of users, attendance activity, and the selected academic term.</flux:subheading>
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

    <div class="dash-mid">
        <section class="dash-card">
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

            <div class="dash-queue-wrap">
                <h3 class="dash-queue-title">Recent Activity</h3>
                @forelse ($recentActivities as $activity)
                    <div class="dash-queue-item">
                        <div class="admin-user-cell">
                            <span class="size-2 shrink-0 rounded-full" style="background: {{ $activity['status_tone'] === 'success' ? '#10b981' : '#dc2626' }}"></span>
                            <div>
                                <div class="admin-user-name" style="font-size:0.72rem;">{{ $activity['user'] }}</div>
                                <div class="admin-user-meta">{{ $activity['status'] }} · {{ $activity['attendance_date'] }}</div>
                            </div>
                        </div>
                        <span class="dash-badge {{ $activity['status_tone'] === 'success' ? 'dash-badge-green' : 'dash-badge-red' }}">{{ $activity['status_tone'] === 'success' ? 'online' : 'review' }}</span>
                    </div>
                @empty
                    <div class="dash-queue-item"><span class="admin-user-meta">No attendance activity yet.</span></div>
                @endforelse
            </div>
        </section>

        <div class="dash-right">
            <section class="dash-card dash-pad">
                <div class="dash-card-head dash-card-head-compact">
                    <h2 class="dash-card-title">Attendance Trend</h2>
                    <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live</span>
                </div>
                <p class="admin-user-meta" style="margin-top:0.2rem;">Daily logs · last 7 days · {{ $selectedTermLabel }}</p>

                <div class="dash-chart-wrap" role="img" aria-label="Attendance log totals by day for the last seven days">
                    @foreach ($activityBars as $bar)
                        <div wire:key="attendance-bar-{{ $bar['day'] }}" style="display:flex;flex:1;flex-direction:column;align-items:center;">
                            <div class="dash-chart-bar" style="height: {{ $bar['height'] }}px"></div>
                            <span class="dash-chart-label">{{ $bar['day'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="dash-card dash-pad">
                <div class="dash-card-head dash-card-head-compact">
                    <h2 class="dash-card-title">Quick Actions</h2>
                    <span class="dash-freshness"><span class="dash-freshness-dot"></span>Ready</span>
                </div>
                <p class="admin-user-meta" style="margin-top:0.2rem;">Frequently used administrator tasks</p>
                <div class="dash-actions">
                    <a href="{{ route('attendance-logs') }}" class="dash-action-btn" wire:navigate><flux:icon.clipboard-document-list class="size-4" /><span>Review attendance</span></a>
                    <a href="{{ route('academic-year-semester') }}" class="dash-action-btn" wire:navigate><flux:icon.calendar-days class="size-4" /><span>Manage terms</span></a>
                </div>
            </section>
        </div>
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
