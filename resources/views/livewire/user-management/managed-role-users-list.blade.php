<section class="admin-card admin-card-pad mt-4 border-white/10">
    <div class="admin-filters-label">Filters</div>
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
        <div class="grid flex-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name, code, email"
                aria-label="Search users by name, code, or email"
                class="rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
            <x-filter-dropdown
                model="statusFilter"
                :value="$statusFilter"
                :options="[
                    'all' => 'All Status',
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ]"
            />
            <x-filter-dropdown
                model="departmentFilter"
                :value="$departmentFilter"
                :options="collect(['all' => 'All Departments'])->merge($departmentOptions)->all()"
            />
            @if ($canViewAcademicTermFilter)
                <x-filter-dropdown
                    model="termScope"
                    :value="$termScope"
                    :options="$academicTermOptions"
                />
            @endif
        </div>
        <flux:button type="button" size="sm" variant="outline" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
    </div>
</section>

<div class="admin-card admin-table-panel mt-4">
    <div class="overflow-x-auto scrollbar-hide">
        <flux:table class="min-w-full text-sm">
            <flux:table.columns>
                <flux:table.column>
                    <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                </flux:table.column>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Email</flux:table.column>
                <flux:table.column>{{ $roleName === 'student' ? 'Student Number' : 'Employee ID' }}</flux:table.column>
                <flux:table.column>Department</flux:table.column>
                <flux:table.column data-col="academic-term-added">Academic Term Added</flux:table.column>
                <flux:table.column>Academic Term History</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column>Actions</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($records as $record)
                    <flux:table.row wire:key="{{ $roleName }}-row-{{ $record->id }}">
                        <flux:table.cell>
                            <input type="checkbox" value="{{ $record->id }}" wire:model.live="selectedUserIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </flux:table.cell>
                        <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $record->name }}</flux:table.cell>
                        <flux:table.cell>{{ $record->email ?? '-' }}</flux:table.cell>
                        <flux:table.cell>{{ $record->user_code }}</flux:table.cell>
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
                            <span class="grc-tag grc-status-badge {{ $record->status === 'active' ? 'grc-status-active' : 'grc-status-inactive' }}">
                                {{ ucfirst($record->status) }}
                            </span>
                        </flux:table.cell>
                        <flux:table.cell data-col="actions">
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
