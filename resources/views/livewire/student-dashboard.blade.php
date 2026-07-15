@php use App\Enums\StudentStatus; @endphp

<div>
    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Student</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Dashboard</span>
    </div>

    <div class="mt-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Student Dashboard</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Your compliance summary for {{ $currentTermLabel ?? 'Current Term' }}</p>
    </div>

    {{-- Compliance Status Cards --}}
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {{-- Gratis Hours Card --}}
        <flux:card class="p-5">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.clock class="size-5 text-zinc-500 dark:text-zinc-400" />
                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Gratis Hours</span>
                </div>
                <flux:badge :color="StudentStatus::fromOrDefault($gratisStatus ?? 'not_started')->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($gratisStatus ?? 'not_started')->label() }}</flux:badge>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalGratisHours ?? 0 }}</span>
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">/ 60 hrs required</span>
                </div>
                <div class="mt-2 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="h-2 rounded-full {{ StudentStatus::fromOrDefault($gratisStatus ?? 'not_started')->progressColor() }}" style="width: {{ min(100, (($totalGratisHours ?? 0) / $gratisRequiredHours) * 100) }}%"></div>
                </div>
            </div>
        </flux:card>

        {{-- Fellowship Attendance Card --}}
        <flux:card class="p-5">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.user-group class="size-5 text-zinc-500 dark:text-zinc-400" />
                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Fellowship</span>
                </div>
                <flux:badge :color="StudentStatus::fromOrDefault($fellowshipStatus ?? 'not_started')->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($fellowshipStatus ?? 'not_started')->label() }}</flux:badge>
            </div>
            <div class="mt-4">
                @php $fellowshipPct = ($totalFellowshipEvents ?? 0) > 0 ? (($fellowshipAttended ?? 0) / ($totalFellowshipEvents ?? 1)) * 100 : 0; @endphp
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $fellowshipAttended ?? 0 }}/{{ $totalFellowshipEvents ?? 0 }}</span>
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ number_format($fellowshipPct, 0) }}% attended</span>
                </div>
                <div class="mt-2 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="h-2 rounded-full {{ StudentStatus::fromOrDefault($fellowshipStatus ?? 'not_started')->progressColor() }}" style="width: {{ min(100, $fellowshipPct) }}%"></div>
                </div>
            </div>
        </flux:card>

        {{-- Caregroup Attendance Card --}}
        <flux:card class="p-5">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.heart class="size-5 text-zinc-500 dark:text-zinc-400" />
                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Caregroup</span>
                </div>
                <flux:badge :color="StudentStatus::fromOrDefault($caregroupStatus ?? 'not_started')->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($caregroupStatus ?? 'not_started')->label() }}</flux:badge>
            </div>
            <div class="mt-4">
                @php $caregroupPct = ($totalCaregroupMeetings ?? 0) > 0 ? (($caregroupAttended ?? 0) / ($totalCaregroupMeetings ?? 1)) * 100 : 0; @endphp
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $caregroupAttended ?? 0 }}/{{ $totalCaregroupMeetings ?? 0 }}</span>
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ number_format($caregroupPct, 0) }}% attended</span>
                </div>
                <div class="mt-2 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="h-2 rounded-full {{ StudentStatus::fromOrDefault($caregroupStatus ?? 'not_started')->progressColor() }}" style="width: {{ min(100, $caregroupPct) }}%"></div>
                </div>
            </div>
        </flux:card>

        {{-- Devotion Notebook Card --}}
        <flux:card class="p-5">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.book-open class="size-5 text-zinc-500 dark:text-zinc-400" />
                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Devotion Notebook</span>
                </div>
                <flux:badge :color="StudentStatus::fromOrDefault($devotionStatus ?? 'not_started')->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($devotionStatus ?? 'not_started')->label() }}</flux:badge>
            </div>
            <div class="mt-4">
                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $devotionStatusDescription ?? 'No submission yet.' }}</p>
            </div>
        </flux:card>

        {{-- Grade Slip Card --}}
        <flux:card class="p-5">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.academic-cap class="size-5 text-zinc-500 dark:text-zinc-400" />
                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Grade Slip</span>
                </div>
                <flux:badge :color="StudentStatus::fromOrDefault($gradeSlipStatus ?? 'not_started')->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($gradeSlipStatus ?? 'not_started')->label() }}</flux:badge>
            </div>
            <div class="mt-4">
                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $gradeSlipStatusDescription ?? 'No submission yet.' }}</p>
            </div>
        </flux:card>
    </div>

    {{-- Upcoming Fellowship Schedules --}}
    <div class="mt-8">
        <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Upcoming Fellowship Schedules</h2>
        <div class="mt-3 space-y-2">
            @forelse (($upcomingFellowshipSchedules ?? []) as $schedule)
                <flux:card class="flex items-center justify-between p-4">
                    <div class="flex items-center gap-3">
                        <flux:icon.calendar class="size-5 text-zinc-500 dark:text-zinc-400" />
                        <div>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ \Carbon\Carbon::parse($schedule->scheduled_date)->format('M d, Y') }}
                                @if ($schedule->start_time) &bull; {{ \Carbon\Carbon::parse($schedule->start_time)->format('g:i A') }} @endif
                                @if ($schedule->location) &bull; {{ $schedule->location }} @endif
                            </p>
                        </div>
                    </div>
                </flux:card>
            @empty
                <p class="text-sm text-zinc-500 dark:text-zinc-400">No upcoming fellowship schedules.</p>
            @endforelse
        </div>
    </div>

    {{-- Renewal Eligibility --}}
    <div x-cloak x-show="$wire.isEligibleForRenewal" class="mt-8">
        <flux:card class="border-teal-500/30 bg-teal-500/5 p-5 dark:border-teal-400/20 dark:bg-teal-400/5">
            <div class="flex items-center gap-3">
                <flux:icon.sparkles class="size-6 text-teal-600 dark:text-teal-400" />
                <div>
                    <h3 class="text-base font-bold text-teal-800 dark:text-teal-200">You are eligible for renewal!</h3>
                    <p class="mt-1 text-sm text-teal-600 dark:text-teal-300">All requirements are satisfied. You may now submit your renewal application.</p>
                </div>
            </div>
            <div class="mt-4">
                <flux:button variant="primary" href="{{ route('student.renewal') }}" wire:navigate>
                    Proceed to Renewal
                </flux:button>
            </div>
        </flux:card>
    </div>
</div>
