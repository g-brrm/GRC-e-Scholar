@php use App\Enums\StudentStatus; @endphp

<div class="admin-page">
    @if (! $embedded)
        {{-- Breadcrumb --}}
        <div class="hidden items-center gap-2 text-sm text-zinc-400 lg:flex">
            <span>Student</span>
            <flux:icon.chevron-right class="size-4" />
            <span class="text-zinc-900 dark:text-zinc-100">Fellowship Schedules</span>
        </div>

        <div class="lg:mt-4">
            <h2 class="text-xl font-bold tracking-tight text-zinc-900 dark:text-white lg:text-2xl">Fellowship Schedules</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
        </div>

        {{-- Progress Card --}}
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <flux:card class="p-6">
                <div class="flex items-center gap-2">
                    <flux:icon.calendar class="size-5 text-zinc-500 dark:text-zinc-400" />
                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Fellowship Attendance</span>
                    <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($fellowshipStatus)->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($fellowshipStatus)->label() }}</flux:badge>
                </div>

                <div class="mt-6">
                    <div class="flex items-baseline justify-between">
                        <span class="text-4xl font-bold text-zinc-900 dark:text-white">{{ $attended }}</span>
                        <span class="text-sm text-zinc-500 dark:text-zinc-400">/ 4 required</span>
                    </div>
                    <div class="mt-3 h-3 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                        <div
                            class="h-3 rounded-full {{ StudentStatus::fromOrDefault($fellowshipStatus)->progressColor() }}"
                            style="width: {{ min(100, (($attended ?? 0) / 4) * 100) }}%"
                        ></div>
                    </div>
                </div>
            </flux:card>
        </div>
    @else
        <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Fellowship Schedules</h3>
    @endif

    {{-- Schedule List --}}
    <div @class(['space-y-3', 'mt-6' => ! $embedded, 'mt-3' => $embedded])>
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
                @php
                    $attendance = $schedule->attendances->first();
                    $isPast = $schedule->scheduled_date->isPast();
                @endphp
                @if ($isPast && $attendance?->attended)
                    <flux:badge class="grc-tag" color="emerald" size="sm">Attended</flux:badge>
                @elseif ($isPast && !$attendance?->attended)
                    <flux:badge class="grc-tag" color="rose" size="sm">Missed</flux:badge>
                @else
                    <flux:badge class="grc-tag" color="zinc" size="sm">Upcoming</flux:badge>
                @endif
            </flux:card>
        @empty
            <flux:card class="p-6 text-center">
                <flux:icon.calendar class="mx-auto size-8 text-zinc-400 dark:text-zinc-500" />
                <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">No upcoming fellowship schedules at this time.</p>
            </flux:card>
        @endforelse
    </div>
</div>
