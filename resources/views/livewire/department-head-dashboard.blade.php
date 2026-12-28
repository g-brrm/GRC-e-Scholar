@php
    $scheduledToday = (int) ($todayStats['scheduled'] ?? 0);
    $timedInToday = (int) ($todayStats['timed_in'] ?? 0);
    $pendingToday = (int) ($todayStats['pending'] ?? 0);
    $todayPct = $scheduledToday > 0 ? min(100, (int) round(($timedInToday / $scheduledToday) * 100)) : 0;
    $heroStatusLabel = $scheduledToday === 0
        ? 'No duty today'
        : ($pendingToday === 0 ? 'All present' : 'On track');
    $heroHeadline = $scheduledToday === 0
        ? 'No scholars scheduled today'
        : sprintf('%d of %d %s timed in', $timedInToday, $scheduledToday, $scheduledToday === 1 ? 'scholar' : 'scholars');
@endphp

<div class="admin-page min-w-0">
    {{-- Desktop header --}}
    <div class="hidden lg:block">
        <x-admin-module-header
            title="Department Duty Dashboard"
            icon="home"
            :description="$hasDepartment ? $departmentName.' · '.$todayDateLabel.' · '.$activeTermLabel : 'No department assigned yet.'"
        >
            <x-slot:actions>
                <flux:button
                    :href="route('attendance-terminal')"
                    variant="primary"
                    size="sm"
                    icon="qr-code"
                    wire:navigate
                >
                    Open Scan Terminal
                </flux:button>
                <flux:button
                    :href="route('duty-schedules')"
                    variant="filled"
                    size="sm"
                    icon="calendar-days"
                    wire:navigate
                >
                    Gratis Duty
                </flux:button>
                <flux:button
                    :href="route('attendance-logs')"
                    variant="filled"
                    size="sm"
                    icon="clipboard-document-list"
                    wire:navigate
                >
                    Duty Logs
                </flux:button>
            </x-slot:actions>
        </x-admin-module-header>
    </div>

    @if (! $hasDepartment)
        <section class="admin-card admin-card-pad mt-4" role="alert">
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400">
                    <flux:icon name="exclamation-triangle" class="size-5" />
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">No department assigned</h2>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                        Your account is not linked to a department yet, so no duty schedules or scholar logs are shown. Ask an administrator to assign your department.
                    </p>
                </div>
            </div>
        </section>
    @else
        {{-- Mobile Student-style dashboard --}}
        <div class="space-y-4 lg:hidden" data-mobile-dept-head-dashboard>
            <div class="space-y-2.5 rounded-2xl p-4 text-white" style="background: linear-gradient(135deg, #AB0A0A 0%, #7f0707 100%);">
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate text-xs font-medium text-red-100">{{ $departmentName }}</span>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold" style="background-color: rgba(255, 255, 255, 0.2);">{{ $heroStatusLabel }}</span>
                </div>
                <div class="text-lg font-bold leading-snug">{{ $heroHeadline }}</div>
                <div class="h-2 w-full overflow-hidden rounded-full" style="background-color: rgba(0, 0, 0, 0.28);">
                    <div class="h-full rounded-full" style="background-color: #ffffff; width: {{ $todayPct }}%"></div>
                </div>
                <div class="flex items-center justify-between text-xs text-red-100">
                    <span>Today: {{ $todayPct }}% present</span>
                    <span>{{ $pendingToday }} pending / late</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('attendance-terminal') }}" wire:navigate class="rounded-2xl border border-zinc-200 bg-white p-3.5 text-left transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">Quick Action</div>
                    <div class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Open Scanner</div>
                    <div class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">Ready to scan</div>
                </a>
                <a href="{{ route('duty-schedules') }}" wire:navigate class="rounded-2xl border border-zinc-200 bg-white p-3.5 text-left transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">Duty Roster</div>
                    <div class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Gratis Duty</div>
                    <div class="mt-1 text-xs text-amber-600 dark:text-amber-400">{{ $scheduledToday }} scheduled today</div>
                </a>
            </div>

            <section class="admin-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">On Duty Today</h2>
                    <a href="{{ route('duty-schedules') }}" wire:navigate class="text-xs font-semibold text-red-600 dark:text-red-400">See all &rsaquo;</a>
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($todayShifts as $shift)
                        @php
                            $dotClass = match ($shift['status_tone']) {
                                'emerald' => 'bg-emerald-500',
                                'sky' => 'bg-sky-500',
                                'rose' => 'bg-rose-500',
                                default => 'bg-zinc-400 dark:bg-zinc-600',
                            };
                            $textClass = match ($shift['status_tone']) {
                                'emerald' => 'text-emerald-600 dark:text-emerald-400',
                                'sky' => 'text-sky-600 dark:text-sky-400',
                                'rose' => 'text-rose-600 dark:text-rose-400',
                                default => 'text-zinc-500 dark:text-zinc-400',
                            };
                        @endphp
                        <a href="{{ route('attendance-logs') }}" wire:navigate wire:key="mobile-today-shift-{{ $shift['id'] }}" class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="size-2 shrink-0 rounded-full {{ $dotClass }}"></span>
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $shift['student_name'] }}</div>
                                    <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $shift['window'] }}</div>
                                </div>
                            </div>
                            <span class="shrink-0 text-xs font-medium {{ $textClass }}">{{ $shift['status_label'] }}</span>
                        </a>
                    @empty
                        <div class="px-4 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            No duty shifts scheduled for today.
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="admin-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Hours Progress</h2>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $requiredHours }} hrs required</span>
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($scholarProgress->take(5) as $scholar)
                        <div wire:key="mobile-progress-{{ $scholar['student_id'] }}" class="px-4 py-3">
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $scholar['student_name'] }}</span>
                                <span class="shrink-0 text-zinc-500 dark:text-zinc-400">{{ rtrim(rtrim(number_format($scholar['rendered'], 2, '.', ''), '0'), '.') }} / {{ $scholar['required'] }} hrs</span>
                            </div>
                            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                <div class="h-full rounded-full {{ $scholar['is_complete'] ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $scholar['percent'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            No scholars have duty schedules assigned this term.
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="admin-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Upcoming Shifts</h2>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Next 7 days</span>
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($upcomingShifts->take(5) as $shift)
                        <div wire:key="mobile-upcoming-{{ $shift['id'] }}" class="px-4 py-3">
                            <div class="flex items-baseline justify-between gap-2 text-sm">
                                <span class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $shift['student_name'] }}</span>
                                <span class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $shift['date'] }}</span>
                            </div>
                            <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $shift['window'] }}</div>
                        </div>
                    @empty
                        <div class="px-4 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            No upcoming shifts in the next 7 days.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Desktop dashboard --}}
        <div class="hidden lg:block">
            <x-admin-stat-strip
                label="Today's duty summary"
                key-prefix="dept-head-stat"
                :stats="[
                    ['label' => 'Scheduled Today', 'value' => $todayStats['scheduled'], 'icon' => 'calendar-days', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                    ['label' => 'Timed In Today', 'value' => $todayStats['timed_in'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                    ['label' => 'Pending / Late', 'value' => $todayStats['pending'], 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
                ]"
            />

            <div class="mt-4 grid gap-4 xl:grid-cols-3">
                <section class="admin-card min-w-0 xl:col-span-2" aria-labelledby="on-duty-today-heading">
                    <div class="flex items-center justify-between gap-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                        <div>
                            <h2 id="on-duty-today-heading" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">On Duty Today</h2>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Scholars scheduled in {{ $departmentName }} today.</p>
                        </div>
                        <flux:button :href="route('attendance-terminal')" variant="ghost" size="xs" icon="qr-code" wire:navigate>Scan</flux:button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                            <thead class="bg-zinc-50 text-left text-xs font-medium uppercase tracking-wide text-zinc-500 dark:bg-zinc-900/60 dark:text-zinc-400">
                                <tr>
                                    <th class="px-5 py-3">Scholar</th>
                                    <th class="px-4 py-3">Shift</th>
                                    <th class="px-4 py-3">Time In / Out</th>
                                    <th class="px-5 py-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                                @forelse ($todayShifts as $shift)
                                    @php
                                        $badgeClasses = match ($shift['status_tone']) {
                                            'emerald' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
                                            'sky' => 'bg-sky-500/15 text-sky-700 dark:text-sky-300',
                                            'rose' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                                            default => 'bg-zinc-500/15 text-zinc-700 dark:text-zinc-300',
                                        };
                                    @endphp
                                    <tr wire:key="today-shift-{{ $shift['id'] }}">
                                        <td class="px-5 py-3">
                                            <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $shift['student_name'] }}</div>
                                            <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $shift['student_code'] }}</div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-zinc-700 dark:text-zinc-300">{{ $shift['window'] }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap text-zinc-700 dark:text-zinc-300">
                                            {{ $shift['time_in'] }} / {{ $shift['time_out'] }}
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClasses }}">
                                                {{ $shift['status_label'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                            No duty shifts scheduled for today.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="admin-card min-w-0" aria-labelledby="upcoming-shifts-heading">
                    <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                        <h2 id="upcoming-shifts-heading" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Upcoming Shifts</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Next 7 days in {{ $departmentName }}.</p>
                    </div>
                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($upcomingShifts as $shift)
                            <li wire:key="upcoming-shift-{{ $shift['id'] }}" class="px-5 py-3">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-medium text-sm text-zinc-900 dark:text-zinc-100">{{ $shift['student_name'] }}</span>
                                    <span class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $shift['date'] }}</span>
                                </div>
                                <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $shift['window'] }} · {{ $shift['student_code'] }}
                                </div>
                            </li>
                        @empty
                            <li class="px-5 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No upcoming shifts in the next 7 days.
                            </li>
                        @endforelse
                    </ul>
                </section>
            </div>

            <section class="admin-card mt-4 min-w-0" aria-labelledby="hours-progress-heading">
                <div class="flex items-center justify-between gap-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                    <div>
                        <h2 id="hours-progress-heading" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Duty Scholar Hours Progress</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Lowest completion shown first ({{ $requiredHours }} hrs required this term).</p>
                    </div>
                    <flux:button :href="route('duty-schedules')" variant="ghost" size="xs" wire:navigate>Manage schedules</flux:button>
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($scholarProgress as $scholar)
                        <div wire:key="progress-{{ $scholar['student_id'] }}" class="px-5 py-3.5">
                            <div class="flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $scholar['student_name'] }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $scholar['student_code'] }}</div>
                                </div>
                                <div class="shrink-0 text-right text-xs font-medium text-zinc-700 dark:text-zinc-300">
                                    {{ rtrim(rtrim(number_format($scholar['rendered'], 2, '.', ''), '0'), '.') }} / {{ $scholar['required'] }} hrs ({{ $scholar['percent'] }}%)
                                </div>
                            </div>
                            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                <div
                                    class="h-full rounded-full {{ $scholar['is_complete'] ? 'bg-emerald-500' : 'bg-amber-500' }}"
                                    style="width: {{ $scholar['percent'] }}%"
                                ></div>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            No scholars have duty schedules assigned to {{ $departmentName }} for this term.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</div>
