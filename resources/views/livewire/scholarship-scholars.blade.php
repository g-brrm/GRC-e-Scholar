<div
    x-data="{
        showEditModal: $wire.entangle('showEditModal'),
        showAttendanceOverrideModal: $wire.entangle('showAttendanceOverrideModal'),
        showResetScholarPasswordModal: $wire.entangle('showResetScholarPasswordModal'),
        showBulkDeactivateModal: $wire.entangle('showBulkDeactivateModal'),
        showBulkUpdateModal: $wire.entangle('showBulkUpdateModal'),
        showCommunityServiceModal: $wire.entangle('showCommunityServiceModal'),
        showBulkCommunityServiceModal: $wire.entangle('showBulkCommunityServiceModal'),
    }"
    class="admin-page min-w-0"
>
    <x-admin-module-header
        title="Scholars"
        icon="users"
        description="Search scholar profiles, inspect compliance history, and manage scholar accounts."
    >
        <x-slot:actions>
            @can('users.students.manage')
                <livewire:students :embedded="true" :actions-only="true" :key="'scholar-account-actions'" />
            @endcan
            <flux:button type="button" size="sm" variant="filled" icon="arrow-down-tray" wire:click="export" wire:loading.attr="disabled" wire:target="export" class="shrink-0">Export Scholars</flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    <section class="grid gap-3 md:grid-cols-2 lg:grid-cols-3" aria-label="Scholar account summary">
        @foreach ([
            ['label' => 'Total scholars', 'value' => $scholarStats['total'], 'icon' => 'users', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Active scholars', 'value' => $scholarStats['active'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Inactive scholars', 'value' => $scholarStats['inactive'], 'icon' => 'pause-circle', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ] as $stat)
            <section class="admin-stat" wire:key="scholar-stat-{{ $loop->index }}">
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ number_format($stat['value']) }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </section>
        @endforeach
    </section>

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Scholar filters">
        <div class="flex items-center justify-between gap-2">
            <div class="admin-filters-label">Filters</div>
            @if ($this->hasActiveFilters())
                <x-filter-clear-button size="xs" variant="ghost" wire:click="clearFilters" />
            @endif
        </div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <label class="sr-only" for="scholar-search">Search scholars by name or ID</label>
            <input id="scholar-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or student ID" aria-label="Search scholars by name or ID" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
            <label class="sr-only" for="scholar-year-filter">Filter by year level</label>
            <select id="scholar-year-filter" wire:model.live="yearLevelFilter" aria-label="Filter scholars by year level" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="all">All year levels</option>
                @foreach ($yearLevelOptions as $yearLevelOption)<option value="{{ $yearLevelOption }}">{{ $yearLevelOption }}</option>@endforeach
            </select>
            <label class="sr-only" for="scholar-faction-filter">Filter by faction</label>
            <select id="scholar-faction-filter" wire:model.live="factionFilter" aria-label="Filter scholars by faction" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="all">All factions</option>
                @foreach ($factionOptions as $factionOption)<option value="{{ $factionOption }}">{{ $factionOption }}</option>@endforeach
            </select>
            <label class="sr-only" for="scholar-department-filter">Filter by department</label>
            <select id="scholar-department-filter" wire:model.live="departmentFilter" aria-label="Filter scholars by department" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="all">All departments</option>
                @foreach ($departmentOptions as $departmentOption)<option value="{{ $departmentOption->id }}">{{ $departmentOption->name }}</option>@endforeach
            </select>
            <label class="sr-only" for="scholar-status-filter">Filter by status</label>
            <select id="scholar-status-filter" wire:model.live="statusFilter" aria-label="Filter scholars by status" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="all">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option>
            </select>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select scholars on this page">
                    Select page
                </label>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedScholarIds) }} selected</span>
                @if ($selectedScholarIds !== [])
                    <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearSelection">Clear Selection</flux:button>
                @endif
            </div>
            <x-bulk-action-menu
                :selected-count="count($selectedScholarIds)"
                selected-label="scholars"
                single-selection-message="Select at least one more scholar to open bulk actions."
                :bare="true"
            >
                @can('scholarship.scholars.update')
                    @if ($this->selectedHasInactive())
                        <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="bulkSetStatus('active')" wire:loading.attr="disabled" wire:target="bulkSetStatus">Activate</flux:menu.item>
                    @endif
                    @if ($this->selectedHasActive())
                        <flux:menu.item
                            as="button"
                            type="button"
                            icon="pause-circle"
                            class="w-full cursor-pointer"
                            x-on:click="showBulkDeactivateModal = true"
                            wire:click="openBulkDeactivateModal"
                        >Deactivate</flux:menu.item>
                    @endif
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="pencil-square"
                        class="w-full cursor-pointer"
                        x-on:click="showBulkUpdateModal = true"
                        wire:click="openBulkUpdateModal"
                    >Update Fields</flux:menu.item>
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="user-group"
                        class="w-full cursor-pointer"
                        wire:click="openBulkTeamModal"
                    >Assign to Team</flux:menu.item>
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="academic-cap"
                        class="w-full cursor-pointer"
                        wire:click="openBulkEnrollModal"
                    >Enroll in Active Term</flux:menu.item>
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="hand-raised"
                        class="w-full cursor-pointer"
                        wire:click="openBulkCommunityServiceModal"
                    >Assign Community Service</flux:menu.item>
                @endcan
                <flux:menu.item as="button" type="button" icon="arrow-down-tray" class="w-full cursor-pointer" wire:click="exportSelected" wire:loading.attr="disabled" wire:target="exportSelected">Export selected</flux:menu.item>
            </x-bulk-action-menu>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="divide-y divide-zinc-200 dark:divide-zinc-800 lg:hidden" aria-label="Scholar records list">
            @forelse ($scholars as $scholar)
                <div wire:key="scholar-card-{{ $scholar->id }}" class="space-y-3 px-4 py-3.5 text-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex min-w-0 items-start gap-1">
                            <label class="-ml-2 -mt-2 inline-flex min-h-11 min-w-11 shrink-0 cursor-pointer items-center justify-center">
                                <input
                                    type="checkbox"
                                    value="{{ $scholar->id }}"
                                    wire:model.live="selectedScholarIds"
                                    aria-label="Select {{ $scholar->name ?: 'scholar' }}"
                                    class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950"
                                >
                            </label>
                            <div class="min-w-0">
                                <button
                                    type="button"
                                    wire:click="openViewScholarModal({{ $scholar->id }})"
                                    class="text-left font-semibold text-zinc-900 hover:text-red-600 hover:underline dark:text-zinc-100 dark:hover:text-red-400"
                                >
                                    {{ $scholar->name ?: 'Unnamed scholar' }}
                                </button>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $scholar->user_code ?: 'No student ID' }}</div>
                            </div>
                        </div>
                        <flux:badge class="grc-tag shrink-0" size="sm" :color="$scholar->status === 'active' ? 'emerald' : 'zinc'">
                            {{ filled($scholar->status) ? ucfirst($scholar->status) : 'Unknown' }}
                        </flux:badge>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="text-zinc-500 dark:text-zinc-400">Course</div>
                            <div class="font-medium text-zinc-800 dark:text-zinc-200">{{ $scholar->course_program ?: ($scholar->department?->name ?: 'No course on file') }}</div>
                            <div class="text-zinc-500 dark:text-zinc-400">{{ $scholar->year_level ?: 'Year level not set' }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-zinc-500 dark:text-zinc-400">Scholarship</div>
                            <div class="font-medium text-zinc-800 dark:text-zinc-200">{{ $scholar->scholarship_type ?: '—' }}</div>
                            <div class="text-zinc-500 dark:text-zinc-400">{{ $scholar->scholarship_value ?: 'No value on file' }}</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <flux:button type="button" size="xs" variant="outline" icon="eye" wire:click="openViewScholarModal({{ $scholar->id }})">View</flux:button>
                        <flux:dropdown position="bottom" align="end">
                            <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                            <flux:menu>
                                <flux:menu.item wire:click="openViewScholarModal({{ $scholar->id }})" icon="eye">View Scholar Information</flux:menu.item>
                                @can('scholarship.scholars.update')
                                    <flux:menu.item x-on:click="showEditModal = true" wire:click="openEditModal({{ $scholar->id }})" icon="pencil-square">Edit Scholar Record</flux:menu.item>
                                    @if ($scholar->status === 'active')
                                        <flux:menu.item wire:click="confirmDeactivateScholar({{ $scholar->id }})" icon="pause-circle" variant="danger">Deactivate Scholar</flux:menu.item>
                                    @else
                                        <flux:menu.item wire:click="toggleScholarStatus({{ $scholar->id }})" icon="check-circle">Activate Scholar</flux:menu.item>
                                    @endif
                                    <flux:menu.item x-on:click="showAttendanceOverrideModal = true" wire:click="openAttendanceOverrideModal({{ $scholar->id }})" icon="clock">Correct Attendance</flux:menu.item>
                                    <flux:menu.item x-on:click="showCommunityServiceModal = true" wire:click="openCommunityServiceModal({{ $scholar->id }})" icon="hand-raised">Assign Community Service</flux:menu.item>
                                @endcan
                                @can('users.students.manage')
                                    @if (auth()->user()?->hasEffectivePermission('qr.view.all'))
                                        <flux:menu.item :href="route('users.qr.show', $scholar)" target="_blank" icon="qr-code">View QR Code</flux:menu.item>
                                    @endif
                                    <flux:menu.item wire:click="$dispatchTo('students', 'student-account-action', { userId: {{ $scholar->id }}, action: 'reset' })" icon="key">Reset Password</flux:menu.item>
                                    <flux:menu.item wire:click="$dispatchTo('students', 'student-account-action', { userId: {{ $scholar->id }}, action: 'reset-email' })" icon="envelope">Reset Email</flux:menu.item>
                                    <flux:menu.item wire:click="$dispatchTo('students', 'student-account-action', { userId: {{ $scholar->id }}, action: 'delete' })" icon="trash" variant="danger">Delete Student Account</flux:menu.item>
                                @endcan
                            </flux:menu>
                        </flux:dropdown>
                    </div>
                </div>
            @empty
                <x-attendance-empty-state icon="users" title="No student records found." />
            @endforelse
        </div>

        <div class="hidden min-w-0 overflow-x-auto lg:block" data-responsive-table="scroll" role="region" aria-label="Scholar records table" tabindex="0">
            <flux:table class="min-w-[860px] text-sm">
                <flux:table.columns>
                    <flux:table.column class="w-10"></flux:table.column>
                    <flux:table.column>Scholar</flux:table.column>
                    <flux:table.column>Course</flux:table.column>
                    <flux:table.column>Scholarship</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column class="text-right">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($scholars as $scholar)
                        <flux:table.row wire:key="scholar-{{ $scholar->id }}">
                            <flux:table.cell>
                                <label class="-m-2 inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center">
                                    <input
                                        type="checkbox"
                                        value="{{ $scholar->id }}"
                                        wire:model.live="selectedScholarIds"
                                        aria-label="Select {{ $scholar->name ?: 'scholar' }}"
                                        class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                </label>
                            </flux:table.cell>
                            <flux:table.cell>
                                <button
                                    type="button"
                                    wire:click="openViewScholarModal({{ $scholar->id }})"
                                    class="text-left font-semibold text-zinc-900 hover:text-red-600 hover:underline dark:text-zinc-100 dark:hover:text-red-400"
                                >
                                    {{ $scholar->name ?: 'Unnamed scholar' }}
                                </button>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $scholar->user_code ?: 'No student ID' }}</div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div>{{ $scholar->course_program ?: ($scholar->department?->name ?: 'No course on file') }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $scholar->year_level ?: 'Year level not set' }}</div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div>{{ $scholar->scholarship_type ?: '—' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $scholar->scholarship_value ?: 'No value on file' }}</div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge class="grc-tag" size="sm" :color="$scholar->status === 'active' ? 'emerald' : 'zinc'">
                                    {{ filled($scholar->status) ? ucfirst($scholar->status) : 'Unknown' }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-right" x-on:click.stop>
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item
                                            wire:click="openViewScholarModal({{ $scholar->id }})"
                                            icon="eye"
                                        >View Scholar Information</flux:menu.item>
                                        @can('scholarship.scholars.update')
                                            <flux:menu.item
                                                x-on:click="showEditModal = true"
                                                wire:click="openEditModal({{ $scholar->id }})"
                                                icon="pencil-square"
                                            >Edit Scholar Record</flux:menu.item>
                                            @if ($scholar->status === 'active')
                                                <flux:menu.item
                                                    wire:click="confirmDeactivateScholar({{ $scholar->id }})"
                                                    icon="pause-circle"
                                                    variant="danger"
                                                >Deactivate Scholar</flux:menu.item>
                                            @else
                                                <flux:menu.item
                                                    wire:click="toggleScholarStatus({{ $scholar->id }})"
                                                    icon="check-circle"
                                                >Activate Scholar</flux:menu.item>
                                            @endif
                                            <flux:menu.item
                                                x-on:click="showAttendanceOverrideModal = true"
                                                wire:click="openAttendanceOverrideModal({{ $scholar->id }})"
                                                icon="clock"
                                            >Correct Attendance</flux:menu.item>
                                            <flux:menu.item
                                                x-on:click="showCommunityServiceModal = true"
                                                wire:click="openCommunityServiceModal({{ $scholar->id }})"
                                                icon="hand-raised"
                                            >Assign Community Service</flux:menu.item>
                                        @endcan
                                        @can('users.students.manage')
                                            @if (auth()->user()?->hasEffectivePermission('qr.view.all'))
                                                <flux:menu.item :href="route('users.qr.show', $scholar)" target="_blank" icon="qr-code">View QR Code</flux:menu.item>
                                            @endif
                                            <flux:menu.item
                                                wire:click="$dispatchTo('students', 'student-account-action', { userId: {{ $scholar->id }}, action: 'reset' })"
                                                icon="key"
                                            >Reset Password</flux:menu.item>
                                            <flux:menu.item
                                                wire:click="$dispatchTo('students', 'student-account-action', { userId: {{ $scholar->id }}, action: 'reset-email' })"
                                                icon="envelope"
                                            >Reset Email</flux:menu.item>
                                            <flux:menu.item
                                                wire:click="$dispatchTo('students', 'student-account-action', { userId: {{ $scholar->id }}, action: 'delete' })"
                                                icon="trash"
                                                variant="danger"
                                            >Delete Student Account</flux:menu.item>
                                        @endcan
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="users" title="No student records found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination
            :paginator="$scholars"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>

    <div x-show="showBulkUpdateModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="bulk-update-scholars-title">
        <div class="grc-modal-shell max-w-lg p-6">
            <h2 id="bulk-update-scholars-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Update Selected Scholars ({{ count($selectedScholarIds) }})</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Leave any field blank to keep each scholar&apos;s current value.</p>

            @error('bulkUpdate')
                <p role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="bulk-year-level" class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">Year Level</label>
                    <select id="bulk-year-level" wire:model="bulkYearLevel" class="mt-1 min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        <option value="">No change</option>
                        @foreach ($yearLevelOptions as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach
                    </select>
                </div>

                <div>
                    <label for="bulk-department" class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">Department</label>
                    <select id="bulk-department" wire:model="bulkDepartmentId" class="mt-1 min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        <option value="">No change</option>
                        @foreach ($departmentOptions as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach
                    </select>
                </div>

                <div>
                    <label for="bulk-scholarship-type" class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">Scholarship Type</label>
                    <input id="bulk-scholarship-type" type="text" wire:model="bulkScholarshipType" placeholder="No change" class="mt-1 min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                </div>

                <div>
                    <label for="bulk-scholarship-value" class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">Scholarship Value</label>
                    <input id="bulk-scholarship-value" type="text" wire:model="bulkScholarshipValue" placeholder="No change" class="mt-1 min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                </div>

                <div>
                    <label for="bulk-duty-type" class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">Duty Type</label>
                    <input id="bulk-duty-type" type="text" wire:model="bulkDutyType" placeholder="No change" class="mt-1 min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                </div>

                <div>
                    <label for="bulk-faction" class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">Faction</label>
                    <select id="bulk-faction" wire:model="bulkFaction" class="mt-1 min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        <option value="">No change</option>
                        @foreach ($factionOptions as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach
                    </select>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showBulkUpdateModal = false" wire:click="cancelBulkUpdate">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="confirmBulkUpdate" wire:loading.attr="disabled" wire:target="confirmBulkUpdate">Apply Updates</flux:button>
            </div>
        </div>
    </div>

    @if ($showBulkTeamModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-scholar-team-title" x-on:keydown.escape.window="$wire.cancelBulkTeam()" x-on:click.self="$wire.cancelBulkTeam()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-scholar-team-title">Assign Scholars to Team ({{ count($selectedScholarIds) }})</h3>
                <form wire:submit="confirmBulkTeam" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkTeamId" label="Team" required>
                            <option value="">Select team</option>
                            @foreach ($teamOptions as $teamOpt)
                                <option value="{{ $teamOpt->id }}">{{ $teamOpt->name }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkTeam">Cancel</flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="confirmBulkTeam">Assign to Team</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-confirm-modal
        :show="$showBulkEnrollModal"
        title="Enroll Scholars in Active Term"
        confirm-label="Enroll Selected"
        confirm-action="confirmBulkEnroll"
        cancel-action="cancelBulkEnroll"
        variant="primary"
    >
        Enroll <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedScholarIds) }}</strong> selected scholar(s) in <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $activeTermLabel }}</strong>?
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showBulkDeactivateModal"
        title="Deactivate Selected Scholars"
        confirm-label="Deactivate"
        confirm-action="confirmBulkDeactivate"
        cancel-action="cancelBulkDeactivate"
        variant="danger"
    >
        You are about to deactivate <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedScholarIds) }}</strong> selected scholar(s). They will lose active scholar status until reactivated.
    </x-confirm-modal>

    <div x-show="showResetScholarPasswordModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="reset-scholar-password-title">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h2 id="reset-scholar-password-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reset Scholar Password</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The default password uses the scholar&apos;s last name and ID/code (for example, <code class="font-mono">DelacruzGRC100</code>) and will be shown once after the reset. Continue?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showResetScholarPasswordModal = false" wire:click="cancelResetScholarPassword">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="proceedResetScholarPassword" wire:loading.attr="disabled" wire:target="proceedResetScholarPassword">Reset Password</flux:button>
            </div>
        </div>
    </div>

    <flux:modal
        name="scholar-information"
        wire:model="showViewScholarModal"
        @close="closeViewScholarModal"
        x-init="$nextTick(() => $el.querySelector('dialog')?.setAttribute('aria-labelledby', 'scholar-info-title'))"
        :closable="false"
        style="width: min(74rem, calc(100vw - 2rem)); max-width: min(74rem, calc(100vw - 2rem)); height: min(50rem, calc(100dvh - 2rem));"
        class="grc-modal-shell grc-scholar-info-modal w-full"
    >
        @if ($viewingScholar)
            @php
                $addedTerm = $viewingScholar->addedAcademicTerm;
                $academicTermLabel = $addedTerm
                    ? 'AY '.$addedTerm->academic_year_start.'–'.$addedTerm->academic_year_end.' · '.$addedTerm->semester
                    : null;
                $fullName = trim((string) $viewingScholar->name);

                $gratisTotal = (float) $viewingScholar->gratisHours->sum('hours');
                $fellowshipTotal = $viewingScholar->fellowshipAttendances->count();
                $fellowshipAttended = $viewingScholar->fellowshipAttendances->where('attended', true)->count();
                $caregroupTotal = $viewingScholar->caregroupAttendances->count();
                $caregroupAttended = $viewingScholar->caregroupAttendances->where('attended', true)->count();
                $devotionTotal = $viewingScholar->devotionNotebooks->count();
                $devotionApproved = $viewingScholar->devotionNotebooks->where('status', 'approved')->count();
                $gradeCount = $viewingScholar->gradeSlipSubmissions->count();
                $latestGrade = $viewingScholar->gradeSlipSubmissions->sortByDesc('created_at')->first();
                $latestGradeStatus = $latestGrade ? \Illuminate\Support\Str::headline((string) $latestGrade->status) : null;
                $latestGradeTone = match (true) {
                    $latestGrade === null => 'zinc',
                    in_array($latestGrade->status, ['approved', 'verified', 'accepted'], true) => 'emerald',
                    in_array($latestGrade->status, ['rejected', 'declined'], true) => 'rose',
                    default => 'amber',
                };
                $rate = fn (int $part, int $whole): ?int => $whole > 0 ? (int) round($part / $whole * 100) : null;
                $fellowshipRate = $rate($fellowshipAttended, $fellowshipTotal);
                $caregroupRate = $rate($caregroupAttended, $caregroupTotal);
                $devotionRate = $rate($devotionApproved, $devotionTotal);

                $summaryStats = [
                    [
                        'label' => 'Gratis hours',
                        'value' => number_format($gratisTotal, 1),
                        'meta' => $viewingScholar->gratisHours->count().' '.Str::plural('entry', $viewingScholar->gratisHours->count()),
                        'percent' => null,
                        'bar' => null,
                    ],
                    [
                        'label' => 'Fellowship',
                        'value' => $fellowshipRate === null ? '—' : $fellowshipRate.'%',
                        'meta' => $fellowshipTotal > 0 ? $fellowshipAttended.' of '.$fellowshipTotal.' attended' : 'No sessions yet',
                        'percent' => $fellowshipRate,
                        'bar' => $fellowshipRate === null ? null : ($fellowshipRate >= 75 ? 'bg-emerald-500' : ($fellowshipRate >= 50 ? 'bg-amber-500' : 'bg-rose-500')),
                    ],
                    [
                        'label' => 'Caregroup',
                        'value' => $caregroupRate === null ? '—' : $caregroupRate.'%',
                        'meta' => $caregroupTotal > 0 ? $caregroupAttended.' of '.$caregroupTotal.' attended' : 'No meetings yet',
                        'percent' => $caregroupRate,
                        'bar' => $caregroupRate === null ? null : ($caregroupRate >= 75 ? 'bg-emerald-500' : ($caregroupRate >= 50 ? 'bg-amber-500' : 'bg-rose-500')),
                    ],
                    [
                        'label' => 'Devotion',
                        'value' => $devotionTotal > 0 ? $devotionApproved.'/'.$devotionTotal : '—',
                        'meta' => $devotionTotal > 0 ? 'approved notebooks' : 'No notebooks yet',
                        'percent' => $devotionRate,
                        'bar' => $devotionRate === null ? null : ($devotionRate >= 75 ? 'bg-emerald-500' : ($devotionRate >= 50 ? 'bg-amber-500' : 'bg-rose-500')),
                    ],
                    [
                        'label' => 'Grade slips',
                        'value' => (string) $gradeCount,
                        'meta' => $latestGradeStatus ?? 'None submitted',
                        'percent' => null,
                        'bar' => null,
                        'tone' => $latestGradeTone,
                    ],
                ];

                $detailGroups = [
                    'Personal Information' => [
                        'icon' => 'user',
                        'accent' => 'sky',
                        'fields' => [
                            'Student ID' => $viewingScholar->user_code,
                            'Name' => $viewingScholar->name,
                            'First name' => $viewingScholar->first_name,
                            'Middle name' => $viewingScholar->middle_name,
                            'Last name' => $viewingScholar->last_name,
                            'Email' => $viewingScholar->email,
                            'Contact no.' => $viewingScholar->contact_no,
                            'Address' => $viewingScholar->address,
                            'Gender' => $viewingScholar->gender,
                            'Status' => filled($viewingScholar->status) ? ucfirst($viewingScholar->status) : null,
                        ],
                    ],
                    'Academic and Scholarship' => [
                        'icon' => 'academic-cap',
                        'accent' => 'violet',
                        'fields' => [
                            'Department' => $viewingScholar->department?->name,
                            'Academic term added' => $academicTermLabel,
                            'Course' => $viewingScholar->course_program ?: $viewingScholar->department?->name,
                            'Year level' => $viewingScholar->year_level,
                            'Faction' => $viewingScholar->faction,
                            'Scholarship value' => $viewingScholar->scholarship_value,
                            'Scholarship type' => $viewingScholar->scholarship_type,
                            'Duty type' => $viewingScholar->duty_type,
                            'Gratis' => $viewingScholar->gratis,
                        ],
                    ],
                    'Church and Fellowship' => [
                        'icon' => 'heart',
                        'accent' => 'emerald',
                        'fields' => [
                            'Church' => $viewingScholar->church,
                            'Fellowship' => $viewingScholar->fellowship,
                            'Caregroup' => $viewingScholar->caregroup,
                        ],
                    ],
                ];
            @endphp

            <div class="flex h-full min-h-0 flex-col" x-data="{ scrolled: false }">
                <header
                    class="shrink-0 border-b border-zinc-200/80 bg-transparent pb-3 transition-shadow dark:border-zinc-700/80"
                    :class="scrolled ? 'shadow-[0_8px_16px_-12px_rgba(0,0,0,0.35)]' : ''"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h1 id="scholar-info-title" class="truncate text-xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $fullName !== '' ? $fullName : 'Scholar information' }}</h1>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1.5 text-sm text-zinc-500 dark:text-zinc-400">
                                <span class="font-mono text-xs font-semibold text-zinc-700 dark:text-zinc-200">{{ $viewingScholar->user_code ?: 'No student ID' }}</span>
                                <span aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</span>
                                <span class="truncate">{{ $viewingScholar->course_program ?: ($viewingScholar->department?->name ?: 'No course on file') }}</span>
                                @if (filled($viewingScholar->status))
                                    <flux:badge size="sm" :color="$viewingScholar->status === 'active' ? 'emerald' : 'zinc'">{{ ucfirst($viewingScholar->status) }}</flux:badge>
                                @endif
                                @if (filled($viewingScholar->scholarship_type))
                                    <flux:badge size="sm" color="sky">{{ $viewingScholar->scholarship_type }}</flux:badge>
                                @endif
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            @if (filled($viewingScholar->user_code))
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    aria-label="Copy student ID"
                                    x-on:click="navigator.clipboard?.writeText({{ Js::from($viewingScholar->user_code) }})"
                                >Copy student ID</flux:button>
                            @endif
                            @if (filled($viewingScholar->email))
                                <flux:button size="sm" variant="ghost" aria-label="Email scholar" href="mailto:{{ $viewingScholar->email }}">Email scholar</flux:button>
                            @endif
                        </div>
                    </div>
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto pr-1" x-on:scroll="scrolled = $event.target.scrollTop > 4">
                    <div class="grid grid-cols-2 gap-2 pt-4 sm:grid-cols-3 xl:grid-cols-5">
                        @foreach ($summaryStats as $stat)
                            <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                                <p class="text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ $stat['label'] }}</p>
                                <div class="mt-1 flex items-baseline gap-1.5">
                                    <span class="text-lg font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $stat['value'] }}</span>
                                    @if (isset($stat['tone']))
                                        <span @class([
                                            'rounded-full px-1.5 py-0.5 text-[0.6875rem] font-medium',
                                            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $stat['tone'] === 'emerald',
                                            'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' => $stat['tone'] === 'amber',
                                            'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' => $stat['tone'] === 'rose',
                                            'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => $stat['tone'] === 'zinc',
                                        ])>{{ $stat['meta'] }}</span>
                                    @endif
                                </div>
                                @if ($stat['bar'])
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800" role="presentation">
                                        <div class="h-full rounded-full {{ $stat['bar'] }}" style="width: {{ max(0, min(100, (int) $stat['percent'])) }}%"></div>
                                    </div>
                                @endif
                                @unless (isset($stat['tone']))
                                    <p class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $stat['meta'] }}</p>
                                @endunless
                            </div>
                        @endforeach
                    </div>

                    @php
                        $neutralIconClass = 'border border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300';
                    @endphp

                    <div class="mt-4 grid gap-4 lg:grid-cols-3">
                        @foreach ($detailGroups as $group => $definition)
                            @php
                                $anchor = \Illuminate\Support\Str::slug($group);
                                $filledFields = array_filter($definition['fields'], fn ($value) => filled($value));
                                $missingFields = array_keys(array_diff_key($definition['fields'], $filledFields));
                                $totalFields = count($definition['fields']);
                            @endphp
                            <section
                                aria-labelledby="scholar-info-{{ $anchor }}"
                                class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700/80 dark:bg-zinc-900"
                            >
                                <div class="flex items-center gap-2.5 px-4 pb-3 pt-4">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $neutralIconClass }}">
                                        <flux:icon :name="$definition['icon']" class="size-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <h3 id="scholar-info-{{ $anchor }}" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $group }}</h3>
                                        <p class="text-[0.6875rem] font-medium tabular-nums text-zinc-500 dark:text-zinc-400">{{ count($filledFields) }} of {{ $totalFields }} on file</p>
                                    </div>
                                </div>
                                <dl class="border-t border-zinc-200/80 dark:border-zinc-700/70">
                                    @forelse ($filledFields as $label => $value)
                                        @php $isLong = mb_strlen((string) $value) > 24; @endphp
                                        @if ($isLong)
                                            <div class="border-b border-zinc-100 px-4 py-2 last:border-b-0 dark:border-zinc-700/50">
                                                <dt class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">{{ $label }}</dt>
                                                <dd class="mt-0.5 break-words text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $value }}</dd>
                                            </div>
                                        @else
                                            <div class="flex items-baseline justify-between gap-4 border-b border-zinc-100 px-4 py-2 last:border-b-0 dark:border-zinc-700/50">
                                                <dt class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                                                <dd class="min-w-0 truncate text-right text-sm font-medium text-zinc-900 dark:text-zinc-100" title="{{ $value }}">{{ $value }}</dd>
                                            </div>
                                        @endif
                                    @empty
                                        <div class="flex flex-col items-center gap-2 px-4 py-7 text-center">
                                            <span class="grid size-8 place-items-center rounded-full bg-zinc-100 text-zinc-400 dark:bg-zinc-700/50 dark:text-zinc-500">
                                                <flux:icon name="inbox" class="size-4" />
                                            </span>
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Walang nakatala pang detalye.</p>
                                        </div>
                                    @endforelse
                                </dl>
                                @if ($missingFields !== [])
                                    <div class="mt-auto flex flex-wrap items-center gap-1.5 border-t border-dashed border-zinc-200 px-4 py-2.5 dark:border-zinc-700/70">
                                        <span class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">Not on file</span>
                                        @foreach ($missingFields as $missing)
                                            <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-[0.625rem] text-zinc-500 dark:bg-zinc-700/60 dark:text-zinc-400">{{ $missing }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        @endforeach
                    </div>

                    @php
                        $historyTones = [
                            'gratis' => $neutralIconClass,
                            'fellowship' => $neutralIconClass,
                            'caregroup' => $neutralIconClass,
                            'devotion' => $neutralIconClass,
                            'grade' => $neutralIconClass,
                            'updating' => $neutralIconClass,
                            'renewal' => $neutralIconClass,
                        ];
                    @endphp

                    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @php $tone = $historyTones['gratis']; $icon = 'clock'; @endphp
                        <section aria-labelledby="scholar-gratis-records" class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-3 px-4 pb-3 pt-4">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tone }}">
                                        <flux:icon :name="$icon" class="size-4" />
                                    </span>
                                    <h3 id="scholar-gratis-records" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">Gratis records</h3>
                                </div>
                                <span class="shrink-0 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ number_format($gratisTotal, 1) }} hrs</span>
                            </div>
                            @if ($viewingScholar->gratisHours->isEmpty())
                                <div class="px-4 pb-4">
                                    <div class="flex items-center gap-2.5 rounded-xl bg-zinc-100/80 px-3.5 py-3 text-sm text-zinc-600 dark:bg-zinc-800/70 dark:text-zinc-300">
                                        <flux:icon name="minus-circle" class="size-4 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                        <span>No Gratis records yet.</span>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-y border-zinc-200/70 bg-zinc-50/80 px-4 py-1.5 text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/40 dark:text-zinc-400">
                                    <span>Duty</span>
                                    <span class="text-right">Hours</span>
                                </div>
                                <ul class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                                    @foreach ($viewingScholar->gratisHours->take(5) as $gratisRecord)
                                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 py-2 text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $gratisRecord->dutyTypeLabel() }}</span>
                                                <span class="block truncate text-xs text-zinc-500">{{ $gratisRecord->academicTerm?->label ?? 'Term unavailable' }}</span>
                                            </span>
                                            <span class="font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ number_format((float) $gratisRecord->hours, 2) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($viewingScholar->gratisHours->count() > 5)
                                    <p class="border-t border-zinc-200/70 px-4 py-2 text-[0.6875rem] text-zinc-500 dark:border-zinc-800">Showing 5 of {{ $viewingScholar->gratisHours->count() }} loaded records.</p>
                                @endif
                            @endif
                        </section>

                        @php $tone = $historyTones['fellowship']; $icon = 'user-group'; @endphp
                        <section aria-labelledby="scholar-fellowship-records" class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-3 px-4 pb-3 pt-4">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tone }}">
                                        <flux:icon :name="$icon" class="size-4" />
                                    </span>
                                    <h3 id="scholar-fellowship-records" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">Fellowship attendance</h3>
                                </div>
                                <span class="shrink-0 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $fellowshipAttended }}/{{ $fellowshipTotal }}</span>
                            </div>
                            @if ($viewingScholar->fellowshipAttendances->isEmpty())
                                <div class="px-4 pb-4">
                                    <div class="flex items-center gap-2.5 rounded-xl bg-zinc-100/80 px-3.5 py-3 text-sm text-zinc-600 dark:bg-zinc-800/70 dark:text-zinc-300">
                                        <flux:icon name="minus-circle" class="size-4 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                        <span>No Fellowship attendance yet.</span>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-y border-zinc-200/70 bg-zinc-50/80 px-4 py-1.5 text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/40 dark:text-zinc-400">
                                    <span>Session</span>
                                    <span class="text-right">Status</span>
                                </div>
                                <ul class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                                    @foreach ($viewingScholar->fellowshipAttendances->take(5) as $attendance)
                                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 py-2 text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $attendance->fellowshipSchedule?->title ?? 'Fellowship activity' }}</span>
                                                <span class="block text-xs text-zinc-500">{{ $attendance->fellowshipSchedule?->scheduled_date?->format('M d, Y') ?? 'Date unavailable' }}</span>
                                            </span>
                                            <flux:badge size="sm" :color="$attendance->attended ? 'emerald' : 'zinc'">{{ $attendance->attended ? 'Attended' : 'Absent' }}</flux:badge>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($viewingScholar->fellowshipAttendances->count() > 5)
                                    <p class="border-t border-zinc-200/70 px-4 py-2 text-[0.6875rem] text-zinc-500 dark:border-zinc-800">Showing 5 of {{ $viewingScholar->fellowshipAttendances->count() }} loaded records.</p>
                                @endif
                            @endif
                        </section>

                        @php $tone = $historyTones['caregroup']; $icon = 'home'; @endphp
                        <section aria-labelledby="scholar-caregroup-records" class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-3 px-4 pb-3 pt-4">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tone }}">
                                        <flux:icon :name="$icon" class="size-4" />
                                    </span>
                                    <h3 id="scholar-caregroup-records" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">Caregroup attendance</h3>
                                </div>
                                <span class="shrink-0 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $caregroupAttended }}/{{ $caregroupTotal }}</span>
                            </div>
                            @if ($viewingScholar->caregroupAttendances->isEmpty())
                                <div class="px-4 pb-4">
                                    <div class="flex items-center gap-2.5 rounded-xl bg-zinc-100/80 px-3.5 py-3 text-sm text-zinc-600 dark:bg-zinc-800/70 dark:text-zinc-300">
                                        <flux:icon name="minus-circle" class="size-4 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                        <span>No Caregroup attendance yet.</span>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-y border-zinc-200/70 bg-zinc-50/80 px-4 py-1.5 text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/40 dark:text-zinc-400">
                                    <span>Meeting</span>
                                    <span class="text-right">Status</span>
                                </div>
                                <ul class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                                    @foreach ($viewingScholar->caregroupAttendances->take(5) as $attendance)
                                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 py-2 text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                            <span class="min-w-0">
                                                <span class="block font-medium text-zinc-900 dark:text-zinc-100">{{ $attendance->meeting_date?->format('M d, Y') ?? 'Date unavailable' }}</span>
                                                <span class="block truncate text-xs text-zinc-500">{{ $attendance->academicTerm?->label ?? 'Term unavailable' }}</span>
                                            </span>
                                            <flux:badge size="sm" :color="$attendance->attended ? 'emerald' : 'zinc'">{{ $attendance->attended ? 'Attended' : 'Absent' }}</flux:badge>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($viewingScholar->caregroupAttendances->count() > 5)
                                    <p class="border-t border-zinc-200/70 px-4 py-2 text-[0.6875rem] text-zinc-500 dark:border-zinc-800">Showing 5 of {{ $viewingScholar->caregroupAttendances->count() }} loaded records.</p>
                                @endif
                            @endif
                        </section>

                        @php $tone = $historyTones['devotion']; $icon = 'book-open'; @endphp
                        <section aria-labelledby="scholar-devotion-records" class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-3 px-4 pb-3 pt-4">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tone }}">
                                        <flux:icon :name="$icon" class="size-4" />
                                    </span>
                                    <h3 id="scholar-devotion-records" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">Devotion notebooks</h3>
                                </div>
                                <span class="shrink-0 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $devotionTotal }}</span>
                            </div>
                            @if ($viewingScholar->devotionNotebooks->isEmpty())
                                <div class="px-4 pb-4">
                                    <div class="flex items-center gap-2.5 rounded-xl bg-zinc-100/80 px-3.5 py-3 text-sm text-zinc-600 dark:bg-zinc-800/70 dark:text-zinc-300">
                                        <flux:icon name="minus-circle" class="size-4 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                        <span>No Devotion notebooks yet.</span>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-y border-zinc-200/70 bg-zinc-50/80 px-4 py-1.5 text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/40 dark:text-zinc-400">
                                    <span>Month</span>
                                    <span class="text-right">Document</span>
                                </div>
                                <ul class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                                    @foreach ($viewingScholar->devotionNotebooks->take(5) as $notebook)
                                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 py-2 text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                            <span class="min-w-0">
                                                <span class="block font-medium text-zinc-900 dark:text-zinc-100">Month {{ $notebook->month_number }} · {{ str($notebook->status)->headline() }}</span>
                                                <span class="block truncate text-xs text-zinc-500">{{ $notebook->academicTerm?->label ?? 'Term unavailable' }}</span>
                                            </span>
                                            <a class="text-xs font-semibold text-sky-700 hover:underline dark:text-sky-300" href="{{ route('scholarship.documents.file', ['type' => 'devotion-notebook', 'document' => $notebook->id]) }}">Open</a>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($devotionTotal > 5)
                                    <p class="border-t border-zinc-200/70 px-4 py-2 text-[0.6875rem] text-zinc-500 dark:border-zinc-800">Showing 5 of {{ $devotionTotal }} loaded records.</p>
                                @endif
                            @endif
                        </section>

                        @php $tone = $historyTones['grade']; $icon = 'academic-cap'; @endphp
                        <section aria-labelledby="scholar-grade-records" class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-3 px-4 pb-3 pt-4">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tone }}">
                                        <flux:icon :name="$icon" class="size-4" />
                                    </span>
                                    <h3 id="scholar-grade-records" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">Grade slips</h3>
                                </div>
                                <span class="shrink-0 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $gradeCount }}</span>
                            </div>
                            @if ($viewingScholar->gradeSlipSubmissions->isEmpty())
                                <div class="px-4 pb-4">
                                    <div class="flex items-center gap-2.5 rounded-xl bg-zinc-100/80 px-3.5 py-3 text-sm text-zinc-600 dark:bg-zinc-800/70 dark:text-zinc-300">
                                        <flux:icon name="minus-circle" class="size-4 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                        <span>No grade slips yet.</span>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-y border-zinc-200/70 bg-zinc-50/80 px-4 py-1.5 text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/40 dark:text-zinc-400">
                                    <span>Term · GWA</span>
                                    <span class="text-right">Document</span>
                                </div>
                                <ul class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                                    @foreach ($viewingScholar->gradeSlipSubmissions->take(5) as $grade)
                                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 py-2 text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                            <span class="min-w-0">
                                                <span class="block font-medium text-zinc-900 dark:text-zinc-100">GWA {{ $grade->gwa ?? 'Pending' }} · {{ str($grade->status)->headline() }}</span>
                                                <span class="block truncate text-xs text-zinc-500">{{ $grade->academicTerm?->label ?? 'Term unavailable' }}</span>
                                            </span>
                                            <a class="text-xs font-semibold text-sky-700 hover:underline dark:text-sky-300" href="{{ route('scholarship.documents.file', ['type' => 'grade-slip', 'document' => $grade->id]) }}">Open</a>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($gradeCount > 5)
                                    <p class="border-t border-zinc-200/70 px-4 py-2 text-[0.6875rem] text-zinc-500 dark:border-zinc-800">Showing 5 of {{ $gradeCount }} loaded records.</p>
                                @endif
                            @endif
                        </section>

                        @php $tone = $historyTones['updating']; $icon = 'arrow-path'; @endphp
                        <section aria-labelledby="scholar-updating-records" class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-3 px-4 pb-3 pt-4">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tone }}">
                                        <flux:icon :name="$icon" class="size-4" />
                                    </span>
                                    <h3 id="scholar-updating-records" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">Updating applications</h3>
                                </div>
                                <span class="shrink-0 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $viewingScholar->updatingApplications->count() }}</span>
                            </div>
                            @if ($viewingScholar->updatingApplications->isEmpty())
                                <div class="px-4 pb-4">
                                    <div class="flex items-center gap-2.5 rounded-xl bg-zinc-100/80 px-3.5 py-3 text-sm text-zinc-600 dark:bg-zinc-800/70 dark:text-zinc-300">
                                        <flux:icon name="minus-circle" class="size-4 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                        <span>No Updating applications yet.</span>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-y border-zinc-200/70 bg-zinc-50/80 px-4 py-1.5 text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/40 dark:text-zinc-400">
                                    <span>Application</span>
                                    <span class="text-right">Status</span>
                                </div>
                                <ul class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                                    @foreach ($viewingScholar->updatingApplications->take(5) as $application)
                                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 py-2 text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                            <span class="min-w-0">
                                                <span class="block font-medium text-zinc-900 dark:text-zinc-100">Rule v{{ $application->scholarshipRuleSet?->version ?? data_get($application->rule_snapshot, 'version', '—') }}</span>
                                                <span class="block truncate text-xs text-zinc-500">{{ $application->academicTerm?->label ?? 'Term unavailable' }} · {{ $application->submitted_at?->format('M d, Y') ?? 'date unavailable' }}</span>
                                            </span>
                                            <flux:badge size="sm" color="zinc">{{ str($application->status)->headline() }}</flux:badge>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($viewingScholar->updatingApplications->count() > 5)
                                    <p class="border-t border-zinc-200/70 px-4 py-2 text-[0.6875rem] text-zinc-500 dark:border-zinc-800">Showing 5 of {{ $viewingScholar->updatingApplications->count() }} loaded records.</p>
                                @endif
                            @endif
                        </section>

                        @php $tone = $historyTones['renewal']; $icon = 'ticket'; @endphp
                        <section aria-labelledby="scholar-renewal-records" class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-3 px-4 pb-3 pt-4">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tone }}">
                                        <flux:icon :name="$icon" class="size-4" />
                                    </span>
                                    <h3 id="scholar-renewal-records" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">Renewal and vouchers</h3>
                                </div>
                                <span class="shrink-0 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $viewingScholar->renewalRequests->count() }}</span>
                            </div>
                            @if ($viewingScholar->renewalRequests->isEmpty())
                                <div class="px-4 pb-4">
                                    <div class="flex items-center gap-2.5 rounded-xl bg-zinc-100/80 px-3.5 py-3 text-sm text-zinc-600 dark:bg-zinc-800/70 dark:text-zinc-300">
                                        <flux:icon name="minus-circle" class="size-4 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                        <span>No Renewal requests yet.</span>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-y border-zinc-200/70 bg-zinc-50/80 px-4 py-1.5 text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/40 dark:text-zinc-400">
                                    <span>Term</span>
                                    <span class="text-right">Voucher</span>
                                </div>
                                <ul class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                                    @foreach ($viewingScholar->renewalRequests->take(3) as $renewal)
                                        <li class="px-4 py-2 text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3">
                                                <span class="min-w-0">
                                                    <span class="block font-medium text-zinc-900 dark:text-zinc-100">{{ str($renewal->status)->headline() }}</span>
                                                    <span class="block truncate text-xs text-zinc-500">{{ $renewal->academicTerm?->label ?? 'Term unavailable' }} · {{ $renewal->submitted_at?->format('M d, Y') ?? 'date unavailable' }}</span>
                                                </span>
                                                <flux:badge size="sm" color="zinc">{{ str($renewal->scholarshipVoucher?->status ?? 'not issued')->headline() }}</flux:badge>
                                            </div>
                                            @if ($renewal->renewalDocuments->isNotEmpty())
                                                <div class="mt-1 flex flex-wrap gap-3">
                                                    @foreach ($renewal->renewalDocuments as $document)
                                                        <a class="text-xs font-semibold text-sky-700 hover:underline dark:text-sky-300" href="{{ route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $document->id]) }}">Open {{ $document->type === 'old_cor' ? 'old COR' : 'gradeslip' }}</a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($viewingScholar->renewalRequests->count() > 3)
                                    <p class="border-t border-zinc-200/70 px-4 py-2 text-[0.6875rem] text-zinc-500 dark:border-zinc-800">Showing 3 of {{ $viewingScholar->renewalRequests->count() }} loaded records.</p>
                                @endif
                            @endif
                        </section>
                    </div>

                    <p class="mt-3 pb-1 text-center text-[0.6875rem] text-zinc-400 dark:text-zinc-500">Snapshot as of {{ now()->format('M d, Y g:i A') }}</p>
                </div>

                <footer class="mt-2 flex shrink-0 items-center justify-end border-t border-zinc-200 pt-3 dark:border-zinc-700">
                    <flux:modal.close>
                        <flux:button type="button" variant="filled" wire:click="closeViewScholarModal">Close</flux:button>
                    </flux:modal.close>
                </footer>
            </div>
        @endif
    </flux:modal>

    <div x-show="showCommunityServiceModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="community-service-title">
        <div class="grc-modal-shell max-w-lg" x-on:click.stop>
            <h2 id="community-service-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Assign Community Service</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $communityServiceStudentLabel ?: 'Selected scholar' }} · {{ $activeTermLabel }}</p>
            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/20 dark:text-amber-200">While this assignment is active, the Gratis scanner will record this scholar&apos;s time in/out as Community Service.</p>

            @error('communityService')
                <p role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror

            <div class="mt-5 space-y-4">
                <flux:input wire:model="communityServiceHours" type="number" min="0.01" max="10000" step="0.01" label="Required CS hours" required />
                <x-reason-presets
                    id="cs-reason"
                    :presets="\App\Support\ReviewPresets::forWorkflow('community_service')"
                    model="communityServiceReason"
                    label="Reason"
                    maxlength="2000"
                    required
                />
                <flux:error name="student" />
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showCommunityServiceModal = false" wire:click="closeCommunityServiceModal">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="saveCommunityService" wire:loading.attr="disabled" wire:target="saveCommunityService">Save Community Service</flux:button>
            </div>
        </div>
    </div>

    <div x-show="showBulkCommunityServiceModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="bulk-community-service-title">
        <div class="grc-modal-shell max-w-lg" x-on:click.stop>
            <h2 id="bulk-community-service-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Assign Community Service to {{ count($selectedScholarIds) }} Scholar(s)</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">This uses the active academic term. Existing active CS assignments will be updated instead of duplicated.</p>
            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/20 dark:text-amber-200">Selected scholars will use CS mode automatically on the existing Gratis scanner.</p>

            @error('bulk')
                <p role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror

            <div class="mt-5 space-y-4">
                <flux:input wire:model="bulkCommunityServiceHours" type="number" min="0.01" max="10000" step="0.01" label="Required CS hours" required />
                <x-reason-presets
                    id="bulk-cs-reason"
                    :presets="\App\Support\ReviewPresets::forWorkflow('community_service')"
                    model="bulkCommunityServiceReason"
                    label="Reason"
                    maxlength="2000"
                    required
                />
                <flux:error name="students" />
                <flux:error name="student" />
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showBulkCommunityServiceModal = false" wire:click="closeBulkCommunityServiceModal">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="saveBulkCommunityService" wire:loading.attr="disabled" wire:target="saveBulkCommunityService">Assign to Scholars</flux:button>
            </div>
        </div>
    </div>

    <div x-show="showAttendanceOverrideModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="attendance-override-title">
        <div class="grc-modal-shell max-w-xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="attendance-override-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Correct Attendance</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Use this when a student missed the department scanner. The correction is recorded with your reason.</p>
                </div>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <flux:input type="date" wire:model="overrideLogDate" label="Date" required />
                <flux:input type="time" wire:model="overrideTimeIn" label="Time in" required />
                <flux:input type="time" wire:model="overrideTimeOut" label="Time out" />
                <div class="sm:col-span-2">
                    <flux:textarea wire:model="overrideReason" label="Reason" rows="3" maxlength="255" placeholder="Example: department scanner unavailable" required />
                </div>
            </div>

            <div class="mt-2 grid gap-1">
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showAttendanceOverrideModal = false" wire:click="closeAttendanceOverrideModal">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="saveAttendanceOverride" wire:loading.attr="disabled" wire:target="saveAttendanceOverride">Save correction</flux:button>
            </div>
        </div>
    </div>

    <div x-show="showEditModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="edit-scholar-title">
        <div class="grc-modal-shell grc-scholar-edit-modal max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="edit-scholar-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Edit Student Record</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Student profile fields are editable here. Account roles and passwords stay under Superadmin.</p>
                </div>
            </div>

            <div class="mt-5 grid gap-x-5 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                <flux:input wire:model="studentId" label="Student ID" :required="$studentIdRequired" />
                <flux:select wire:model="status" label="Status" required>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </flux:select>
                <flux:input wire:model="firstName" label="First name" required />
                <flux:input wire:model="middleName" label="Middle name" />
                <flux:input wire:model="lastName" label="Last name" />
                <flux:input wire:model="email" type="email" label="Email" />
                <flux:select wire:model="courseProgram" label="Course">
                    <option value="">Select course</option>
                    @foreach ($courseProgramOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="yearLevel" label="Year level">
                    <option value="">Select year level</option>
                    @foreach ($yearLevelOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="gender" label="Gender">
                    <option value="">Select gender</option>
                    @foreach ($genderOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="faction" label="Faction">
                    <option value="">Select faction</option>
                    @foreach ($factionOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="scholarshipValue" label="Scholarship">
                    <option value="">Select scholarship</option>
                    @foreach ($scholarshipValueOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="scholarshipType" label="Type">
                    <option value="">Select type</option>
                    @foreach ($scholarshipTypeOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="dutyType" label="Duty type">
                    <option value="">Select duty type</option>
                    @foreach ($dutyTypeOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="contactNo" label="Contact no." />
                <flux:select wire:model="church" label="Church">
                    <option value="">Select church</option>
                    @foreach ($churchOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="fellowship" label="Fellowship" />
                <flux:input wire:model="caregroup" label="Caregroup" />
                <div class="sm:col-span-2 xl:col-span-3">
                    <flux:textarea wire:model="address" label="Address" rows="3" />
                </div>
            </div>

            <div class="mt-2 grid gap-1 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ([
                    'studentId',
                    'firstName',
                    'middleName',
                    'lastName',
                    'email',
                    'courseProgram',
                    'yearLevel',
                    'gender',
                    'faction',
                    'scholarshipValue',
                    'scholarshipType',
                    'dutyType',
                    'contactNo',
                    'address',
                    'church',
                    'fellowship',
                    'caregroup',
                    'status',
                ] as $field)
                    <flux:error name="{{ $field }}" />
                @endforeach
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showEditModal = false" wire:click="closeEditModal">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="saveScholar" wire:loading.attr="disabled" wire:target="saveScholar">Save changes</flux:button>
            </div>
        </div>
    </div>

    <x-temp-password-modal :password="$generatedPassword" />
</div>
