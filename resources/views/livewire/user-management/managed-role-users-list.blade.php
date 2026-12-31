<section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="User filters">
    <div class="admin-filters-label">Filters</div>
    <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <label class="sr-only" for="managed-users-search">Search users by name, code, or email</label>
        <input
            id="managed-users-search"
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Search name, code, or email"
            aria-label="Search users by name, code, or email"
            class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
        >
        <select
            wire:model.live="statusFilter"
            aria-label="Filter users by status"
            class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
        >
            <option value="all">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
        <select
            wire:model.live="departmentFilter"
            aria-label="Filter users by department"
            class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
        >
            <option value="all">All Departments</option>
            @foreach ($departmentOptions as $val => $label)
                <option value="{{ $val }}">{{ $label }}</option>
            @endforeach
        </select>
        @if ($canViewAcademicTermFilter)
            <select
                wire:model.live="termScope"
                aria-label="Filter users by academic term"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                @foreach ($academicTermOptions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        @endif
    </div>
</section>

<div class="admin-card admin-table-panel mt-4">
    <div class="reference-table-toolbar" data-table-selection-toolbar>
        <div class="flex flex-wrap items-center gap-3">
            <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select {{ strtolower($moduleTitle) }} on this page">
                Select page
            </label>
            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedUserIds) }} selected</span>
            @if ($selectedUserIds !== [])
                <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="updatedSelectPage(false)">Clear Selection</flux:button>
            @endif
        </div>
        <x-bulk-action-menu
            :selected-count="count($selectedUserIds)"
            selected-label="{{ strtolower($moduleTitle) }}"
            single-selection-message="Select at least one more {{ strtolower($moduleTitle) }} to open bulk actions."
        >
            @if ($this->selectedHasInactive())
                <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="bulkSetUserStatus('active')" wire:loading.attr="disabled" wire:target="bulkSetUserStatus">Activate</flux:menu.item>
            @endif
            @if ($this->selectedHasActive())
                <flux:menu.item as="button" type="button" icon="pause-circle" class="w-full cursor-pointer" wire:click="confirmBulkDeactivateUsers">Deactivate</flux:menu.item>
            @endif
            <flux:menu.item as="button" type="button" icon="building-office-2" class="w-full cursor-pointer" wire:click="openBulkDepartmentModal">Assign department</flux:menu.item>
            <flux:menu.item as="button" type="button" icon="arrow-down-tray" class="w-full cursor-pointer" wire:click="exportSelectedUsers" wire:loading.attr="disabled" wire:target="exportSelectedUsers">Export selected</flux:menu.item>
            <flux:menu.separator />
            <flux:menu.item
                as="button"
                type="button"
                icon="trash"
                class="w-full cursor-pointer text-rose-600"
                x-on:click="showDeleteSelectedUsersModal = true"
                wire:click="confirmDeleteSelectedUsers"
            >
                Delete selected
            </flux:menu.item>
        </x-bulk-action-menu>
    </div>
    @error('bulk')
        <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
    @enderror
    <div class="w-full overflow-x-auto scrollbar-hide" data-responsive-table="scroll" role="region" aria-label="{{ $moduleTitle }} table" tabindex="0">
        <flux:table class="w-full min-w-full text-sm">
            <flux:table.columns>
                <flux:table.column class="w-10"></flux:table.column>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Email</flux:table.column>
                @unless (in_array($roleName, ['cell_group_leader', 'pastor'], true))
                    <flux:table.column>{{ $roleName === 'student' ? 'Student Number' : 'Employee ID' }}</flux:table.column>
                @endunless
                <flux:table.column>Department</flux:table.column>
                <flux:table.column data-col="academic-term-added">Academic Term Added</flux:table.column>
                <flux:table.column>Academic Term History</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column class="text-right">Actions</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($records as $record)
                    <flux:table.row wire:key="{{ $roleName }}-row-{{ $record->id }}">
                        <flux:table.cell>
                            <input type="checkbox" value="{{ $record->id }}" wire:model.live="selectedUserIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </flux:table.cell>
                        <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $record->name }}</flux:table.cell>
                        <flux:table.cell>{{ $record->email ?? '-' }}</flux:table.cell>
                        @unless (in_array($roleName, ['cell_group_leader', 'pastor'], true))
                            <flux:table.cell>{{ $record->user_code }}</flux:table.cell>
                        @endunless
                        <flux:table.cell>{{ $record->department?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell data-col="academic-term-added">
                            <span class="grc-tag grc-academic-term-badge">
                                {{ $record->addedAcademicTerm?->label ?? '-' }}
                            </span>
                        </flux:table.cell>
                        <flux:table.cell>
                            {{ $record->academicTerms->sortByDesc('academic_year_start')->map(fn ($term) => $term->label)->join(', ') ?: '-' }}
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge class="grc-tag" size="sm" :color="$record->status === 'active' ? 'emerald' : 'rose'">
                                {{ ucfirst($record->status) }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                            <flux:dropdown position="bottom">
                                <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                <flux:menu>
                                    <flux:menu.item :href="route('users.qr.show', $record)" target="_blank" icon="qr-code">QR Code</flux:menu.item>
                                    <flux:menu.item wire:click="openViewUserModal({{ $record->id }})" icon="eye">View {{ rtrim($moduleTitle, 's') }} Information</flux:menu.item>
                                    <flux:menu.item
                                        wire:click="openEditModal({{ $record->id }})"
                                        icon="pencil-square"
                                    >Edit</flux:menu.item>
                                    <flux:menu.item
                                        x-on:click="showResetUserPasswordModal = true"
                                        wire:click="confirmResetUserPassword({{ $record->id }})"
                                        icon="key"
                                    >Reset Password</flux:menu.item>
                                    <flux:menu.item
                                        wire:click="confirmResetUserEmail({{ $record->id }})"
                                        icon="envelope"
                                    >Reset Email</flux:menu.item>
                                    <flux:menu.item
                                        x-on:click="showDeleteUserModal = true"
                                        wire:click="confirmDeleteUser({{ $record->id }})"
                                        icon="trash"
                                        variant="danger"
                                    >Delete</flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="9" class="py-0">
                            <x-attendance-empty-state icon="users" title="No records found." />
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <x-attendance-pagination
        :paginator="$records"
        class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
    />
</div>
