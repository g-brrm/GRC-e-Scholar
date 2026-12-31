<div class="admin-page min-w-0 space-y-5">
    <x-admin-module-header
        title="Fellowship Schedules"
        icon="calendar-days"
        :description="$churchLabel.' · '.$activeTermLabel.' · Manage your upcoming and past fellowship sessions.'"
    >
        <x-slot:actions>
            <flux:button type="button" variant="primary" size="sm" icon="plus" wire:click="openCreate">
                New Schedule
            </flux:button>
            <flux:button :href="route('pastor.fellowship')" variant="filled" size="sm" icon="heart" wire:navigate>
                Verification
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    @if ($flashMessage)
        <flux:callout variant="success" icon="check-circle">
            {{ $flashMessage }}
        </flux:callout>
    @endif

    @if ($showForm)
        <section class="admin-card admin-card-pad space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                    {{ $editingId !== null ? 'Edit Fellowship Schedule' : 'Create Fellowship Schedule' }}
                </h2>
                <flux:button type="button" variant="ghost" size="xs" wire:click="closeForm">Close</flux:button>
            </div>

            <form wire:submit="save" class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <flux:input wire:model="title" label="Title *" placeholder="e.g. Youth Fellowship Night" size="sm" />
                        <flux:error name="title" />
                    </div>
                    <div>
                        <flux:input type="date" wire:model="scheduledDate" label="Date *" size="sm" />
                        <flux:error name="scheduledDate" />
                    </div>
                    <div>
                        <flux:input wire:model="location" label="Location *" placeholder="e.g. Main Hall" size="sm" />
                        <flux:error name="location" />
                    </div>
                    <div>
                        <flux:input type="time" wire:model="startTime" label="Start Time *" size="sm" />
                        <flux:error name="startTime" />
                    </div>
                    <div>
                        <flux:input type="time" wire:model="endTime" label="End Time *" size="sm" />
                        <flux:error name="endTime" />
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" size="sm" wire:click="closeForm">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" size="sm" wire:loading.attr="disabled" wire:target="save">
                        {{ $editingId !== null ? 'Save Changes' : 'Create Schedule' }}
                    </flux:button>
                </div>
            </form>
        </section>
    @endif

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($schedules as $schedule)
            @php
                $dateStr = $schedule->scheduled_date?->format('Y-m-d');
                $statusLabel = $dateStr === $today ? 'Today' : ($dateStr !== null && $dateStr > $today ? 'Upcoming' : 'Past');
                $statusClass = $dateStr === $today
                    ? 'text-emerald-600 dark:text-emerald-400'
                    : ($dateStr !== null && $dateStr > $today ? 'text-sky-600 dark:text-sky-400' : 'text-zinc-500 dark:text-zinc-400');
            @endphp
            <article wire:key="pastor-schedule-{{ $schedule->id }}" class="admin-card admin-card-pad flex flex-col justify-between gap-3">
                <div class="space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</h2>
                        <span class="shrink-0 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
                    </div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $schedule->scheduled_date?->format('M d, Y') ?? 'TBA' }}
                        @if ($schedule->start_time && $schedule->end_time)
                            · {{ $schedule->start_time->format('g:i A') }} – {{ $schedule->end_time->format('g:i A') }}
                        @endif
                    </div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $schedule->location ?: 'No location' }}@if ($schedule->church) · {{ $schedule->church }}@endif
                        · {{ $schedule->attendances_count }} scanned
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    <a href="{{ route('scholarship.attendance.terminal') }}" wire:navigate class="text-xs font-semibold text-red-600 dark:text-red-400">
                        Open Scanner &rsaquo;
                    </a>
                    <flux:button type="button" variant="ghost" size="xs" wire:click="openEdit({{ $schedule->id }})">
                        Edit
                    </flux:button>
                </div>
            </article>
        @empty
            <div class="admin-card admin-card-pad md:col-span-2 py-10 text-center text-xs text-zinc-500 dark:text-zinc-400">
                No fellowship schedules yet for this term. Tap <strong>New Schedule</strong> to add one.
            </div>
        @endforelse
    </div>

    @if ($schedules->hasPages())
        <div>{{ $schedules->links() }}</div>
    @endif
</div>
