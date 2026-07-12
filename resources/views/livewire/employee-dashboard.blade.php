@php
    $statusClass = match ($shiftStatus) {
        'On duty' => 'grc-status-active',
        'Completed' => 'grc-status-neutral',
        default => 'grc-status-inactive',
    };

    $lateBadgeClass = $todayLateDetections > 0 ? 'grc-status-inactive' : 'grc-status-active';
    $alertBadgeClass = $unresolvedPreviousSessions > 0 ? 'grc-status-inactive' : 'grc-status-active';
@endphp

<div class="space-y-6" wire:poll.visible.60s="refreshDashboard">
    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Employee Dashboard</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Scanner operations summary, terminal readiness, and live activity.</p>
        </div>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Today Status</p>
                <h2 class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ $shiftStatus }}</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                    @if ($lastScanAt)
                        Last scan: {{ $lastScanAt }}
                    @else
                        No scan activity yet for today.
                    @endif
                </p>
            </div>
            <span class="grc-status-badge {{ $statusClass }}">
                {{ $shiftStatus }}
            </span>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-4">
            <article class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Scans Today</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($todayScanCount) }}</p>
            </article>
            <article class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Unique Scanned</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($todayUniqueScanned) }}</p>
            </article>
            <article class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Completed</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($todayCompletedScans) }}</p>
            </article>
            <article class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Open Sessions</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($todayOpenScans) }}</p>
            </article>
        </div>
    </section>

    <div class="grid gap-4 lg:grid-cols-3">
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 lg:col-span-2">
            <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Terminal Readiness</h3>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                    <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Terminal Access</p>
                    <p class="mt-1 text-sm font-semibold {{ $hasTerminalAccess ? 'text-emerald-500' : 'text-rose-500' }}">
                        {{ $hasTerminalAccess ? 'Ready' : 'Not granted' }}
                    </p>
                </div>
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                    <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Logs Access</p>
                    <p class="mt-1 text-sm font-semibold {{ $canViewAttendanceLogs ? 'text-emerald-500' : 'text-rose-500' }}">
                        {{ $canViewAttendanceLogs ? 'Ready' : 'Not granted' }}
                    </p>
                </div>
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                    <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Active Term</p>
                    <p class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $activeTermLabel ?? 'No active term' }}</p>
                </div>
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                    <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Last Scan Summary</p>
                    <p class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $lastScanSummary ?? 'No recent scan' }}</p>
                </div>
            </div>
        </article>

        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Alerts & Exceptions</h3>
            <div class="mt-3 space-y-3">
                <div class="flex items-center justify-between rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                    <span class="text-sm text-zinc-600 dark:text-zinc-300">Late detections today</span>
                    <span class="grc-status-badge {{ $lateBadgeClass }}">{{ $todayLateDetections }}</span>
                </div>
                <div class="flex items-center justify-between rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                    <span class="text-sm text-zinc-600 dark:text-zinc-300">Absent tags today</span>
                    <span class="grc-status-badge {{ $todayAbsentDetections > 0 ? 'grc-status-inactive' : 'grc-status-active' }}">{{ $todayAbsentDetections }}</span>
                </div>
                <div class="flex items-center justify-between rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                    <span class="text-sm text-zinc-600 dark:text-zinc-300">Unresolved sessions</span>
                    <span class="grc-status-badge {{ $alertBadgeClass }}">{{ $unresolvedPreviousSessions }}</span>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-center dark:border-zinc-700 dark:bg-zinc-950">
                        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">7-Day Volume</p>
                        <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($weekScanCount) }}</p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-center dark:border-zinc-700 dark:bg-zinc-950">
                        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">30-Day Volume</p>
                        <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($monthScanCount) }}</p>
                    </div>
                </div>
            </div>
        </article>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Recent Scan Activity</h3>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Latest scans recorded by your operator account.</p>
        </header>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">User Code</th>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">Department</th>
                        <th class="px-4 py-3 text-left">Action</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Scanned At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($recentScans as $scan)
                        @php
                            $scanStatus = strtolower((string) $scan['status']);
                            $scanStatusClass = str_contains($scanStatus, 'late') || str_contains($scanStatus, 'absent')
                                ? 'grc-status-inactive'
                                : 'grc-status-active';
                        @endphp
                        <tr wire:key="recent-scan-{{ $scan['id'] }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $scan['user_code'] }}</td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $scan['name'] }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $scan['department'] }}</td>
                            <td class="px-4 py-3">
                                <span class="grc-status-badge {{ $scan['action'] === 'TIME OUT' ? 'grc-status-neutral' : 'grc-status-active' }}">
                                    {{ $scan['action'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="grc-status-badge {{ $scanStatusClass }}">
                                    {{ \Illuminate\Support\Str::of($scan['status'])->replace('_', ' ')->headline() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $scan['scanned_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No scan activity yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
