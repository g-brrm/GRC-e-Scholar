<div
    x-data="{
        showModal: $wire.entangle('showModal'),
        showDeleteModal: $wire.entangle('showDeleteModal'),
        showAttendanceModal: $wire.entangle('showAttendanceModal'),
    }"
    class="admin-page"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Fellowship Schedules</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Fellowship Schedules</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Manage fellowship schedules and attendance records.</p>
        </div>
        <flux:button
            type="button"
            size="sm"
            variant="primary"
            icon="plus"
            x-on:click="showModal = true"
            wire:click="openCreateModal"
        >
            Add Schedule
        </flux:button>
    </div>

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>Title</flux:table.column>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Time</flux:table.column>
                        <flux:table.column>Location</flux:table.column>
                        <flux:table.column>Attendance</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($schedules as $schedule)
                        <flux:table.row wire:key="schedule-row-{{ $schedule->id }}">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $schedule->scheduled_date?->format('M d, Y') ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                {{ $schedule->start_time?->format('h:i A') ?? '-' }} - {{ $schedule->end_time?->format('h:i A') ?? '-' }}
                            </flux:table.cell>
                            <flux:table.cell>{{ $schedule->location }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <span class="grc-tag grc-status-badge {{ $schedule->attended_count > 0 ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    {{ $schedule->attended_count }}/{{ $schedule->attendances_count }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item
                                            x-on:click="showModal = true"
                                            wire:click="openEditModal({{ $schedule->id }})"
                                            icon="pencil-square"
                                        >Edit</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showDeleteModal = true"
                                            wire:click="confirmDelete({{ $schedule->id }})"
                                            icon="trash"
                                            variant="danger"
                                        >Delete</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showAttendanceModal = true"
                                            wire:click="openAttendanceModal({{ $schedule->id }})"
                                            icon="check-circle"
                                        >View Attendance</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="calendar-days" title="No fellowship schedules found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination
            :paginator="$schedules"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>

    <div x-show="showModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-lg">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $isEditing ? 'Edit Schedule' : 'Create Schedule' }}</h3>
                </div>

                <form wire:submit.prevent="save" class="space-y-4 px-5 py-4 sm:px-6">
                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Title</label>
                        <input type="text" required maxlength="255" wire:model.defer="title" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="e.g. Weekly Fellowship">
                        @error('title') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Date</label>
                        <input type="date" required wire:model.defer="scheduledDate" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        @error('scheduledDate') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Start Time</label>
                            <input type="time" required wire:model.defer="startTime" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('startTime') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">End Time</label>
                            <input type="time" required wire:model.defer="endTime" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('endTime') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Location</label>
                        <input type="text" required maxlength="255" wire:model.defer="location" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="e.g. Room 101">
                        @error('location') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="ghost" x-on:click="showModal = false" wire:click="closeModal">Cancel</flux:button>
                        <flux:button type="submit" variant="primary">
                            @if ($isEditing)
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20h9" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z" />
                                </svg>
                                <span>Update Schedule</span>
                            @else
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" />
                                </svg>
                                <span>Create Schedule</span>
                            @endif
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div x-show="showDeleteModal" x-cloak class="grc-modal-backdrop z-[60]">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Schedule</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this schedule? All associated attendance records will be removed. Remove its caregroups first to preserve the structure.</p>
            @error('delete') <p class="mt-2 text-sm text-rose-500">{{ $message }}</p> @enderror
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showDeleteModal = false" wire:click="cancelDelete">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDelete">
                    <span>Delete</span>
                </flux:button>
            </div>
        </div>
    </div>

    <div x-show="showAttendanceModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-3xl">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Attendance Records</h3>
                </div>

                <div class="admin-table-panel">
                    <div class="overflow-x-auto scrollbar-hide">
                        <flux:table class="min-w-full text-sm">
                        <flux:table.columns>
                                <flux:table.column>Student Name</flux:table.column>
                                <flux:table.column align="center">Attended</flux:table.column>
                                <flux:table.column>Verified</flux:table.column>
                                <flux:table.column>Actions</flux:table.column>
                            </flux:table.columns>
                        <flux:table.rows>
                            @forelse ($attendanceRecords as $record)
                                <flux:table.row wire:key="attendance-row-{{ $record['user_id'] }}">
                                    <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $record['student_name'] }}</flux:table.cell>
                                    <flux:table.cell align="center">
                                        <input
                                            type="checkbox"
                                            {{ $record['attended'] ? 'checked' : '' }}
                                            wire:click="toggleAttendance({{ $record['user_id'] }}, {{ $attendanceScheduleId }})"
                                            class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500"
                                        >
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        @if ($record['verified_by'])
                                            <span class="grc-tag grc-status-badge grc-status-active">
                                                Verified
                                            </span>
                                        @else
                                            <span class="grc-tag grc-status-badge grc-status-inactive">
                                                Unverified
                                            </span>
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="4" class="py-0">
                                        <x-attendance-empty-state icon="users" title="No students found." />
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                        </flux:table>
                    </div>
                </div>

                <div class="grc-modal-footer">
                    <flux:button type="button" variant="ghost" x-on:click="showAttendanceModal = false" wire:click="closeAttendanceModal">Close</flux:button>
                </div>
            </div>
        </div>
    </div>
</div>
