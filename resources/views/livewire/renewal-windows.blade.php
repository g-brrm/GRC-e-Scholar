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
    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Renewal Windows</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Renewal Windows</h1>
        <flux:button
            variant="primary"
            x-on:click="showModal = true; closeOpenActionMenus()"
            wire:click="openCreateModal"
        >
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" />
            </svg>
            New Renewal Window
        </flux:button>
    </div>

    {{-- Table Card --}}
    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Renewal Windows</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Manage enrollment renewal windows and their schedules.</p>
        </header>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Academic Term</th>
                        <th class="px-4 py-3 text-left">Opens At</th>
                        <th class="px-4 py-3 text-left">Closes At</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($windows as $window)
                        @php
                            $now = now();
                            $isActiveWindow = $window->is_active && $now >= $window->opens_at && $now <= $window->closes_at;
                            $isUpcoming = $window->is_active && $now < $window->opens_at;
                            $isClosed = ! $window->is_active || $now > $window->closes_at;

                            $statusLabel = $isActiveWindow ? 'Active' : ($isUpcoming ? 'Upcoming' : 'Closed');
                            $statusColor = $isActiveWindow ? 'emerald' : ($isUpcoming ? 'blue' : 'zinc');
                        @endphp
                        <tr wire:key="renewal-window-row-{{ $window->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $window->academicTerm?->label ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $window->opens_at?->format('M d, Y h:i A') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $window->closes_at?->format('M d, Y h:i A') ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <flux:badge :color="$statusColor" size="sm">
                                    {{ $statusLabel }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3">
                                <details class="table-action-dropdown" name="renewal-window-actions">
                                    <summary class="table-action-trigger">
                                        <span>Actions</span>
                                        <svg class="table-action-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </summary>
                                    <div class="table-action-menu">
                                        <button
                                            type="button"
                                            class="table-action-item table-action-item-info"
                                            x-on:click="showModal = true; closeOpenActionMenus()"
                                            wire:click="openEditModal({{ $window->id }})"
                                        >
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            class="table-action-item table-action-item-danger"
                                            x-on:click="showDeleteModal = true; closeOpenActionMenus()"
                                            wire:click="confirmDelete({{ $window->id }})"
                                        >
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Delete
                                        </button>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No renewal windows found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $windows->links() }}
        </div>
    </section>

    {{-- Create / Edit Modal --}}
    <flux:modal name="renewal-window-form" :show="$showModal" focusable class="max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">
                    {{ $isEditing ? 'Edit Renewal Window' : 'Create Renewal Window' }}
                </flux:heading>
                <flux:subheading>
                    {{ $isEditing ? 'Update the schedule for this renewal window.' : 'Set the schedule for a new renewal window.' }}
                </flux:subheading>
            </div>

            <div class="space-y-4">
                {{-- Academic Term --}}
                <div>
                    <flux:field>
                        <flux:label>Academic Term</flux:label>
                        <select
                            wire:model.defer="academicTermId"
                            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                            <option value="">Select an academic term</option>
                            @foreach ($academicTerms as $termId => $termLabel)
                                <option value="{{ $termId }}">{{ $termLabel }}</option>
                            @endforeach
                        </select>
                        <flux:error name="academicTermId" />
                    </flux:field>
                </div>

                {{-- Opens At --}}
                <div>
                    <flux:field>
                        <flux:label>Opens At</flux:label>
                        <flux:input type="datetime-local" wire:model.defer="opensAt" />
                        <flux:error name="opensAt" />
                    </flux:field>
                </div>

                {{-- Closes At --}}
                <div>
                    <flux:field>
                        <flux:label>Closes At</flux:label>
                        <flux:input type="datetime-local" wire:model.defer="closesAt" />
                        <flux:error name="closesAt" />
                    </flux:field>
                </div>

                {{-- Is Active Toggle --}}
                <div>
                    <flux:field>
                        <label class="inline-flex items-center gap-3">
                            <input type="checkbox" wire:model.defer="isActive" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Active</span>
                        </label>
                        <flux:error name="isActive" />
                    </flux:field>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" type="button" wire:click="closeModal">
                        Cancel
                    </flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    @if ($isEditing)
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20h9" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z" />
                        </svg>
                        <span>Update Window</span>
                    @else
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" />
                        </svg>
                        <span>Create Window</span>
                    @endif
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
        <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Renewal Window</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this renewal window? This action cannot be undone.</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteModal = false" wire:click="cancelDelete">Cancel</button>
                <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDelete">Delete</button>
            </div>
        </div>
    </div>
</div>
