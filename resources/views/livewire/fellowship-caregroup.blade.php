<div
    x-data="{
        showPastorModal: $wire.entangle('showPastorModal'),
        showCaregroupModal: $wire.entangle('showCaregroupModal'),
        showPeopleModal: $wire.entangle('showPeopleModal'),
    }"
    class="admin-page"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Scholarship Operations</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Fellowship & Caregroup</span>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Fellowship & Caregroup</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Connect pastors, caregroups, cell leaders, and scholars under each fellowship.</p>
        </div>
        <a href="{{ route('admin.fellowship-schedules') }}" wire:navigate>
            <flux:button type="button" size="sm" variant="outline" icon="calendar-days">Manage Fellowships</flux:button>
        </a>
    </div>

    @if ($schedules->isEmpty())
        <div class="admin-card mt-4">
            <x-attendance-empty-state icon="calendar-days" title="Create a fellowship schedule first." />
        </div>
    @else
        <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(18rem,22rem)_minmax(0,1fr)]">
            <section class="admin-card">
                <div class="flex items-center justify-between gap-3 border-b border-zinc-200 pb-3 dark:border-zinc-800">
                    <div>
                        <h2 class="font-semibold text-zinc-900 dark:text-zinc-100">Fellowships</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Choose the fellowship to configure.</p>
                    </div>
                    <span class="grc-tag grc-status-badge grc-status-active">{{ $schedules->count() }}</span>
                </div>

                <div class="mt-3 space-y-2">
                    @foreach ($schedules as $schedule)
                        <button
                            type="button"
                            wire:click="selectFellowship({{ $schedule->id }})"
                            wire:key="fellowship-option-{{ $schedule->id }}"
                            class="w-full rounded-xl border p-3 text-left transition {{ $selectedFellowshipId === $schedule->id ? 'border-sky-500 bg-sky-50 dark:border-sky-400 dark:bg-sky-950/40' : 'border-zinc-200 hover:border-sky-300 dark:border-zinc-800 dark:hover:border-sky-700' }}"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</span>
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $schedule->scheduled_date?->format('M d') }}</span>
                            </div>
                            <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                <span>{{ $schedule->location ?: 'No location' }}</span>
                                <span>{{ $schedule->pastors_count }} pastors</span>
                                <span>{{ $schedule->caregroups_count }} caregroups</span>
                            </div>
                        </button>
                    @endforeach
                </div>
            </section>

            <section class="space-y-4">
                @if ($selectedFellowship)
                    <div class="admin-card">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-sky-600 dark:text-sky-400">Selected fellowship</p>
                                <h2 class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $selectedFellowship->title }}</h2>
                                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $selectedFellowship->scheduled_date?->format('M d, Y') }}
                                    · {{ $selectedFellowship->location ?: 'No location' }}
                                </p>
                            </div>
                            <flux:button type="button" size="sm" variant="outline" icon="user-plus" wire:click="openPastorModal">Assign Pastors</flux:button>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @forelse ($selectedFellowship->pastors as $pastor)
                                <span class="grc-tag">{{ $pastor->name }}</span>
                            @empty
                                <span class="text-sm text-zinc-500 dark:text-zinc-400">No pastors assigned yet.</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="admin-card admin-table-panel">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <div>
                                <h2 class="font-semibold text-zinc-900 dark:text-zinc-100">Caregroups</h2>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">After fellowship, scholars are grouped here.</p>
                            </div>
                            <flux:button type="button" size="sm" variant="primary" icon="plus" wire:click="openCreateCaregroup">Add Caregroup</flux:button>
                        </div>

                        <div class="overflow-x-auto scrollbar-hide">
                            <flux:table class="min-w-full text-sm">
                                <flux:table.columns>
                                    <flux:table.column>Caregroup</flux:table.column>
                                    <flux:table.column>Cell Leaders</flux:table.column>
                                    <flux:table.column>Scholars</flux:table.column>
                                    <flux:table.column>Actions</flux:table.column>
                                </flux:table.columns>
                                <flux:table.rows>
                                    @forelse ($selectedFellowship->caregroups as $caregroup)
                                        <flux:table.row wire:key="caregroup-row-{{ $caregroup->id }}">
                                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $caregroup->name }}</flux:table.cell>
                                            <flux:table.cell>
                                                @if ($caregroup->leaders->isNotEmpty())
                                                    {{ $caregroup->leaders->pluck('name')->join(', ') }}
                                                @else
                                                    <span class="text-zinc-400">None assigned</span>
                                                @endif
                                            </flux:table.cell>
                                            <flux:table.cell>
                                                <span class="grc-tag grc-status-badge {{ $caregroup->students_count > 0 ? 'grc-status-active' : 'grc-status-inactive' }}">
                                                    {{ $caregroup->students_count }}
                                                </span>
                                            </flux:table.cell>
                                            <flux:table.cell data-col="actions">
                                                <flux:dropdown position="bottom">
                                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                                    <flux:menu>
                                                        <flux:menu.item wire:click="openPeopleModal({{ $caregroup->id }})" icon="users">Assign People</flux:menu.item>
                                                        <flux:menu.item wire:click="openEditCaregroup({{ $caregroup->id }})" icon="pencil-square">Edit Name</flux:menu.item>
                                                        <flux:menu.item wire:click="deleteCaregroup({{ $caregroup->id }})" wire:confirm="Delete this caregroup and its assignments?" icon="trash" variant="danger">Delete</flux:menu.item>
                                                    </flux:menu>
                                                </flux:dropdown>
                                            </flux:table.cell>
                                        </flux:table.row>
                                    @empty
                                        <flux:table.row>
                                            <flux:table.cell colspan="4" class="py-0">
                                                <x-attendance-empty-state icon="heart" title="No caregroups configured for this fellowship." />
                                            </flux:table.cell>
                                        </flux:table.row>
                                    @endforelse
                                </flux:table.rows>
                            </flux:table>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    @endif

    <div x-show="showPastorModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-lg">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Assign Pastors</h3>
                </div>
                <div class="max-h-96 space-y-2 overflow-y-auto px-5 py-4 sm:px-6">
                    @forelse ($pastors as $pastor)
                        <label wire:key="pastor-option-{{ $pastor->id }}" class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-800">
                            <input type="checkbox" value="{{ $pastor->id }}" wire:model="selectedPastorIds" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-zinc-900 dark:text-zinc-100">{{ $pastor->name }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">No pastor accounts found.</p>
                    @endforelse
                    @error('selectedPastorIds') <p class="text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
                <div class="grc-modal-footer">
                    <flux:button type="button" variant="ghost" wire:click="closePastorModal">Cancel</flux:button>
                    <flux:button type="button" variant="primary" wire:click="savePastors">Save Pastors</flux:button>
                </div>
            </div>
        </div>
    </div>

    <div x-show="showCaregroupModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-lg">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $editingCaregroupId ? 'Edit Caregroup' : 'Add Caregroup' }}</h3>
                </div>
                <form wire:submit="saveCaregroup" class="space-y-4 px-5 py-4 sm:px-6">
                    <div>
                        <label for="caregroupName" class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Caregroup name</label>
                        <input id="caregroupName" type="text" maxlength="255" wire:model="caregroupName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="e.g. Caregroup Alpha">
                        @error('caregroupName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="ghost" wire:click="closeCaregroupModal">Cancel</flux:button>
                        <flux:button type="submit" variant="primary">{{ $editingCaregroupId ? 'Update Caregroup' : 'Create Caregroup' }}</flux:button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div x-show="showPeopleModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-3xl">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Assign Caregroup People</h3>
                </div>
                <div class="grid gap-5 px-5 py-4 sm:grid-cols-2 sm:px-6">
                    <div>
                        <h4 class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Cell Leaders</h4>
                        <div class="mt-2 max-h-64 space-y-2 overflow-y-auto">
                            @forelse ($leaders as $leader)
                                <label wire:key="leader-option-{{ $leader->id }}" class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-800">
                                    <input type="checkbox" value="{{ $leader->id }}" wire:model="selectedLeaderIds" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500">
                                    <span class="text-zinc-900 dark:text-zinc-100">{{ $leader->name }}</span>
                                </label>
                            @empty
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">No cell group leaders found.</p>
                            @endforelse
                        </div>
                        @error('selectedLeaderIds') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <h4 class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Scholars</h4>
                        <div class="mt-2 max-h-64 space-y-2 overflow-y-auto">
                            @forelse ($students as $student)
                                <label wire:key="student-option-{{ $student->id }}" class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-800">
                                    <input type="checkbox" value="{{ $student->id }}" wire:model="selectedStudentIds" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500">
                                    <span class="text-zinc-900 dark:text-zinc-100">{{ $student->name }}</span>
                                </label>
                            @empty
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">No scholar accounts found.</p>
                            @endforelse
                        </div>
                        @error('selectedStudentIds') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grc-modal-footer">
                    <flux:button type="button" variant="ghost" wire:click="closePeopleModal">Cancel</flux:button>
                    <flux:button type="button" variant="primary" wire:click="savePeople">Save Assignments</flux:button>
                </div>
            </div>
        </div>
    </div>
</div>
