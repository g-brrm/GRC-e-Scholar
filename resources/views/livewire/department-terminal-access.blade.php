<div
    x-data="{
        showAccessConfirmationModal: $wire.entangle('showAccessConfirmationModal'),
    }"
    class="{{ $embedded ? 'space-y-4' : 'admin-page' }}"
>
    @unless ($embedded)
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Department Terminal Access</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>
    @endunless

    <div class="flex items-center justify-between gap-4">
        @unless ($embedded)
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Department Terminal Access</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Grant or revoke delegated attendance terminal access for employees.</p>
        </div>
        @endunless
        <div @class([
            'rounded-xl border px-4 py-2 text-xs font-medium',
            'ml-auto' => $embedded,
            'border-rose-300/60 bg-rose-500/10 text-rose-700 dark:border-rose-500/40 dark:text-rose-300' => $isDepartmentDelegateCapReached,
            'border-zinc-200 bg-white text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300' => ! $isDepartmentDelegateCapReached,
        ])>
            {{ $delegateCapLabel }}
        </div>
    </div>

    @if ($notice)
        @php
            $noticeClasses = $noticeType === 'success'
                ? 'border-emerald-300/60 bg-emerald-500/10 text-emerald-700 dark:border-emerald-500/40 dark:text-emerald-300'
                : 'border-rose-300/60 bg-rose-500/10 text-rose-700 dark:border-rose-500/40 dark:text-rose-300';
        @endphp

        <div class="flex items-center justify-between gap-3 rounded-xl border px-4 py-2 text-sm font-medium {{ $noticeClasses }}">
            <span>{{ $notice }}</span>
            <flux:button type="button" size="xs" variant="ghost" wire:click="dismissNotice">Dismiss</flux:button>
        </div>
    @endif

    <section class="admin-card admin-card-pad mt-4 border-white/10">
        <span class="sr-only">Employee Delegates</span>
        <div class="admin-filters-label">Filters</div>
        <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
            <div class="grid flex-1 gap-3 md:grid-cols-2 xl:grid-cols-4 {{ $canViewAllDepartments ? 'md:col-span-4' : 'md:col-span-3' }}">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name, code, email"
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
            @if ($canViewAllDepartments)
                <x-filter-dropdown
                    model="departmentFilter"
                    :value="$departmentFilter"
                    :options="collect(['all' => 'All Departments'])->merge($departmentOptions)->all()"
                />
            @endif
            <x-filter-dropdown
                model="accessFilter"
                :value="$accessFilter"
                :options="[
                    'all' => 'All Access States',
                    'granted' => 'Granted',
                    'not_granted' => 'Not Granted',
                ]"
            />
            </div>
            <flux:button type="button" size="sm" variant="outline" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>Name</flux:table.column>
                        <flux:table.column>Employee ID</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Role</flux:table.column>
                        <flux:table.column>Terminal Access</flux:table.column>
                        <flux:table.column>Updated</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($records as $record)
                        @php($hasAccess = $record->hasDirectPermission('attendance.terminal.use'))

                        <flux:table.row wire:key="delegate-row-{{ $record->id }}">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $record->name }}</flux:table.cell>
                            <flux:table.cell>{{ $record->user_code }}</flux:table.cell>
                            <flux:table.cell>{{ $record->department?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex max-w-[18rem] flex-nowrap gap-1 overflow-hidden" title="{{ $record->roles->pluck('name')->implode(', ') ?: '-' }}">
                                    @forelse ($record->roles as $role)
                                        <span class="grc-tag grc-role-badge shrink-0">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">-</span>
                                    @endforelse
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag grc-status-badge {{ $hasAccess ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    {{ $hasAccess ? 'Granted' : 'Not Granted' }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>{{ optional($record->updated_at)->format('M d, Y h:i A') ?? '-' }}</flux:table.cell>
                            <flux:table.cell data-col="actions">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        @if (! $hasAccess)
                                            <flux:menu.item
                                                x-on:click="showAccessConfirmationModal = true"
                                                wire:click="confirmGrantAccess({{ $record->id }})"
                                                icon="check-circle"
                                            >Grant Access</flux:menu.item>
                                        @else
                                            <flux:menu.item
                                                x-on:click="showAccessConfirmationModal = true"
                                                wire:click="confirmRevokeAccess({{ $record->id }})"
                                                icon="x-circle"
                                                variant="danger"
                                            >Revoke Access</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-0">
                                <x-attendance-empty-state icon="lock-closed" title="No employee records found." />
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

    <div x-show="showAccessConfirmationModal" x-cloak class="grc-modal-backdrop z-[60]">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Confirm Terminal Access Action</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                {{ $pendingAccessAction === 'grant' ? 'Grant attendance terminal access to this employee?' : 'Revoke attendance terminal access from this employee?' }}
            </p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showAccessConfirmationModal = false" wire:click="cancelAccessConfirmation">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedAccessConfirmation">
                    <span>Confirm</span>
                </flux:button>
            </div>
        </div>
    </div>
</div>

