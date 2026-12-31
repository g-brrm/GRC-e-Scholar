<div
    x-data="{
        showModal: $wire.entangle('showModal'),
        showDeleteModal: $wire.entangle('showDeleteModal'),
    }"
    class="admin-page"
>
    <style>
        .gh-filters {
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
        }

        .gh-filter-search,
        .gh-filter-status,
        .gh-filter-duty-type {
            width: 100% !important;
            height: 40px !important;
        }

        @media (min-width: 768px) {
            .gh-filters {
                flex-direction: row !important;
                align-items: center !important;
            }

            .gh-filter-search {
                flex: 1 1 auto !important;
                min-width: 280px !important;
            }

            .gh-filter-status {
                width: 200px !important;
                flex: 0 0 200px !important;
            }

            .gh-filter-duty-type {
                width: 220px !important;
                flex: 0 0 220px !important;
            }
        }

        .gh-badge {
            display: inline-flex !important;
            align-items: center !important;
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
        }

        .gh-badge-verified {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .gh-badge-unverified {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        :root:not(.dark) .gh-badge-verified {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .gh-badge-unverified {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        .gh-duty-badge {
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
        }

        .gh-duty-regular_duty {
            background: rgba(56, 189, 248, 0.14) !important;
            color: #7dd3fc !important;
        }

        .gh-duty-advance_duty {
            background: rgba(168, 85, 247, 0.14) !important;
            color: #c084fc !important;
        }

        .gh-duty-legacy {
            background: rgba(148, 163, 184, 0.14) !important;
            color: #cbd5e1 !important;
        }

        :root:not(.dark) .gh-duty-regular_duty {
            background: #dbeafe !important;
            color: #1d4ed8 !important;
        }

        :root:not(.dark) .gh-duty-advance_duty {
            background: #f3e8ff !important;
            color: #7c3aed !important;
        }

        :root:not(.dark) .gh-duty-legacy {
            background: #f1f5f9 !important;
            color: #475569 !important;
        }

        .gh-user-option {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            width: 100% !important;
            padding: 8px 12px !important;
            border-radius: 8px !important;
            font-size: 14px !important;
            text-align: left !important;
            transition: background 0.15s !important;
            cursor: pointer !important;
        }

        .gh-user-option:hover {
            background: rgba(56, 189, 248, 0.1) !important;
        }

        .gh-user-option.is-selected {
            background: rgba(56, 189, 248, 0.18) !important;
            font-weight: 600 !important;
        }
    </style>

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span>Gratis Hours Management</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Management</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Gratis Hours Management</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
        <flux:button
            type="button"
            size="sm"
            variant="primary"
            icon="plus"
            x-on:click="showModal = true"
            wire:click="openCreateModal"
        >
            <span>Add Entry</span>
        </flux:button>
    </div>

    {{-- Main Section --}}
    <section class="admin-card admin-card-pad mt-4 border-white/10">
        <div class="admin-filters-label">Filters</div>
        {{-- Filters --}}
        <div>
            <div class="gh-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    class="gh-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    containerClass="gh-filter-status"
                    :options="[
                        'all' => 'All Status',
                        'verified' => 'Verified',
                        'unverified' => 'Unverified',
                    ]"
                />
                <x-filter-dropdown
                    model="dutyTypeFilter"
                    :value="$dutyTypeFilter"
                    containerClass="gh-filter-duty-type"
                    :options="[
                        'all' => 'All Duty Types',
                        'regular_duty' => 'Regular Duty',
                        'advance_duty' => 'Advance Duty',
                    ]"
                />
            </div>
        </div>
    </section>

        {{-- Table --}}
    <div class="admin-card admin-table-panel mt-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-5 py-2.5 dark:border-zinc-800">
            <label class="inline-flex min-h-8 items-center gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select unverified entries on this page">
                Select unverified on page
            </label>
            <div class="flex items-center gap-2">
                <span class="text-xs tabular-nums text-zinc-500 dark:text-zinc-400">{{ count($selectedItemIds) }} selected</span>
                @can('gratis.hours.verify')
                    <flux:button size="xs" variant="outline" icon="check-badge" wire:click="verifyAllPending" wire:loading.attr="disabled" wire:target="verifyAllPending">Verify all pending</flux:button>
                @endcan
            </div>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>Student Name</flux:table.column>
                        <flux:table.column>Code</flux:table.column>
                        <flux:table.column align="end">Hours</flux:table.column>
                        <flux:table.column>Duty Type</flux:table.column>
                        <flux:table.column>Description</flux:table.column>
                        <flux:table.column align="center">Verified</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($entries as $entry)
                        <flux:table.row wire:key="gh-row-{{ $entry->id }}">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                <div class="flex items-center gap-2.5">
                                    @if (! $entry->verified_at && $entry->duty_type !== 'beadle_credit')
                                        <input type="checkbox" value="{{ $entry->id }}" wire:model.live="selectedItemIds" aria-label="Select entry for {{ $entry->user?->name ?? 'student' }}" class="size-4 shrink-0 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950">
                                    @endif
                                    <span>{{ $entry->user?->name ?? 'Deleted User' }}</span>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="tabular-nums">
                                {{ $entry->user?->user_code ?? '-' }}
                            </flux:table.cell>
                            <flux:table.cell align="end" class="font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">
                                {{ number_format((float) $entry->hours, 2) }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag gh-duty-badge gh-duty-{{ $entry->duty_type === 'beadle_credit' ? 'legacy' : $entry->duty_type }}">
                                    {{ $entry->dutyTypeLabel() }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell class="max-w-xs truncate">
                                {{ $entry->description ?? '-' }}
                            </flux:table.cell>
                            <flux:table.cell align="center">
                                @if ($entry->verified_at)
                                    <span class="grc-tag gh-badge gh-badge-verified">Verified</span>
                                @else
                                    <span class="grc-tag gh-badge gh-badge-unverified">Unverified</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                @if ($entry->duty_type === 'beadle_credit')
                                    <span class="text-xs text-zinc-500">Historical record</span>
                                @else
                                    <flux:dropdown position="bottom">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            @if ($entry->verified_at)
                                                <flux:menu.item wire:click="unverifyEntry({{ $entry->id }})" wire:loading.attr="disabled" wire:target="unverifyEntry" icon="x-circle">Unverify</flux:menu.item>
                                            @else
                                                <flux:menu.item wire:click="verifyEntry({{ $entry->id }})" wire:loading.attr="disabled" wire:target="verifyEntry" icon="check-circle">Verify</flux:menu.item>
                                            @endif
                                            <flux:menu.item wire:click="openEditModal({{ $entry->id }})" icon="pencil-square">Edit</flux:menu.item>
                                            <flux:menu.item wire:click="confirmDelete({{ $entry->id }})" icon="trash" variant="danger">Delete</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-0">
                                <x-attendance-empty-state icon="clock" title="No gratis hour entries found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination
            :paginator="$entries"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>

    <x-bulk-action-menu :selected-count="count($selectedItemIds)" selected-label="entries" deselect-action="clearBulkSelection">
        <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="bulkVerifySelected" wire:loading.attr="disabled" wire:target="bulkVerifySelected">Verify selected</flux:menu.item>
        <flux:menu.item as="button" type="button" icon="check-badge" class="w-full cursor-pointer" wire:click="verifyAllPending" wire:loading.attr="disabled" wire:target="verifyAllPending">Verify all pending</flux:menu.item>
    </x-bulk-action-menu>

    {{-- Create/Edit Modal --}}
    <div x-show="showModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-2xl">
            <div class="grc-modal-shell">
                {{-- Modal Header --}}
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                        {{ $editingEntryId !== null ? 'Edit Entry' : 'Add Entry' }}
                    </h3>
                </div>

                {{-- Modal Body --}}
                <div class="grc-modal-body space-y-5">
                    {{-- User Selector --}}
                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            Student <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            wire:model.live.debounce.200ms="userSearch"
                            placeholder="Search student by name or code..."
                            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                        @error('userId')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                        <div class="mt-2 max-h-48 space-y-1 overflow-y-auto rounded-lg border border-zinc-200 p-1 dark:border-zinc-700">
                            @if (count($students) === 0)
                                <p class="px-3 py-4 text-center text-sm text-zinc-400">Type to search for students.</p>
                            @else
                                @foreach ($students as $student)
                                    <button
                                        type="button"
                                        wire:click="$set('userId', {{ $student->id }})"
                                        class="gh-user-option {{ (string) $student->id === $userId ? 'is-selected' : '' }}"
                                    >
                                        <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $student->name }}</span>
                                        <span class="text-xs text-zinc-400">{{ $student->user_code }}</span>
                                    </button>
                                @endforeach
                            @endif
                        </div>
                    </div>

                    {{-- Hours --}}
                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            Hours <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="9999.99"
                            wire:model="hours"
                            placeholder="0.00"
                            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                        @error('hours')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Assigned duty type</p>
                        @if ($selectedDutyAssignment)
                            <p class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedDutyAssignment->label() }}{{ $selectedDutyAssignment->duty_type === 'beadle' ? ' Credit' : '' }}</p>
                            @if ($selectedDutyAssignment->duty_type === 'regular_duty')
                                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $selectedDutyAssignment->batch?->label() }} · {{ $selectedDutyAssignment->batch?->starts_on?->format('M d, Y') }} – {{ $selectedDutyAssignment->batch?->ends_on?->format('M d, Y') }}</p>
                            @elseif ($selectedDutyAssignment->duty_type === 'advance_duty')
                                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Department paper {{ $selectedDutyAssignment->paper_reference }}</p>
                            @endif
                        @else
                            <p class="mt-1 text-sm text-amber-700 dark:text-amber-300">No assignment found for this term. Assign the student before adding new hours.</p>
                        @endif
                    </div>

                    {{-- Description --}}
                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            Description
                        </label>
                        <textarea
                            wire:model="description"
                            placeholder="Optional notes about this entry..."
                            rows="3"
                            maxlength="1000"
                            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        ></textarea>
                        @error('description')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="grc-modal-footer">
                    <flux:button
                        type="button"
                        variant="ghost"
                        x-on:click="showModal = false"
                        wire:click="closeModal"
                    >
                        Cancel
                    </flux:button>
                    <flux:button
                        variant="primary"
                        type="button"
                        wire:click="save"
                        wire:loading.attr="disabled"
                        wire:target="save"
                    >

                        <span>{{ $editingEntryId !== null ? 'Update' : 'Save' }}</span>
                    </flux:button>
                </div>
            </div>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDeleteModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-md">
            <div class="grc-modal-shell grc-modal-confirm-shell">
                <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Delete Entry</h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    Are you sure you want to delete this gratis hour entry? This action cannot be undone.
                </p>
                <div class="mt-6 flex items-center justify-end gap-2">
                    <flux:button
                        type="button"
                        variant="ghost"
                        x-on:click="showDeleteModal = false"
                        wire:click="$set('showDeleteModal', false)"
                    >
                        Cancel
                    </flux:button>
                    <flux:button
                        variant="danger"
                        type="button"
                        wire:click="proceedDelete"
                        wire:loading.attr="disabled"
                        wire:target="proceedDelete"
                    >
                        <span>Delete</span>
                    </flux:button>
                </div>
            </div>
        </div>
    </div>
</div>
