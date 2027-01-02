@php
    $statusClass = match ($shiftStatus) {
        'On duty' => 'grc-status-active',
        'Completed' => 'grc-status-neutral',
        default => 'grc-status-inactive',
    };

    $lateBadgeClass = $todayLateDetections > 0 ? 'dash-badge-red' : 'dash-badge-green';
    $alertBadgeClass = $unresolvedPreviousSessions > 0 ? 'dash-badge-red' : 'dash-badge-green';
@endphp

<div class="dash" data-dashboard-shell="employee" wire:poll.visible.60s="refreshDashboard">
    <header class="dash-header">
        <div>
            <flux:heading level="1" size="xl" class="dash-title">Employee Dashboard</flux:heading>
            <flux:subheading class="dash-subtitle">Scanner operations, terminal readiness, and live attendance activity.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live operations</span>
            @if ($hasTerminalAccess)
                <flux:button variant="primary" icon="qr-code" :href="route('attendance-terminal')" wire:navigate>Open Gratis scanner</flux:button>
            @else
                <flux:button variant="primary" icon="qr-code" :href="route('scholarship.attendance.terminal')" wire:navigate>Open session scanner</flux:button>
            @endif
        </div>
    </header>

    <flux:separator variant="subtle" />

    <section data-role-workspace="employee" aria-labelledby="employee-workspace-title" class="space-y-3">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <flux:heading id="employee-workspace-title" level="2" size="lg" class="dash-card-title">Department work</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Use the assigned scanner, review your shifts, and keep attendance activity in one place.</flux:subheading>
            </div>
            <flux:badge class="grc-tag dash-badge dash-badge-maroon" size="sm">Employee workspace</flux:badge>
        </header>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @if ($hasTerminalAccess)
                <a data-role-action="gratis-scanner" href="{{ route('attendance-terminal') }}" wire:navigate aria-label="Open Gratis scanner" class="group rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] p-4 transition hover:border-[var(--admin-link)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]">
                    <div class="flex items-start justify-between gap-3"><flux:icon.qr-code class="size-5 text-[var(--admin-link)]" /><flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:text-[var(--admin-link)]" /></div>
                    <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Gratis scanner</p>
                    <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Record student time-in and time-out.</p>
                </a>
            @else
                <div data-role-action="gratis-scanner" class="rounded-lg border border-dashed border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-4" aria-label="Gratis scanner awaiting assignment">
                    <flux:icon.lock-closed class="size-5 text-[var(--admin-text-subtle)]" />
                    <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Gratis scanner</p>
                    <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Awaiting department terminal assignment.</p>
                </div>
            @endif

            <a data-role-action="session-scanner" href="{{ route('scholarship.attendance.terminal') }}" wire:navigate aria-label="Open scholarship session scanner" class="group rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] p-4 transition hover:border-[var(--admin-link)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]">
                <div class="flex items-start justify-between gap-3"><flux:icon.calendar-days class="size-5 text-[var(--admin-link)]" /><flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:text-[var(--admin-link)]" /></div>
                <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Session scanner</p>
                <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Scan assigned Caregroup or Fellowship sessions.</p>
            </a>

            <a data-role-action="duty-schedules" href="{{ route('duty-schedules') }}" wire:navigate aria-label="Open duty schedules" class="group rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] p-4 transition hover:border-[var(--admin-link)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]">
                <div class="flex items-start justify-between gap-3"><flux:icon.calendar class="size-5 text-[var(--admin-link)]" /><flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:text-[var(--admin-link)]" /></div>
                <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Duty schedules</p>
                <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">See scheduled scholars and assigned shifts.</p>
            </a>

            <a data-role-action="attendance" href="{{ route('employee.attendance') }}" wire:navigate aria-label="Open my attendance" class="group rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] p-4 transition hover:border-[var(--admin-link)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]">
                <div class="flex items-start justify-between gap-3"><flux:icon.clipboard-document-list class="size-5 text-[var(--admin-link)]" /><flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:text-[var(--admin-link)]" /></div>
                <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">My attendance</p>
                <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Review your own recorded attendance.</p>
            </a>
        </div>

        <p class="text-xs text-[var(--admin-text-muted)]" role="note">Completed Gratis hours come from verified scans. A planned duty schedule never credits hours by itself.</p>
    </section>

    <flux:card class="dash-card dash-pad !p-0">
        <div class="dash-card-head dash-card-head-compact">
            <div>
                <flux:heading level="2" size="lg" class="dash-card-title">Today Status</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">The current operator shift and scanner state.</flux:subheading>
            </div>
            <flux:badge class="grc-tag grc-status-badge {{ $statusClass }}" size="sm">{{ $shiftStatus }}</flux:badge>
        </div>
        <p class="px-4 py-3 text-sm text-[var(--admin-text-muted)]">
            @if ($lastScanAt)
                Last scan: {{ $lastScanAt }}
            @else
                No scan activity yet for today.
            @endif
        </p>
    </flux:card>

    <div class="dash-stats">
        @foreach ([
            ['label' => 'Scans Today', 'value' => $todayScanCount, 'caption' => 'All scanner events', 'accent' => '#3b82f6', 'badge' => 'Today', 'badgeClass' => 'dash-badge-maroon'],
            ['label' => 'Unique Scanned', 'value' => $todayUniqueScanned, 'caption' => 'Distinct people served', 'accent' => '#10b981', 'badge' => 'People', 'badgeClass' => 'dash-badge-green'],
            ['label' => 'Completed', 'value' => $todayCompletedScans, 'caption' => 'Sessions with time out', 'accent' => '#8b5cf6', 'badge' => 'Closed', 'badgeClass' => 'dash-badge-maroon'],
            ['label' => 'Open Sessions', 'value' => $todayOpenScans, 'caption' => 'Sessions still active', 'accent' => '#f59e0b', 'badge' => 'Monitor', 'badgeClass' => 'dash-badge-amber'],
        ] as $stat)
            <flux:card class="dash-stat !p-0" wire:key="employee-stat-{{ $stat['label'] }}">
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
        <flux:card class="dash-card !p-0">
            <header class="dash-card-head">
                <div>
                    <flux:heading level="2" size="lg" class="dash-card-title">Terminal Readiness</flux:heading>
                    <flux:subheading size="sm" class="admin-user-meta">Access and context required for scanning.</flux:subheading>
                </div>
                <flux:icon.shield-check class="size-4 text-[var(--admin-link)]" />
            </header>
            <div class="divide-y divide-[var(--admin-border-subtle)]">
                @foreach ([
                    ['label' => 'Terminal Access', 'value' => $hasTerminalAccess ? 'Ready' : 'Not granted', 'ready' => $hasTerminalAccess],
                    ['label' => 'Logs Access', 'value' => $canViewAttendanceLogs ? 'Ready' : 'Not granted', 'ready' => $canViewAttendanceLogs],
                    ['label' => 'Active Term', 'value' => $activeTermLabel ?? 'No active term', 'ready' => filled($activeTermLabel)],
                    ['label' => 'Last Scan Summary', 'value' => $lastScanSummary ?? 'No recent scan', 'ready' => filled($lastScanSummary)],
                ] as $readiness)
                    <div class="flex items-center justify-between gap-4 px-4 py-3">
                        <span class="text-sm text-[var(--admin-text-muted)]">{{ $readiness['label'] }}</span>
                        <span class="text-right text-sm font-semibold {{ $readiness['ready'] ? 'text-emerald-400' : 'text-rose-400' }}">{{ $readiness['value'] }}</span>
                    </div>
                @endforeach
            </div>
        </flux:card>

        <flux:card class="dash-card dash-pad !p-0">
            <div class="dash-card-head dash-card-head-compact">
                <div>
                    <flux:heading level="2" size="lg" class="dash-card-title">Alerts & Exceptions</flux:heading>
                    <flux:subheading size="sm" class="admin-user-meta">Items that may need operator attention.</flux:subheading>
                </div>
                <flux:icon.bell-alert class="size-4 text-amber-400" />
            </div>

            <div class="mt-4 space-y-2">
                <div class="dash-queue-item"><span class="admin-user-meta">Late detections today</span><flux:badge class="grc-tag dash-badge {{ $lateBadgeClass }}" size="sm">{{ $todayLateDetections }}</flux:badge></div>
                <div class="dash-queue-item"><span class="admin-user-meta">Absent tags today</span><flux:badge class="grc-tag dash-badge {{ $todayAbsentDetections > 0 ? 'dash-badge-red' : 'dash-badge-green' }}" size="sm">{{ $todayAbsentDetections }}</flux:badge></div>
                <div class="dash-queue-item"><span class="admin-user-meta">Unresolved sessions</span><flux:badge class="grc-tag dash-badge {{ $alertBadgeClass }}" size="sm">{{ $unresolvedPreviousSessions }}</flux:badge></div>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-2">
                <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-3 text-center">
                    <p class="text-[10px] uppercase tracking-[0.14em] text-[var(--admin-text-subtle)]">7-Day Volume</p>
                    <p class="mt-1 text-lg font-semibold text-[var(--admin-text)]">{{ number_format($weekScanCount) }}</p>
                </div>
                <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface-muted)] p-3 text-center">
                    <p class="text-[10px] uppercase tracking-[0.14em] text-[var(--admin-text-subtle)]">30-Day Volume</p>
                    <p class="mt-1 text-lg font-semibold text-[var(--admin-text)]">{{ number_format($monthScanCount) }}</p>
                </div>
            </div>
        </flux:card>
    </div>

    <flux:card class="dash-card admin-table-panel !p-0">
        <header class="dash-card-head">
            <div>
                <flux:heading level="2" size="lg" class="dash-card-title">Recent Scan Activity</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Latest scans recorded by your operator account.</flux:subheading>
            </div>
            <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live</span>
        </header>

        <div class="divide-y divide-[var(--admin-border-subtle)] md:hidden">
            @forelse ($recentScans as $scan)
                @php
                    $scanStatus = strtolower((string) $scan['status']);
                    $scanStatusClass = str_contains($scanStatus, 'late') || str_contains($scanStatus, 'absent') ? 'dash-badge-red' : 'dash-badge-green';
                @endphp
                <div wire:key="mobile-recent-scan-{{ $scan['id'] }}" class="space-y-1.5 px-4 py-3 text-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-[var(--admin-text)]">{{ $scan['name'] }}</p>
                            <p class="truncate text-xs text-[var(--admin-text-muted)]">{{ $scan['user_code'] }} · {{ $scan['department'] }}</p>
                        </div>
                        <flux:badge class="grc-tag dash-badge shrink-0 {{ $scan['action'] === 'TIME OUT' ? 'dash-badge-maroon' : 'dash-badge-green' }}" size="sm">{{ $scan['action'] }}</flux:badge>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs text-[var(--admin-text-muted)]">
                        <flux:badge class="grc-tag dash-badge {{ $scanStatusClass }}" size="sm">{{ \Illuminate\Support\Str::of($scan['status'])->replace('_', ' ')->headline() }}</flux:badge>
                        <span class="tabular-nums">{{ $scan['scanned_at'] }}</span>
                    </div>
                </div>
            @empty
                <x-attendance-empty-state icon="clipboard-document-list" title="No scan activity yet." />
            @endforelse
        </div>

        <div class="hidden overflow-x-auto md:block">
            <flux:table class="min-w-[760px] text-sm">
                <flux:table.columns>
                    <flux:table.column>Student ID</flux:table.column>
                    <flux:table.column>Name</flux:table.column>
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column>Action</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Scanned At</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($recentScans as $scan)
                        @php
                            $scanStatus = strtolower((string) $scan['status']);
                            $scanStatusClass = str_contains($scanStatus, 'late') || str_contains($scanStatus, 'absent') ? 'dash-badge-red' : 'dash-badge-green';
                        @endphp
                        <flux:table.row wire:key="recent-scan-{{ $scan['id'] }}">
                            <flux:table.cell><span class="admin-user-name">{{ $scan['user_code'] }}</span></flux:table.cell>
                            <flux:table.cell>{{ $scan['name'] }}</flux:table.cell>
                            <flux:table.cell>{{ $scan['department'] }}</flux:table.cell>
                            <flux:table.cell><flux:badge class="grc-tag dash-badge {{ $scan['action'] === 'TIME OUT' ? 'dash-badge-maroon' : 'dash-badge-green' }}" size="sm">{{ $scan['action'] }}</flux:badge></flux:table.cell>
                            <flux:table.cell><flux:badge class="grc-tag dash-badge {{ $scanStatusClass }}" size="sm">{{ \Illuminate\Support\Str::of($scan['status'])->replace('_', ' ')->headline() }}</flux:badge></flux:table.cell>
                            <flux:table.cell>{{ $scan['scanned_at'] }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="clipboard-document-list" title="No scan activity yet." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>
</div>
