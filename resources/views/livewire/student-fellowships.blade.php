<div>
    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Student</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Fellowship Schedules</span>
    </div>

    <div class="mt-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Fellowship Schedules</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
    </div>

    <div class="mt-6 space-y-3">
        @forelse ($schedules as $schedule)
            <flux:card class="flex items-center justify-between p-4">
                <div class="flex items-center gap-3">
                    <flux:icon.calendar class="size-5 text-zinc-500 dark:text-zinc-400" />
                    <div>
                        <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ \Carbon\Carbon::parse($schedule->scheduled_date)->format('M d, Y') }}
                            @if ($schedule->start_time)
                                &bull; {{ \Carbon\Carbon::parse($schedule->start_time)->format('g:i A') }}
                            @endif
                            @if ($schedule->location)
                                &bull; {{ $schedule->location }}
                            @endif
                        </p>
                    </div>
                </div>
            </flux:card>
        @empty
            <flux:card class="p-6 text-center">
                <flux:icon.calendar class="mx-auto size-8 text-zinc-400 dark:text-zinc-500" />
                <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">No upcoming fellowship schedules at this time.</p>
            </flux:card>
        @endforelse
    </div>
</div>
