@php
    $verifiedPct = $totalAttendanceCount > 0 ? min(100, (int) round(($verifiedAttendanceCount / $totalAttendanceCount) * 100)) : 0;
    $nextFellowship = $upcomingSchedules->first();
    $heroStatusLabel = $totalAttendanceCount === 0
        ? ($nextFellowship ? 'Upcoming' : 'No records')
        : ($unverifiedAttendanceCount === 0 ? 'All caught up' : $unverifiedAttendanceCount.' pending');
    $heroHeadline = $totalAttendanceCount === 0
        ? ($nextFellowship ? $nextFellowship->title.' · '.($nextFellowship->scheduled_date?->format('M d') ?? 'TBA') : 'No fellowship attendances yet')
        : sprintf('%d of %d %s verified', $verifiedAttendanceCount, $totalAttendanceCount, $totalAttendanceCount === 1 ? 'attendance' : 'attendances');
    $leaderStatusNote = $returnedLeaderRequestsCount > 0
        ? $returnedLeaderRequestsCount.' returned'
        : ($pendingLeaderRequestsCount > 0 ? $pendingLeaderRequestsCount.' pending' : 'Manage list');
    $leaderNoteClass = $returnedLeaderRequestsCount > 0
        ? 'text-red-600 dark:text-red-400'
        : ($pendingLeaderRequestsCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-500 dark:text-zinc-400');
@endphp

<div class="admin-page min-w-0">
    {{-- Desktop header --}}
    <div class="hidden lg:block">
        <x-admin-module-header
            title="Pastor Home"
            icon="home"
            :description="$churchLabel.' · '.$activeTermLabel"
        >
            <x-slot:actions>
                <flux:button :href="route('scholarship.attendance.terminal')" variant="primary" size="sm" icon="qr-code" wire:navigate>
                    Open Scanner
                </flux:button>
                <flux:button :href="route('pastor.cell-leaders')" variant="outline" size="sm" icon="user-group" wire:navigate>
                    My Cell Leaders
                </flux:button>
            </x-slot:actions>
        </x-admin-module-header>
    </div>

    {{-- Mobile streamlined dashboard --}}
    <div class="space-y-4 lg:hidden" data-mobile-pastor-dashboard>
        <div class="space-y-3 rounded-2xl p-4 text-white" style="background: linear-gradient(135deg, #AB0A0A 0%, #7f0707 100%);">
            <div class="flex items-center justify-between gap-2">
                <span class="truncate text-xs font-medium text-red-100">{{ $churchLabel }}</span>
                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold" style="background-color: rgba(255, 255, 255, 0.2);">{{ $heroStatusLabel }}</span>
            </div>
            <div class="text-lg font-bold leading-snug">{{ $heroHeadline }}</div>
            @if ($totalAttendanceCount > 0)
                <div class="h-1.5 w-full overflow-hidden rounded-full" style="background-color: rgba(0, 0, 0, 0.28);">
                    <div class="h-full rounded-full" style="background-color: #ffffff; width: {{ $verifiedPct }}%"></div>
                </div>
            @endif
        </div>

        @if ($returnedLeaderRequestsCount > 0)
            <a href="{{ route('pastor.cell-leaders') }}" wire:navigate class="flex items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700 dark:border-red-900/60 dark:bg-red-950/50 dark:text-red-300">
                <span>{{ $returnedLeaderRequestsCount }} cell {{ $returnedLeaderRequestsCount === 1 ? 'leader' : 'leaders' }} returned — tap to fix</span>
                <span class="shrink-0 font-semibold">&rsaquo;</span>
            </a>
        @endif

        <div class="grid grid-cols-2 gap-3">
            <a href="{{ route('scholarship.attendance.terminal') }}" wire:navigate class="rounded-2xl border border-zinc-200 bg-white px-3.5 py-3 text-left transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Open Scanner</div>
                <div class="mt-0.5 text-xs text-emerald-600 dark:text-emerald-400">Ready to scan</div>
            </a>
            <a href="{{ route('pastor.cell-leaders') }}" wire:navigate class="rounded-2xl border border-zinc-200 bg-white px-3.5 py-3 text-left transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Cell Leaders</div>
                <div class="mt-0.5 text-xs {{ $leaderNoteClass }}">{{ $leaderStatusNote }}</div>
            </a>
        </div>

        <section class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-2.5 dark:border-zinc-800">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Upcoming Fellowships</h2>
                <a href="{{ route('pastor.schedules') }}" wire:navigate class="-my-3 -mr-2 inline-flex min-h-11 min-w-11 items-center justify-end px-2 text-xs font-semibold text-red-600 dark:text-red-400">All &rsaquo;</a>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($upcomingSchedules->take(3) as $schedule)
                    <a href="{{ route('pastor.schedules') }}" wire:navigate wire:key="mobile-schedule-{{ $schedule->id }}" class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <div class="min-w-0">
                            <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</div>
                            <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $schedule->scheduled_date?->format('M d') ?? 'TBA' }}@if ($schedule->location) · {{ $schedule->location }}@endif
                            </div>
                        </div>
                        <span class="shrink-0 text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $schedule->attendances_count }}</span>
                    </a>
                @empty
                    <div class="px-4 py-5 text-center text-xs text-zinc-500 dark:text-zinc-400">
                        No upcoming schedules.
                    </div>
                @endforelse
            </div>
        </section>

        <section class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-2.5 dark:border-zinc-800">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Pending Verification</h2>
                <a href="{{ route('pastor.fellowship') }}" wire:navigate class="-my-3 -mr-2 inline-flex min-h-11 min-w-11 items-center justify-end px-2 text-xs font-semibold text-red-600 dark:text-red-400">Review &rsaquo;</a>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($pendingAttendances->take(3) as $attendance)
                    <a href="{{ route('pastor.fellowship') }}" wire:navigate wire:key="mobile-pending-fellowship-{{ $attendance->id }}" class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <div class="min-w-0">
                            <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $attendance->user?->name ?? '—' }}</div>
                            <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $attendance->fellowshipSchedule?->title ?? 'Fellowship' }}</div>
                        </div>
                        <span class="shrink-0 text-xs font-medium text-amber-600 dark:text-amber-400">Verify &rsaquo;</span>
                    </a>
                @empty
                    <div class="px-4 py-5 text-center text-xs text-zinc-500 dark:text-zinc-400">
                        All caught up.
                    </div>
                @endforelse
            </div>
        </section>

        <section class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-2.5 dark:border-zinc-800">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Cell Leader Requests</h2>
                <a href="{{ route('pastor.cell-leaders') }}" wire:navigate class="-my-3 -mr-2 inline-flex min-h-11 min-w-11 items-center justify-end px-2 text-xs font-semibold text-red-600 dark:text-red-400">Manage &rsaquo;</a>
            </div>
            <a href="{{ route('pastor.cell-leaders') }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                <span class="font-medium text-zinc-900 dark:text-zinc-100">Requests status</span>
                <span class="shrink-0 text-xs font-semibold tabular-nums {{ $returnedLeaderRequestsCount > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-600 dark:text-zinc-300' }}">
                    {{ $pendingLeaderRequestsCount }} pending
                    @if ($returnedLeaderRequestsCount > 0)
                        · {{ $returnedLeaderRequestsCount }} returned
                    @endif
                </span>
            </a>
        </section>
    </div>

    {{-- Desktop summary --}}
    <div class="hidden space-y-5 lg:block">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="admin-card admin-card-pad">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Verified</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $verifiedAttendanceCount }} / {{ $totalAttendanceCount }}</div>
            </div>
            <div class="admin-card admin-card-pad">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Unverified</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $unverifiedAttendanceCount }}</div>
            </div>
            <div class="admin-card admin-card-pad">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Cell Leader Requests</div>
                <div class="mt-1 text-2xl font-bold tabular-nums {{ $returnedLeaderRequestsCount > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100' }}">
                    {{ $pendingLeaderRequestsCount }} pending
                    @if ($returnedLeaderRequestsCount > 0)
                        <span class="text-sm font-medium">· {{ $returnedLeaderRequestsCount }} returned</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="admin-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Upcoming Fellowships</h2>
                    <a href="{{ route('pastor.schedules') }}" wire:navigate class="text-xs font-semibold text-red-600 dark:text-red-400">Manage &rsaquo;</a>
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($upcomingSchedules as $schedule)
                        <a href="{{ route('pastor.schedules') }}" wire:navigate wire:key="desktop-schedule-{{ $schedule->id }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                            <div class="min-w-0">
                                <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</div>
                                <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $schedule->scheduled_date?->format('M d, Y') ?? 'TBA' }}@if ($schedule->location) · {{ $schedule->location }}@endif
                                </div>
                            </div>
                            <span class="shrink-0 text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $schedule->attendances_count }} scanned</span>
                        </a>
                    @empty
                        <div class="px-5 py-7 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            No upcoming schedules.
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="admin-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Pending Verification</h2>
                    <a href="{{ route('pastor.fellowship') }}" wire:navigate class="text-xs font-semibold text-red-600 dark:text-red-400">Review all &rsaquo;</a>
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($pendingAttendances as $attendance)
                        <a href="{{ route('pastor.fellowship') }}" wire:navigate wire:key="desktop-pending-fellowship-{{ $attendance->id }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                            <div class="min-w-0">
                                <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $attendance->user?->name ?? '—' }}</div>
                                <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $attendance->fellowshipSchedule?->title ?? 'Fellowship' }}</div>
                            </div>
                            <span class="shrink-0 text-xs font-medium text-amber-600 dark:text-amber-400">Verify &rsaquo;</span>
                        </a>
                    @empty
                        <div class="px-5 py-7 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            All caught up.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
