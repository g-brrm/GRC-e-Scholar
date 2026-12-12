<div
    x-data="{
        showDepartmentModal: $wire.entangle('showDepartmentModal'),
        showDeleteDepartmentModal: $wire.entangle('showDeleteDepartmentModal'),
        showDeleteSelectedDepartmentsModal: $wire.entangle('showDeleteSelectedDepartmentsModal'),
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
>
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Departments</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="building-office-2" class="size-5" />
            </div>
            <flux:heading size="xl">Departments</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Configure department queues, prefixes, limits, and operational status.</flux:text>
    </div>

    <div class="admin-page">
    <div class="admin-header">
        <div>
            <flux:heading>Manage Departments</flux:heading>
            <flux:subheading>Manage departments, assign staff, and configure operating hours.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:input
                wire:model.live.debounce.300ms="search"
                size="sm"
                placeholder="Search departments..."
                class="w-full sm:w-[150px]"
                aria-label="Search departments"
            />
            <flux:button type="button" size="sm" variant="primary" icon="arrow-path" wire:click="$refresh" class="w-full shrink-0 justify-center sm:w-auto">Refresh</flux:button>
            @if (! $terminalAccessOnly && $selectedDepartmentIds !== [])
                <flux:button
                    type="button"
                    size="sm"
                    variant="outline"
                    icon="trash"
                    x-on:click="showDeleteSelectedDepartmentsModal = true"
                    wire:click="confirmDeleteSelectedDepartments"
                >
                    Delete Selected ({{ count($selectedDepartmentIds) }})
                </flux:button>
            @endif
            @unless ($terminalAccessOnly)
                <flux:button
                    type="button"
                    size="sm"
                    variant="primary"
                    icon="plus"
                    x-on:click="showDepartmentModal = true"
                    wire:click="openCreateModal"
                    class="w-full shrink-0 justify-center sm:w-auto"
                >
                    Add Department
                </flux:button>
            @endunless
        </div>
    </div>

    <flux:separator class="mb-6" />

    <div class="grid gap-4 md:grid-cols-4">
        @foreach ($departmentStats as $stat)
            <section class="admin-stat">
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ $stat['value'] }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <section class="admin-card admin-card-pad mt-4 border-white/10">
        <div class="admin-filters-label">Filters</div>
        <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
            <div class="grid flex-1 gap-3 md:grid-cols-3">
                <x-filter-dropdown
                    model="headFilter"
                    :value="$headFilter"
                    :options="[
                        'all' => 'All Department Heads',
                        'assigned' => 'With Department Head',
                        'unassigned' => 'Without Department Head',
                    ]"
                />

                <x-filter-dropdown
                    model="codeFilter"
                    :value="$codeFilter"
                    :options="[
                        'all' => 'All Department Codes',
                        'with-code' => 'With Code',
                        'without-code' => 'Without Code',
                    ]"
                />

                <x-filter-dropdown
                    model="userFilter"
                    :value="$userFilter"
                    :options="[
                        'all' => 'All User Assignments',
                        'with-users' => 'With Users',
                        'without-users' => 'Without Users',
                    ]"
                />
            </div>

            <flux:button type="button" size="sm" variant="outline" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-[600px] sm:min-w-0">
                <flux:table.columns>
                    @unless ($terminalAccessOnly)
                        <flux:table.column>
                            <div class="flex items-center gap-2">
                                <input type="checkbox" aria-label="Select all departments on this page" wire:model.live="selectPage" class="size-3.5 rounded border-zinc-300 text-red-600 focus:ring-red-500 dark:border-zinc-700">
                                <span>Code</span>
                            </div>
                        </flux:table.column>
                    @endunless
                    <flux:table.column>Department</flux:table.column>
                    @unless ($terminalAccessOnly)
                        <flux:table.column data-col="department-users">Users</flux:table.column>
                    @endunless
                    <flux:table.column data-col="department-head">Department Head</flux:table.column>
                    @unless ($terminalAccessOnly)
                        <flux:table.column>Status</flux:table.column>
                    @endunless
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($departments as $department)
                        @php
                            $departmentColors = ['#3b82f6', '#10b981', '#ef4444', '#8b5cf6', '#f59e0b'];
                            $departmentColor = $departmentColors[$loop->index % count($departmentColors)];
                        @endphp
                        <flux:table.row wire:key="department-row-{{ $department->id }}">
                            @unless ($terminalAccessOnly)
                                <flux:table.cell>
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" aria-label="Select {{ $department->directory_label }}" value="{{ $department->id }}" wire:model.live="selectedDepartmentIds" class="size-3.5 rounded border-zinc-300 text-red-600 focus:ring-red-500 dark:border-zinc-700">
                                        <div class="flex size-8 items-center justify-center rounded-lg" style="background: {{ $departmentColor }}18; color: {{ $departmentColor }}">
                                            <flux:icon name="building-office-2" class="size-4" />
                                        </div>
                                        <span class="font-mono text-[var(--admin-text)]">{{ $department->code ?: '—' }}</span>
                                    </div>
                                </flux:table.cell>
                            @endunless
                            <flux:table.cell>
                                <div class="admin-user-name">{{ $department->directory_label }}</div>
                                <div class="admin-user-meta">{{ $department->description ?: 'Department records and attendance assignments' }}</div>
                            </flux:table.cell>
                            @unless ($terminalAccessOnly)
                                <flux:table.cell data-col="department-users">
                                    <div class="department-users-value flex items-baseline justify-end gap-1">
                                        <span class="font-semibold text-[var(--admin-text)]">{{ $department->users_count }}</span>
                                        <span class="admin-user-meta">user{{ $department->users_count === 1 ? '' : 's' }}</span>
                                    </div>
                                </flux:table.cell>
                            @endunless
                            <flux:table.cell data-col="department-head">
                                <flux:badge class="grc-tag" size="sm" :color="$department->head ? 'green' : 'zinc'">
                                    {{ $department->head?->name ?: 'Unassigned' }}
                                </flux:badge>
                            </flux:table.cell>
                            @unless ($terminalAccessOnly)
                                <flux:table.cell>
                                    <flux:badge class="grc-tag" size="sm" color="green">Configured</flux:badge>
                                </flux:table.cell>
                            @endunless
                            <flux:table.cell data-col="actions">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @can('attendance.terminal.assign.department')
                                        <flux:button
                                            size="xs"
                                            variant="outline"
                                            class="neu-btn-outline"
                                            :href="route('attendance-terminals', ['department' => $department->id])"
                                            wire:navigate
                                            icon="key"
                                        >Terminal Access</flux:button>
                                    @endcan
                                    @can('departments.manage')
                                        <flux:button
                                            type="button"
                                            size="xs"
                                            variant="outline"
                                            class="neu-btn-outline"
                                            x-on:click="showDepartmentModal = true"
                                            wire:click="openEditModal({{ $department->id }})"
                                            icon="pencil-square"
                                        >Edit</flux:button>
                                    @endcan
                                    <flux:dropdown position="bottom">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            @can('attendance.terminal.assign.department')
                                                <flux:menu.item
                                                    :href="route('attendance-terminals', ['department' => $department->id])"
                                                    wire:navigate
                                                    icon="key"
                                                >Manage Terminal Access</flux:menu.item>
                                            @endcan
                                            @can('departments.manage')
                                                <flux:menu.item
                                                    x-on:click="showDepartmentModal = true"
                                                    wire:click="openEditModal({{ $department->id }})"
                                                    icon="pencil-square"
                                                >Edit</flux:menu.item>
                                                <flux:menu.item
                                                    x-on:click="showDeleteDepartmentModal = true"
                                                    wire:click="confirmDeleteDepartment({{ $department->id }})"
                                                    icon="trash"
                                                    variant="danger"
                                                >Delete</flux:menu.item>
                                            @endcan
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell :colspan="$terminalAccessOnly ? 3 : 6" class="py-0">
                                <x-attendance-empty-state icon="building-office-2" title="No departments found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$departments" />
    </div>
    </div>

    <div x-show="showDepartmentModal" x-cloak class="grc-modal-backdrop z-50">
            <div class="grc-modal-shell max-w-3xl">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100" >{{ $isEditing ? 'Edit Department' : 'Create Department' }}</h3>
                </div>

                <form wire:submit.prevent="saveDepartment" class="space-y-4 px-5 py-4">
                    <div class="grid gap-4 {{ $hasCodeColumn ? 'md:grid-cols-2' : 'md:grid-cols-1' }}">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Department Name</label>
                            <input type="text" required maxlength="255" wire:model.defer="departmentName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('departmentName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        @if ($hasCodeColumn)
                            <div>
                                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Department Code</label>
                                <input type="text" maxlength="50" wire:model.defer="departmentCode" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                                @error('departmentCode') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>

                    @if ($hasDescriptionColumn)
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Description</label>
                            <input type="text" maxlength="1000" wire:model.defer="departmentDescription" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('departmentDescription') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="relative">
                        <x-form-dropdown
                            label="Department Head"
                            model="headUserId"
                            :value="$headUserId"
                            :options="collect(['' => 'No Department Head'])->merge($departmentHeadOptions)->all()"
                        />
                        @error('headUserId') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="ghost" x-on:click="showDepartmentModal = false" wire:click="closeDepartmentModal">Cancel</flux:button>
                        <flux:button type="submit" variant="primary">
                            <span>{{ $isEditing ? 'Update Department' : 'Create Department' }}</span>
                        </flux:button>
                    </div>
                </form>
            </div>
    </div>

    <div x-show="showDeleteDepartmentModal" x-cloak class="grc-modal-backdrop z-[60]">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Department</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this department?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showDeleteDepartmentModal = false" wire:click="cancelDeleteDepartment">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeleteDepartment">
                    <span>Delete</span>
                </flux:button>
            </div>
        </div>
    </div>

    <div x-show="showDeleteSelectedDepartmentsModal" x-cloak class="grc-modal-backdrop z-[60]">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected Departments</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedDepartmentIds) }} selected department records?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showDeleteSelectedDepartmentsModal = false" wire:click="cancelDeleteSelectedDepartments">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeleteSelectedDepartments">
                    <span>Delete Selected</span>
                </flux:button>
            </div>
        </div>
    </div>
</div>

