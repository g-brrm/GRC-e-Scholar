<div
    x-data="{
        showPastorModal: $wire.entangle('showPastorModal'),
        showCaregroupModal: $wire.entangle('showCaregroupModal'),
        showPeopleModal: $wire.entangle('showPeopleModal'),
        showDetailsPanel: $wire.entangle('showDetailsPanel'),
    }"
    class="admin-page min-w-0"
>
    <x-admin-module-header
        title="Fellowship & Caregroup"
        icon="heart"
        description="Connect pastors, caregroups, cell leaders, and scholars under each fellowship."
        management-title="Attendance Records"
        management-description="Schedules, attendance verification, sessions, and scanners in one table."
    >
        @if (! $embedded)
            <x-slot:actions>
                @if (auth()->user()?->can('fellowship.schedules.manage') || auth()->user()?->can('fellowship.structure.manage'))
                    <flux:button type="button" size="sm" variant="primary" icon="plus" wire:click="$dispatch('attendance-review-open-schedule')">Add Schedule</flux:button>
                @endif
                @can('scholarship.attendance.sessions.manage')
                    <flux:button type="button" size="sm" variant="primary" icon="plus" wire:click="$dispatch('attendance-review-open-session')">Add session</flux:button>
                @endcan
                @can('scholarship.scanners.manage')
                    <flux:button type="button" size="sm" variant="filled" icon="plus" wire:click="$dispatch('attendance-review-open-scanner')">Add scanner</flux:button>
                @endcan
                @if (auth()->user()?->can('fellowship.attendance.manage') || auth()->user()?->can('requirements.verify.group') || auth()->user()?->can('requirements.verify.pastoral'))
                    <flux:button
                        type="button"
                        size="sm"
                        variant="filled"
                        icon="check-circle"
                        x-on:click="document.getElementById('attendance-records')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                        wire:click="$dispatch('attendance-review-context', { context: 'fellowship' })"
                    >Fellowship Attendance</flux:button>
                @endif
                @can('caregroup.attendance.verify')
                    <flux:button
                        type="button"
                        size="sm"
                        variant="filled"
                        icon="check-circle"
                        x-on:click="document.getElementById('attendance-records')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                        wire:click="$dispatch('attendance-review-context', { context: 'caregroup' })"
                    >Caregroup Attendance</flux:button>
                @endcan
            </x-slot:actions>
        @endif
    </x-admin-module-header>

    <div id="attendance-records" class="scroll-mt-24">
        @if (auth()->user()?->can('fellowship.schedules.manage') || auth()->user()?->can('fellowship.attendance.manage') || auth()->user()?->can('requirements.verify.group') || auth()->user()?->can('requirements.verify.pastoral') || auth()->user()?->can('caregroup.attendance.verify') || auth()->user()?->can('scholarship.attendance.sessions.manage') || auth()->user()?->can('scholarship.scanners.manage'))
            <livewire:attendance-review-table wire:key="inline-attendance-review-table" />
        @endif
    </div>

    <div x-show="showDetailsPanel" x-cloak x-on:keydown.escape.window="showDetailsPanel = false" class="fixed inset-0 z-40 flex justify-end bg-black/60" role="dialog" aria-modal="true" aria-label="Fellowship activity details">
        <button type="button" class="absolute inset-0 cursor-default" aria-label="Close activity details" wire:click="closeDetailsPanel"></button>
        <aside class="relative flex h-full w-full max-w-2xl flex-col overflow-y-auto border-l border-zinc-700 bg-zinc-950 text-zinc-100 shadow-2xl" x-on:click.stop>
            @if ($selectedFellowship)
                <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-zinc-800 bg-zinc-950/95 px-5 py-5 backdrop-blur sm:px-7">
                    <div class="min-w-0">
                        <h2 class="text-xl font-semibold">{{ $selectedFellowship->title }}</h2>
                        <p class="mt-1 text-sm text-zinc-400">
                            {{ $selectedFellowship->scheduled_date?->format('M d, Y') ?? 'No date' }}
                            · {{ $selectedFellowship->start_time?->format('h:i A') ?? '—' }}–{{ $selectedFellowship->end_time?->format('h:i A') ?? '—' }}
                        </p>
                        <p class="mt-1 text-sm text-zinc-400">
                            {{ $selectedFellowship->location ?: 'No location' }}
                            · {{ $selectedFellowship->academicTerm?->label ?? 'No academic term' }}
                        </p>
                    </div>
                    <flux:button type="button" size="sm" variant="outline" wire:click="closeDetailsPanel">Close</flux:button>
                </div>

                <div class="space-y-7 px-5 py-6 sm:px-7">
                    <section>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="font-semibold">Fellowship leaders</h3>
                                <p class="mt-1 text-sm text-zinc-400">{{ $selectedFellowship->pastors_count }} assigned pastors</p>
                            </div>
                            @can('fellowship.structure.manage')
                                <flux:button type="button" size="sm" variant="outline" wire:click="openPastorModal">Manage leaders</flux:button>
                            @endcan
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @forelse ($selectedFellowship->pastors as $pastor)
                                <span class="rounded-full border border-zinc-700 px-3 py-1 text-sm">{{ $pastor->name }}</span>
                            @empty
                                <p class="text-sm text-zinc-400">No pastors assigned yet.</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="border-t border-zinc-800 pt-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="font-semibold">Caregroups <span class="font-normal text-zinc-400">({{ $selectedFellowship->caregroups_count }})</span></h3>
                                <p class="mt-1 text-sm text-zinc-400">Cell leaders and scholars assigned to this fellowship.</p>
                            </div>
                            @can('fellowship.structure.manage')
                                <flux:button type="button" size="sm" variant="primary" wire:click="openCreateCaregroup">Add caregroup</flux:button>
                            @endcan
                        </div>

                        @if ($selectedFellowship->caregroups->isEmpty())
                            <div class="mt-4 rounded-xl border border-dashed border-zinc-700 px-4 py-6 text-center">
                                <p class="font-medium">No caregroups yet</p>
                                <p class="mt-1 text-sm text-zinc-400">Add a caregroup to assign its cell leaders and scholars.</p>
                            </div>
                        @else
                            <ul class="mt-3 divide-y divide-zinc-800">
                                @foreach ($selectedFellowship->caregroups as $caregroup)
                                    <li wire:key="caregroup-row-{{ $caregroup->id }}" class="flex flex-wrap items-center justify-between gap-3 py-4">
                                        <div class="min-w-0 flex-1">
                                            <p class="font-medium">{{ $caregroup->name }}</p>
                                            <p class="mt-1 text-sm text-zinc-400">
                                                {{ $caregroup->leaders_count }} cell leaders · {{ $caregroup->students_count }} scholars
                                            </p>
                                            @if ($caregroup->leaders->isNotEmpty())
                                                <p class="mt-1 truncate text-xs text-zinc-500">{{ $caregroup->leaders->pluck('name')->join(', ') }}</p>
                                            @endif
                                        </div>
                                        @can('fellowship.structure.manage')
                                            <div class="flex items-center gap-2">
                                                <flux:button type="button" size="xs" variant="outline" wire:click="openPeopleModal({{ $caregroup->id }})">Manage people</flux:button>
                                                <flux:dropdown position="bottom">
                                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" aria-label="Caregroup actions" />
                                                    <flux:menu>
                                                        <flux:menu.item wire:click="openEditCaregroup({{ $caregroup->id }})" icon="pencil-square">Edit name</flux:menu.item>
                                                        <flux:menu.item wire:click="deleteCaregroup({{ $caregroup->id }})" wire:confirm="Delete this caregroup and its assignments?" icon="trash" variant="danger">Delete</flux:menu.item>
                                                    </flux:menu>
                                                </flux:dropdown>
                                            </div>
                                        @endcan
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    <section class="border-t border-zinc-800 pt-6">
                        <h3 class="font-semibold">Attendance</h3>
                        <p class="mt-1 text-sm text-zinc-400">{{ $selectedFellowship->attended_count }} present out of {{ $selectedFellowship->attendances_count }} recorded.</p>
                    </section>
                </div>
            @else
                <p class="m-auto px-6 text-center text-sm text-zinc-400">This activity is no longer available.</p>
            @endif
        </aside>
    </div>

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
                    <div class="sm:col-span-2">
                        <label for="caregroupPeopleSearch" class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Search leaders and scholars</label>
                        <input id="caregroupPeopleSearch" type="search" wire:model.live.debounce.300ms="peopleSearch" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="Name or account ID">
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Type at least two characters. Search results are limited to 50 accounts per role.</p>
                    </div>
                    <div>
                        <h4 class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Cell Leaders</h4>
                        <div class="mt-2 max-h-64 space-y-2 overflow-y-auto">
                            @forelse ($leaders as $leader)
                                <label wire:key="leader-option-{{ $leader->id }}" class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-800">
                                    <input type="checkbox" value="{{ $leader->id }}" wire:model="selectedLeaderIds" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500">
                                    <span class="text-zinc-900 dark:text-zinc-100">{{ $leader->name }}<span class="ml-2 text-xs text-zinc-500">{{ $leader->user_code ?: 'No account ID' }}</span></span>
                                </label>
                            @empty
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ mb_strlen(trim($peopleSearch)) < 2 ? 'Search to find cell leaders.' : 'No matching cell leaders found.' }}</p>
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
                                    <span class="text-zinc-900 dark:text-zinc-100">{{ $student->name }}<span class="ml-2 text-xs text-zinc-500">{{ $student->user_code ?: 'No account ID' }}</span></span>
                                </label>
                            @empty
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ mb_strlen(trim($peopleSearch)) < 2 ? 'Search to find scholars.' : 'No matching scholars found.' }}</p>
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
