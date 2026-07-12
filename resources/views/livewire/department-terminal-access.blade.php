<div
    x-data="{
        showAccessConfirmationModal: $wire.entangle('showAccessConfirmationModal'),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
    }"
    class="space-y-6"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Department Terminal Access</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Department Terminal Access</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Grant or revoke delegated attendance terminal access for employees.</p>
        </div>
        <div @class([
            'rounded-xl border px-4 py-2 text-xs font-medium',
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
            <button type="button" class="font-semibold hover:text-white" wire:click="dismissNotice">Dismiss</button>
        </div>
    @endif

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Employee Delegates</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Only employee accounts can receive direct terminal access.</p>
        </header>

        <div class="grid gap-3 border-b border-zinc-200 px-5 py-3 md:grid-cols-4 dark:border-zinc-800">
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
            <div class="{{ $canViewAllDepartments ? 'md:col-span-4' : 'md:col-span-3' }}">
                <button type="button" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800" wire:click="clearFilters">Clear Filters</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">User Code</th>
                        <th class="px-4 py-3 text-left">Department</th>
                        <th class="px-4 py-3 text-left">Role</th>
                        <th class="px-4 py-3 text-left">Terminal Access</th>
                        <th class="px-4 py-3 text-left">Updated</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($records as $record)
                        @php($hasAccess = $record->hasDirectPermission('attendance.terminal.use'))

                        <tr wire:key="delegate-row-{{ $record->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $record->name }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $record->user_code }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $record->department?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($record->roles as $role)
                                        <span class="grc-role-badge">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="grc-status-badge {{ $hasAccess ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    @if ($hasAccess)
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                    @else
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                    @endif
                                    {{ $hasAccess ? 'Granted' : 'Not Granted' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ optional($record->updated_at)->format('M d, Y h:i A') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <details class="table-action-dropdown" name="delegate-actions">
                                    <summary class="table-action-trigger">
                                        <span>Actions</span>
                                        <svg class="table-action-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </summary>
                                    <div class="table-action-menu">
                                        @if (! $hasAccess)
                                            <button
                                                type="button"
                                                class="table-action-item table-action-item-success"
                                                x-on:click="showAccessConfirmationModal = true; closeOpenActionMenus()"
                                                wire:click="confirmGrantAccess({{ $record->id }})"
                                            >
                                                <svg class="table-action-item-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.53-9.47a.75.75 0 0 0-1.06-1.06L9 10.94 7.53 9.47a.75.75 0 1 0-1.06 1.06l2 2a.75.75 0 0 0 1.06 0l4-4Z" clip-rule="evenodd" />
                                                </svg>
                                                Grant Access
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                class="table-action-item table-action-item-danger"
                                                x-on:click="showAccessConfirmationModal = true; closeOpenActionMenus()"
                                                wire:click="confirmRevokeAccess({{ $record->id }})"
                                            >
                                                <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-12.728 12.728M5.636 5.636l12.728 12.728" />
                                                </svg>
                                                Revoke Access
                                            </button>
                                        @endif
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No employee records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $records->links() }}
        </div>
    </section>

    <div x-show="showAccessConfirmationModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
        <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Confirm Terminal Access Action</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                {{ $pendingAccessAction === 'grant' ? 'Grant attendance terminal access to this employee?' : 'Revoke attendance terminal access from this employee?' }}
            </p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showAccessConfirmationModal = false" wire:click="cancelAccessConfirmation">Cancel</button>
                <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedAccessConfirmation">Confirm</button>
            </div>
        </div>
    </div>
</div>

