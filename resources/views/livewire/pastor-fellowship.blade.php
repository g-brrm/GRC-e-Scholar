<div class="admin-page min-w-0 space-y-5">
    <x-admin-module-header
        title="Fellowship Verification"
        icon="heart"
        :description="$churchLabel.' · '.$activeTermLabel.' · Verify student attendance for your fellowship sessions.'"
    >
        <x-slot:actions>
            <flux:button :href="route('scholarship.attendance.terminal')" variant="primary" size="sm" icon="qr-code" wire:navigate>
                Open Scanner
            </flux:button>
            <flux:button :href="route('pastor.schedules')" variant="filled" size="sm" icon="calendar-days" wire:navigate>
                Schedules
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    @if ($flashMessage)
        <flux:callout variant="success" icon="check-circle">
            {{ $flashMessage }}
        </flux:callout>
    @endif

    <div class="grid grid-cols-2 gap-3 lg:max-w-md">
        <div class="admin-card admin-card-pad">
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Pending</div>
            <div class="mt-1 text-2xl font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $pendingCount }}</div>
        </div>
        <div class="admin-card admin-card-pad">
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Verified</div>
            <div class="mt-1 text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $verifiedCount }}</div>
        </div>
    </div>

    <section class="admin-card overflow-hidden">
        <div class="grid gap-2.5 border-b border-zinc-200 p-4 sm:grid-cols-3 dark:border-zinc-800">
            <flux:input
                wire:model.live.debounce.300ms="search"
                type="search"
                size="sm"
                placeholder="Search scholar name or ID..."
            />
            <select
                wire:model.live="scheduleFilter"
                class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
            >
                <option value="all">All My Schedules</option>
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->id }}">
                        {{ $schedule->title }} ({{ $schedule->scheduled_date?->format('M d') ?? 'TBA' }})
                    </option>
                @endforeach
            </select>
            <select
                wire:model.live="statusFilter"
                class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
            >
                <option value="pending">Pending Only</option>
                <option value="verified">Verified</option>
                <option value="all">All Records</option>
            </select>
        </div>

        <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
            @forelse ($attendances as $attendance)
                @php
                    $isVerified = $attendance->verified_at !== null;
                @endphp
                <div wire:key="pastor-att-{{ $attendance->id }}" class="flex flex-col gap-3 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="size-2 shrink-0 rounded-full {{ $isVerified ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $attendance->user?->name ?? '—' }}
                                @if ($attendance->user?->user_code)
                                    <span class="font-normal text-xs text-zinc-500 dark:text-zinc-400">· {{ $attendance->user->user_code }}</span>
                                @endif
                            </div>
                            <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $attendance->fellowshipSchedule?->title ?? 'Fellowship' }} · {{ $attendance->fellowshipSchedule?->scheduled_date?->format('M d, Y') ?? 'TBA' }}
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2 sm:justify-end">
                        @if ($isVerified)
                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Verified</span>
                            <flux:button type="button" variant="ghost" size="xs" wire:click="undoVerify({{ $attendance->id }})">
                                Undo
                            </flux:button>
                        @else
                            <flux:button
                                type="button"
                                variant="primary"
                                size="xs"
                                wire:click="verify({{ $attendance->id }})"
                                wire:loading.attr="disabled"
                                wire:target="verify({{ $attendance->id }})"
                            >
                                Verify
                            </flux:button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-xs text-zinc-500 dark:text-zinc-400">
                    @if ($statusFilter === 'pending')
                        No pending fellowship attendance records to verify.
                    @else
                        No fellowship attendance records match this filter.
                    @endif
                </div>
            @endforelse
        </div>

        @if ($attendances->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $attendances->links() }}
            </div>
        @endif
    </section>
</div>
