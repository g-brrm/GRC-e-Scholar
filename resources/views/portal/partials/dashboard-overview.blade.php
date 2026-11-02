@php
    $user = auth()->user();
    $firstName = $user?->first_name ?: $user?->name;

    $todayStatusLabel = trim((string) ($todayLog?->status ?? ''));
    if ($todayStatusLabel === '') {
        $todayStatusLabel = match (true) {
            (bool) $todayLog?->time_out => 'Complete',
            (bool) $todayLog?->time_in => 'In Progress',
            default => 'No attendance yet',
        };
    }

    $todayStatusKey = \Illuminate\Support\Str::of($todayStatusLabel)->lower()->toString();
    $todayStatusClass = match (true) {
        \Illuminate\Support\Str::contains($todayStatusKey, ['invalid', 'no work', 'missing', 'absent']) => 'bg-rose-100 text-rose-700 border-rose-200',
        \Illuminate\Support\Str::contains($todayStatusKey, ['late', 'undertime']) => 'bg-amber-100 text-amber-700 border-amber-200',
        \Illuminate\Support\Str::contains($todayStatusKey, ['progress']) => 'bg-blue-100 text-blue-700 border-blue-200',
        \Illuminate\Support\Str::contains($todayStatusKey, ['on-time', 'complete']) => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };

    $latestMoment = $latestLog?->time_out ?? $latestLog?->time_in;
    $latestDateLabel = $latestLog?->log_date?->format('M d, Y') ?? 'No logs yet';
    $latestTimeLabel = $latestMoment?->format('h:i A') ?? '--:--';

    $todayDurationLabel = '--';
    if ($todayLog?->time_in && $todayLog?->time_out) {
        $todayMinutes = (int) $todayLog->time_in->diffInMinutes($todayLog->time_out);
        $todayDurationLabel = sprintf('%dh %02dm', intdiv($todayMinutes, 60), $todayMinutes % 60);
    } elseif ($todayLog?->time_in) {
        $todayDurationLabel = 'In progress';
    }

    $momentumLabel = 'No logs yet';
    if ($latestLog?->log_date?->isToday()) {
        $momentumLabel = 'Active today';
    } elseif ($latestLog?->log_date?->isYesterday()) {
        $momentumLabel = 'Last record was yesterday';
    } elseif ($latestLog?->log_date) {
        $momentumLabel = 'Last record '.$latestLog->log_date->diffForHumans();
    }

    $qrRoute = route('profile.qr-code');
@endphp

<div class="space-y-6">
    <section
        class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-cyan-700 via-blue-700 to-indigo-700 p-6 shadow-xl shadow-indigo-900/30"
        style="background-image: linear-gradient(135deg, #0e7490 0%, #1d4ed8 56%, #4338ca 100%);"
    >
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute -left-10 top-8 h-36 w-36 rounded-full bg-cyan-300/20 blur-2xl"></div>
            <div class="absolute right-0 top-0 h-44 w-44 rounded-full bg-fuchsia-300/20 blur-2xl"></div>
        </div>

        <div class="relative">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                <div>
                    <h2 class="portal-title text-3xl font-semibold text-white">Hello, {{ $firstName }}</h2>
                    <p class="mt-1 max-w-2xl text-sm text-cyan-100">{{ $roleDescription }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="grc-tag inline-flex items-center rounded-full border border-white/40 bg-white/15 px-3 py-1 text-xs font-semibold text-white">
                        {{ now()->format('l, F d, Y') }}
                    </span>
                    <span class="grc-tag inline-flex items-center rounded-full border border-white/40 bg-white/15 px-3 py-1 text-xs font-semibold text-white">
                        {{ $momentumLabel }}
                    </span>
                    <span class="grc-tag inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $todayStatusClass }}">
                        {{ $todayStatusLabel }}
                    </span>
                    <a
                        href="{{ $qrRoute }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-full border border-white/40 bg-white/15 px-3 py-1 text-xs font-semibold text-white hover:bg-white/25"
                    >
                        <flux:icon.qr-code class="size-3.5" />
                        Open QR Pass
                    </a>
                </div>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-white/40 bg-white/10 p-4 backdrop-blur-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-cyan-100">Time In</p>
                    <p class="mt-1 text-2xl font-semibold text-white">{{ $todayLog?->time_in?->format('h:i A') ?? '--:--' }}</p>
                </div>
                <div class="rounded-xl border border-white/40 bg-white/10 p-4 backdrop-blur-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-cyan-100">Time Out</p>
                    <p class="mt-1 text-2xl font-semibold text-white">{{ $todayLog?->time_out?->format('h:i A') ?? '--:--' }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-4 md:grid-cols-3">
        <article class="rounded-2xl border border-cyan-100 bg-white p-6 shadow-lg shadow-cyan-900/5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Attendance Days</p>
            <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($totalAttendanceDays) }}</p>
            <p class="mt-1 text-sm text-slate-600">All recorded logs in your history.</p>
            <div class="mt-4 h-1.5 rounded-full bg-gradient-to-r from-cyan-500 to-blue-500"></div>
        </article>

        <article class="rounded-2xl border border-emerald-100 bg-white p-6 shadow-lg shadow-emerald-900/5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Today Duration</p>
            <p class="mt-2 text-3xl font-semibold text-slate-900">{{ $todayDurationLabel }}</p>
            <p class="mt-1 text-sm text-slate-600">Computed from today's in/out timestamps.</p>
            <div class="mt-4 h-1.5 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        </article>

        <article class="rounded-2xl border border-amber-100 bg-white p-6 shadow-lg shadow-amber-900/5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Latest Activity</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $latestDateLabel }}</p>
            <p class="text-sm text-slate-600">{{ $latestTimeLabel }}</p>
            <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $roleLabel }}</p>
            <div class="mt-4 h-1.5 rounded-full bg-gradient-to-r from-amber-500 to-orange-500"></div>
        </article>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-900/5">
        <div class="flex items-center justify-between gap-3">
            <h3 class="portal-title text-lg font-semibold text-slate-900">Today's Snapshot</h3>
            <p class="text-sm text-slate-500">{{ now()->format('h:i A') }} local time</p>
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Check-in</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ $todayLog?->time_in?->format('h:i:s A') ?? '--:--:--' }}</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Check-out</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ $todayLog?->time_out?->format('h:i:s A') ?? '--:--:--' }}</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Current Status</p>
                <span class="grc-tag mt-2 inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $todayStatusClass }}">
                    {{ $todayStatusLabel }}
                </span>
            </div>
        </div>
    </section>
</div>
