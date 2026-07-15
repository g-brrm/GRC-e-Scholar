<div
    x-data="{
        showModal: $wire.entangle('showModal'),
        showDeleteModal: $wire.entangle('showDeleteModal'),
        showAttendanceModal: $wire.entangle('showAttendanceModal'),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
    }"
    class="space-y-6"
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
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400"
            x-on:click="showModal = true; closeOpenActionMenus()"
            wire:click="openCreateModal"
        >
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" />
            </svg>
            Add Schedule
        </button>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Schedules</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">All fellowship schedule records.</p>
        </header>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Title</th>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Time</th>
                        <th class="px-4 py-3 text-left">Location</th>
                        <th class="px-4 py-3 text-left">Attendance</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($schedules as $schedule)
                        <tr wire:key="schedule-row-{{ $schedule->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-zinc-500 dark:text-zinc-400">{{ $schedule->scheduled_date?->format('M d, Y') ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-zinc-500 dark:text-zinc-400">
                                {{ $schedule->start_time?->format('h:i A') ?? '-' }} - {{ $schedule->end_time?->format('h:i A') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $schedule->location }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-zinc-500 dark:text-zinc-400">
                                <span class="grc-status-badge {{ $schedule->attended_count > 0 ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    {{ $schedule->attended_count }}/{{ $schedule->attendances_count }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <details class="table-action-dropdown" name="schedule-actions">
                                    <summary class="table-action-trigger">
                                        <span>Actions</span>
                                        <svg class="table-action-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </summary>
                                    <div class="table-action-menu">
                                        <button
                                            type="button"
                                            class="table-action-item table-action-item-info"
                                            x-on:click="showModal = true; closeOpenActionMenus()"
                                            wire:click="openEditModal({{ $schedule->id }})"
                                        >
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            class="table-action-item table-action-item-danger"
                                            x-on:click="showDeleteModal = true; closeOpenActionMenus()"
                                            wire:click="confirmDelete({{ $schedule->id }})"
                                        >
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Delete
                                        </button>
                                        <button
                                            type="button"
                                            class="table-action-item table-action-item-success"
                                            x-on:click="showAttendanceModal = true; closeOpenActionMenus()"
                                            wire:click="openAttendanceModal({{ $schedule->id }})"
                                        >
                                            <svg class="table-action-item-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.53-9.47a.75.75 0 0 0-1.06-1.06L9 10.94 7.53 9.47a.75.75 0 1 0-1.06 1.06l2 2a.75.75 0 0 0 1.06 0l4-4Z" clip-rule="evenodd" />
                                            </svg>
                                            View Attendance
                                        </button>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No fellowship schedules found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $schedules->links() }}
        </div>
    </section>

    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-lg items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $isEditing ? 'Edit Schedule' : 'Create Schedule' }}</h3>
                    <button type="button" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showModal = false" wire:click="closeModal">&times;</button>
                </div>

                <form wire:submit.prevent="save" class="space-y-4 px-5 py-4 sm:px-6">
                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Title</label>
                        <input type="text" wire:model.defer="title" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="e.g. Weekly Fellowship">
                        @error('title') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Date</label>
                        <input type="date" wire:model.defer="scheduledDate" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        @error('scheduledDate') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Start Time</label>
                            <input type="time" wire:model.defer="startTime" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('startTime') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">End Time</label>
                            <input type="time" wire:model.defer="endTime" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('endTime') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Location</label>
                        <input type="text" wire:model.defer="location" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="e.g. Room 101">
                        @error('location') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-zinc-200 px-5 py-4 dark:border-zinc-700 sm:-mx-6 sm:px-6">
                        <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showModal = false" wire:click="closeModal">Cancel</button>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-400">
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
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
        <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Schedule</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this schedule? All associated attendance records will also be removed.</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteModal = false" wire:click="cancelDelete">Cancel</button>
                <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDelete">Delete</button>
            </div>
        </div>
    </div>

    <div x-show="showAttendanceModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-3xl items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Attendance Records</h3>
                    <button type="button" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showAttendanceModal = false" wire:click="closeAttendanceModal">&times;</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                            <tr>
                                <th class="px-4 py-3 text-left">Student Name</th>
                                <th class="px-4 py-3 text-center">Attended</th>
                                <th class="px-4 py-3 text-left">Verified</th>
                                <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @forelse ($attendanceRecords as $record)
                                <tr wire:key="attendance-row-{{ $record['user_id'] }}">
                                    <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $record['student_name'] }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <input
                                            type="checkbox"
                                            {{ $record['attended'] ? 'checked' : '' }}
                                            wire:click="toggleAttendance({{ $record['user_id'] }}, {{ $attendanceScheduleId }})"
                                            class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500"
                                        >
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($record['verified_by'])
                                            <span class="grc-status-badge grc-status-active">
                                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                                </svg>
                                                <span>Verified</span>
                                            </span>
                                        @else
                                            <span class="grc-status-badge grc-status-inactive">
                                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                                </svg>
                                                <span>Unverified</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($record['attended'] && ! $record['verified_by'] && $record['id'])
                                            <button
                                                type="button"
                                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                                                wire:click="markVerified({{ $record['id'] }})"
                                            >
                                                Verify
                                            </button>
                                        @else
                                            <span class="text-xs text-zinc-500 dark:text-zinc-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No students found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-end border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showAttendanceModal = false" wire:click="closeAttendanceModal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
