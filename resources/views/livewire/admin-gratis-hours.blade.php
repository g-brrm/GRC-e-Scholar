<div
    x-data="{
        showModal: $wire.entangle('showModal'),
        showDeleteModal: $wire.entangle('showDeleteModal'),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
    }"
    class="space-y-6"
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
            gap: 4px !important;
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

        .gh-duty-beadle_credit {
            background: rgba(251, 146, 60, 0.14) !important;
            color: #fdba74 !important;
        }

        :root:not(.dark) .gh-duty-regular_duty {
            background: #dbeafe !important;
            color: #1d4ed8 !important;
        }

        :root:not(.dark) .gh-duty-advance_duty {
            background: #f3e8ff !important;
            color: #7c3aed !important;
        }

        :root:not(.dark) .gh-duty-beadle_credit {
            background: #ffedd5 !important;
            color: #c2410c !important;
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
        <span>Gratis Hours</span>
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
        <button
            type="button"
            wire:click="openCreateModal"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
        >
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Add Entry</span>
        </button>
    </div>

    {{-- Main Section --}}
    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Gratis Hour Entries</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Manage and verify student gratis hour entries.</p>
        </header>

        {{-- Filters --}}
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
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
                        'beadle_credit' => 'Beadle Credit',
                    ]"
                />
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Student Name</th>
                        <th class="px-4 py-3 text-left">Code</th>
                        <th class="px-4 py-3 text-right">Hours</th>
                        <th class="px-4 py-3 text-left">Duty Type</th>
                        <th class="px-4 py-3 text-left">Description</th>
                        <th class="px-4 py-3 text-center">Verified</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($entries as $entry)
                        <tr wire:key="gh-row-{{ $entry->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $entry->user?->name ?? 'Deleted User' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $entry->user?->user_code ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ number_format((float) $entry->hours, 2) }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="gh-duty-badge gh-duty-{{ $entry->duty_type }}">
                                    {{ $entry->dutyTypeLabel() }}
                                </span>
                            </td>
                            <td class="max-w-xs truncate px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $entry->description ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($entry->verified_at)
                                    <span class="gh-badge gh-badge-verified">
                                        <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                        <span>Verified</span>
                                    </span>
                                @else
                                    <span class="gh-badge gh-badge-unverified">
                                        <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                        <span>Unverified</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if ($entry->verified_at)
                                        <button
                                            type="button"
                                            wire:click="unverifyEntry({{ $entry->id }})"
                                            class="inline-flex items-center gap-1 rounded-lg border border-amber-300 px-2.5 py-1.5 text-xs font-semibold text-amber-600 transition hover:bg-amber-50 dark:border-amber-700 dark:text-amber-400 dark:hover:bg-amber-900/20"
                                            title="Remove verification"
                                        >
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                            <span>Unverify</span>
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="verifyEntry({{ $entry->id }})"
                                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-500/10 px-2.5 py-1.5 text-xs font-semibold text-emerald-600 transition hover:bg-emerald-500/20 dark:text-emerald-400 dark:hover:bg-emerald-500/20"
                                            title="Verify entry"
                                        >
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                            <span>Verify</span>
                                        </button>
                                    @endif
                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $entry->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-zinc-300 px-2.5 py-1.5 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-800"
                                        title="Edit entry"
                                    >
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                        </svg>
                                        <span>Edit</span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="confirmDelete({{ $entry->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-rose-300 px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-700 dark:text-rose-400 dark:hover:bg-rose-900/20"
                                        title="Delete entry"
                                    >
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                        <span>Delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No gratis hour entries found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $entries->links() }}
        </div>
    </section>

    {{-- Create/Edit Modal --}}
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-2xl items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                        {{ $editingEntryId !== null ? 'Edit Entry' : 'Add Entry' }}
                    </h3>
                    <button
                        type="button"
                        class="text-2xl leading-none text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100"
                        x-on:click="showModal = false"
                        wire:click="closeModal"
                    >
                        &times;
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="space-y-5 px-5 py-4 sm:px-6">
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

                    {{-- Duty Type --}}
                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            Duty Type <span class="text-rose-500">*</span>
                        </label>
                        <select
                            wire:model="dutyType"
                            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                            <option value="regular_duty">Regular Duty</option>
                            <option value="advance_duty">Advance Duty</option>
                            <option value="beadle_credit">Beadle Credit</option>
                        </select>
                        @error('dutyType')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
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
                            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        ></textarea>
                        @error('description')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end gap-2 border-t border-zinc-200 px-5 py-4 dark:border-zinc-700 sm:px-6">
                    <button
                        type="button"
                        class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200"
                        x-on:click="showModal = false"
                        wire:click="closeModal"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="save"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        <span>{{ $editingEntryId !== null ? 'Update' : 'Save' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-md items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white p-6 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-rose-500/15">
                        <svg class="size-5 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Delete Entry</h3>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">
                            Are you sure you want to delete this gratis hour entry? This action cannot be undone.
                        </p>
                    </div>
                </div>
                <div class="mt-6 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200"
                        x-on:click="showDeleteModal = false"
                        wire:click="$set('showDeleteModal', false)"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="proceedDelete"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-500"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                        <span>Delete</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
