<div
    x-data="{
        showModal: $wire.entangle('showModal'),
        showDeleteModal: $wire.entangle('showDeleteModal'),
        showAttendanceModal: $wire.entangle('showAttendanceModal'),
    }"
    class="admin-page"
>
    @unless ($embedded)
        <div class="flex items-center gap-2 text-sm text-zinc-400">
            <span>Fellowship Schedules</span>
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
            <span class="text-zinc-900 dark:text-zinc-100">List</span>
        </div>

        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ auth()->user()?->hasRole('superadmin') ? 'Fellowship' : 'Fellowship Schedules' }}</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Manage fellowship schedules and attendance records.</p>
            </div>
        </div>
    @endunless

    <div class="admin-card admin-table-panel mt-4">
        <div class="space-y-4 border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <flux:heading size="lg">Activities</flux:heading>
                    <flux:subheading>Fellowship schedules, their caregroups, and attendance in one list.</flux:subheading>
                </div>
                @if ($canManageSchedules)
                    <flux:button type="button" size="sm" variant="primary" icon="plus" x-on:click="showModal = true" wire:click="openCreateModal">Add Schedule</flux:button>
                @endif
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(13rem,1.5fr)_repeat(4,minmax(9rem,1fr))]">
                <flux:input type="search" wire:model.live.debounce.300ms="search" label="Search activities" placeholder="Title or location" aria-label="Search activities by title or location" />
                <flux:select wire:model.live="academicTermFilter" label="Academic term" aria-label="Filter activities by academic term">
                    <option value="">All academic terms</option>
                    @foreach ($academicTerms as $term)
                        <option value="{{ $term->id }}">{{ $term->label }}</option>
                    @endforeach
                </flux:select>
                <flux:input type="date" wire:model.live="dateFrom" label="Start date" aria-label="Filter activities from this date" />
                <flux:input type="date" wire:model.live="dateTo" label="End date" aria-label="Filter activities through this date" />
                <flux:select wire:model.live="attendanceFilter" label="Attendance records" aria-label="Filter activities by attendance records">
                    <option value="all">All activity records</option>
                    <option value="recorded">Has attendance records</option>
                    <option value="no-records">No attendance records</option>
                </flux:select>
            </div>
            @error('dateFrom') <flux:error name="dateFrom" /> @enderror
            @error('dateTo') <flux:error name="dateTo" /> @enderror
            @if (filled($search) || filled($academicTermFilter) || filled($dateFrom) || filled($dateTo) || $attendanceFilter !== 'all')
                <div class="flex justify-end">
                    <flux:button type="button" size="sm" variant="ghost" wire:click="clearFilters">Clear filters</flux:button>
                </div>
            @endif
        </div>
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-[920px] text-sm">
                <flux:table.columns>
                    <flux:table.column>Activity</flux:table.column>
                    <flux:table.column>Date &amp; time</flux:table.column>
                    <flux:table.column>Location</flux:table.column>
                    <flux:table.column>Pastors</flux:table.column>
                    <flux:table.column>Caregroups</flux:table.column>
                    <flux:table.column>Present / recorded</flux:table.column>
                    @if ($canManageSchedules)
                        <flux:table.column>Actions</flux:table.column>
                    @endif
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($schedules as $schedule)
                        <flux:table.row wire:key="schedule-row-{{ $schedule->id }}">
                            <flux:table.cell>
                                <button
                                    type="button"
                                    wire:click="openScheduleDetails({{ $schedule->id }})"
                                    class="text-left font-semibold text-zinc-900 hover:text-sky-600 focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-500 dark:text-zinc-100 dark:hover:text-sky-300"
                                >{{ $schedule->title }}</button>
                                <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $schedule->academicTerm?->label ?? 'No academic term' }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <div>{{ $schedule->scheduled_date?->format('M d, Y') ?? 'No date' }}</div>
                                <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $schedule->start_time?->format('h:i A') ?? '—' }}–{{ $schedule->end_time?->format('h:i A') ?? '—' }}</div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $schedule->location ?: 'No location' }}</flux:table.cell>
                            <flux:table.cell>{{ $schedule->pastors_count }}</flux:table.cell>
                            <flux:table.cell>{{ $schedule->caregroups_count }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <span class="grc-tag grc-status-badge {{ $schedule->attended_count > 0 ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    {{ $schedule->attended_count }}/{{ $schedule->attendances_count }}
                                </span>
                            </flux:table.cell>
                            @if ($canManageSchedules)
                                <flux:table.cell data-col="actions">
                                    <flux:dropdown position="bottom">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            <flux:menu.item x-on:click="showModal = true" wire:click="openEditModal({{ $schedule->id }})" icon="pencil-square">Edit schedule</flux:menu.item>
                                            <flux:menu.item x-on:click="showDeleteModal = true" wire:click="confirmDelete({{ $schedule->id }})" icon="trash" variant="danger">Delete schedule</flux:menu.item>
                                            <flux:menu.item x-on:click="showAttendanceModal = true" wire:click="openAttendanceModal({{ $schedule->id }})" icon="check-circle">View attendance</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            @endif
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="{{ $canManageSchedules ? 7 : 6 }}" class="py-0">
                                <x-attendance-empty-state icon="calendar-days" title="No activities match these filters." />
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

                                <span>Update Schedule</span>
                            @else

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
                                    <flux:table.cell colspan="3" class="py-0">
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
    <flux:modal :closable="false" wire:model.self="showSupportingModuleModal" class="grc-modal-shell w-[95vw] max-w-7xl">
        @if ($showSupportingModuleModal)
            <div class="max-h-[82vh] overflow-y-auto">
                <div class="mb-4 flex justify-end">
                    <flux:button type="button" size="sm" variant="ghost" wire:click="closeSupportingModule">Close</flux:button>
                </div>
                @if ($activeSupportingModule === 'groups')
                    @livewire('fellowship-caregroup', ['embedded' => true], key('fellowship-groups-inline'))
                @elseif ($activeSupportingModule === 'fellowship-attendance')
                    <livewire:review-queues.fellowship-attendance-queue :key="'fellowship-attendance-inline'" />
                @elseif ($activeSupportingModule === 'caregroup-attendance')
                    <livewire:review-queues.caregroup-attendance-queue :key="'caregroup-attendance-inline'" />
                @endif
            </div>
        @endif
    </flux:modal>
</div>
