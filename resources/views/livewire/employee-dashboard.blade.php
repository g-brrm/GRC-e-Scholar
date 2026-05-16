@php
    $timezone = $this->displayTimezone();
    $statusLabel = trim((string) ($todayLog?->status ?? ''));

    if ($statusLabel === '') {
        $statusLabel = match (true) {
            (bool) $todayLog?->time_out => 'Completed',
            (bool) $todayLog?->time_in => 'In Progress',
            default => 'No attendance yet',
        };
    }

    $statusKey = \Illuminate\Support\Str::of($statusLabel)->lower()->toString();
    $statusClass = match (true) {
        \Illuminate\Support\Str::contains($statusKey, ['absent', 'invalid', 'missing', 'no time']) => 'grc-status-inactive',
        \Illuminate\Support\Str::contains($statusKey, ['late', 'undertime']) => 'grc-status-inactive',
        \Illuminate\Support\Str::contains($statusKey, ['progress']) => 'grc-status-neutral',
        default => 'grc-status-active',
    };

    $todayDuration = '--';
    if ($todayLog?->time_in && $todayLog?->time_out) {
        $minutes = $todayLog->time_in->diffInMinutes($todayLog->time_out);
        $todayDuration = sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
    } elseif ($todayLog?->time_in) {
        $todayDuration = 'In progress';
    }

    $latestTimestamp = $latestLog?->time_out ?? $latestLog?->time_in;
@endphp

<div class="space-y-6" wire:poll.visible.120s="refreshDashboard">
    <div>
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Employee Dashboard</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Attendance summary and latest activity.</p>
        </div>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Today Status</p>
                <h2 class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ $statusLabel }}</h2>
            </div>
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
                {{ $statusLabel }}
            </span>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            <article class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Time In</p>
                <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-zinc-100">
                    {{ $todayLog?->time_in?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '--:--:--' }}
                </p>
            </article>
            <article class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Time Out</p>
                <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-zinc-100">
                    {{ $todayLog?->time_out?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '--:--:--' }}
                </p>
            </article>
            <article class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Today Duration</p>
                <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $todayDuration }}</p>
            </article>
        </div>
    </section>

    <div class="grid gap-4 md:grid-cols-2">
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Total Attendance Days</p>
            <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-zinc-100">{{ number_format($totalAttendanceDays) }}</p>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Latest Activity</p>
            <p class="mt-2 text-lg font-semibold text-zinc-900 dark:text-zinc-100">
                {{ $latestLog?->log_date?->format('M d, Y') ?? 'No logs yet' }}
            </p>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ $latestTimestamp?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '--:--:--' }}
            </p>
        </article>
    </div>
</div>
