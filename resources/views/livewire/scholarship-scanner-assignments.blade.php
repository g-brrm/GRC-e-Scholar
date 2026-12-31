<div
    x-data="{
        showRevokeModal: $wire.entangle('showRevokeModal'),
    }"
    class="admin-page"
>
    @unless ($embedded)
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Scholarship Operations</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Scanner Assignments</span>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Scanner Assignments</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Appoint active employees for SA or Housekeeping scanning.</p>
        </div>
        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
            <select
                wire:model="assignmentArea"
                aria-label="Scanner area"
                class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                @foreach ($assignmentAreas as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search employees"
                aria-label="Search employees"
                class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
        </div>
    </div>

    @else
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="lg">Scanner access</flux:heading>
                <flux:subheading>Appoint active employees for SA or Housekeeping scanning.</flux:subheading>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select
                    wire:model="assignmentArea"
                    aria-label="Scanner area"
                    class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    @foreach ($assignmentAreas as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search employees"
                    aria-label="Search employees"
                    class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
            </div>
        </div>
    @endunless

    @error('scanner')
        <div class="mt-4 rounded-xl border border-rose-400/45 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</div>
    @enderror

    <section class="admin-card admin-card-pad mt-4 border-white/10">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <span class="admin-filters-label">Employee accounts</span>
            <div class="flex items-center gap-2">
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    :options="[
                        'active' => 'Active only',
                        'all' => 'All statuses',
                        'inactive' => 'Inactive only',
                    ]"
                />
                <x-filter-clear-button wire:click="clearFilters" />
            </div>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column>Employee</flux:table.column>
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Assignments</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($employees as $employee)
                        @php($assignedAreas = $employee->scholarshipScannerAssignments->pluck('area')->all())
                        <flux:table.row wire:key="scanner-employee-{{ $employee->id }}">
                            <flux:table.cell>
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $employee->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $employee->user_code ?: $employee->email }}</div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $employee->department?->name ?: '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag grc-status-badge {{ $employee->status === 'active' ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    {{ ucfirst($employee->status) }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex max-w-[18rem] flex-nowrap gap-1 overflow-hidden" title="{{ implode(', ', $assignedAreas) ?: 'Not assigned' }}">
                                    @forelse ($assignedAreas as $area)
                                        <span class="grc-tag grc-role-badge inline-flex shrink-0 items-center gap-1">
                                            {{ $area }}
                                        </span>
                                    @empty
                                        <span class="text-zinc-500 dark:text-zinc-400">Not assigned</span>
                                    @endforelse
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        @foreach ($assignedAreas as $area)
                                            <flux:menu.item
                                                x-on:click="showRevokeModal = true"
                                                wire:click="confirmRevokeScanner({{ $employee->id }}, '{{ $area }}')"
                                                icon="x-circle"
                                            >Revoke {{ $area }}</flux:menu.item>
                                        @endforeach

                                        @if ($employee->status === 'active' && ! in_array($assignmentArea, $assignedAreas, true))
                                            <flux:menu.item wire:click="assignScanner({{ $employee->id }})" wire:loading.attr="disabled" wire:target="assignScanner" icon="plus">Assign {{ $assignmentArea }}</flux:menu.item>
                                        @elseif ($employee->status === 'active')
                                            <flux:menu.item icon="check-circle" disabled>Already assigned</flux:menu.item>
                                        @else
                                            <flux:menu.item icon="x-circle" disabled>Inactive account</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-0">
                                <x-attendance-empty-state icon="users" title="No employee accounts found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination
            :paginator="$employees"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>

    <div x-show="showRevokeModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="revoke-scanner-title">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h2 id="revoke-scanner-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Revoke scanner assignment?</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The employee will no longer be assigned to this scholarship scanning area.</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showRevokeModal = false" wire:click="cancelRevokeScanner">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedRevokeScanner" wire:loading.attr="disabled" wire:target="proceedRevokeScanner">Revoke assignment</flux:button>
            </div>
        </div>
    </div>
</div>
