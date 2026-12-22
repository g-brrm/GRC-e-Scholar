<div
    x-data="{
        showModal: $wire.entangle('showModal'),
        showDeleteModal: $wire.entangle('showDeleteModal'),
    }"
    class="{{ $embedded ? 'space-y-4' : 'admin-page' }}"
    data-poll-page="renewal-windows"
>
    <div class="{{ $embedded ? 'flex items-center justify-end' : 'admin-header' }}">
        @unless ($embedded)
        <div>
            <flux:heading>Renewal Windows</flux:heading>
            <flux:subheading>Manage scholarship renewal schedules and availability.</flux:subheading>
        </div>
        @endunless

        @if (auth()->user()?->can('renewal.window.manage'))
            <flux:button
                wire:click="openCreateModal"
                x-on:click="showModal = true"
                size="sm"
                variant="primary"
                icon="plus"
                class="w-full justify-center sm:w-auto"
            >
                Add Renewal Window
            </flux:button>
        @endif
    </div>

    @unless ($embedded)
        <flux:separator class="mb-6" />
    @endunless

    <div class="admin-card admin-table-panel">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table id="renewal-windows-table" class="min-w-[650px] sm:min-w-0">
                <flux:table.columns>
                    <flux:table.column>Academic Term</flux:table.column>
                    <flux:table.column>Opens At</flux:table.column>
                    <flux:table.column>Closes At</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    @if (auth()->user()?->can('renewal.window.manage'))
                        <flux:table.column>Actions</flux:table.column>
                    @endif
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($windows as $window)
                        @php
                            $now = now();
                            $isActiveWindow = $window->is_active && $now >= $window->opens_at && $now <= $window->closes_at;
                            $isUpcoming = $window->is_active && $now < $window->opens_at;
                            $statusLabel = $isActiveWindow ? 'Active' : ($isUpcoming ? 'Upcoming' : 'Closed');
                            $statusColor = $isActiveWindow ? 'green' : ($isUpcoming ? 'blue' : 'gray');
                        @endphp

                        <flux:table.row wire:key="renewal-window-row-{{ $window->id }}" data-key="{{ $window->id }}">
                            <flux:table.cell data-col="term" class="min-w-0">
                                <span class="block min-w-0 truncate font-medium">{{ $window->academicTerm?->label ?? '-' }}</span>
                            </flux:table.cell>
                            <flux:table.cell data-col="opens_at" class="whitespace-nowrap">
                                {{ $window->opens_at?->format('M d, Y h:i A') ?? '-' }}
                            </flux:table.cell>
                            <flux:table.cell data-col="closes_at" class="whitespace-nowrap">
                                {{ $window->closes_at?->format('M d, Y h:i A') ?? '-' }}
                            </flux:table.cell>
                            <flux:table.cell data-col="status">
                                <flux:badge class="grc-tag" size="sm" :color="$statusColor">{{ $statusLabel }}</flux:badge>
                            </flux:table.cell>
                            @if (auth()->user()?->can('renewal.window.manage'))
                                <flux:table.cell data-col="actions">
                                    <flux:dropdown position="bottom">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            <flux:menu.item
                                                wire:click="openEditModal({{ $window->id }})"
                                                x-on:click="showModal = true"
                                                icon="pencil-square"
                                            >Edit</flux:menu.item>
                                            <flux:menu.item
                                                wire:click="toggleWindowStatus({{ $window->id }})"
                                                :icon="$window->is_active ? 'pause-circle' : 'check-circle'"
                                            >{{ $window->is_active ? 'Deactivate' : 'Activate' }}</flux:menu.item>
                                            <flux:menu.item
                                                wire:click="confirmDelete({{ $window->id }})"
                                                x-on:click="showDeleteModal = true"
                                                icon="trash"
                                                variant="danger"
                                            >Delete</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            @endif
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="{{ auth()->user()?->can('renewal.window.manage') ? 5 : 4 }}" class="py-0">
                                <x-attendance-empty-state
                                    icon="calendar-days"
                                    title="No renewal windows found."
                                    description="Add a window to make scholarship renewal available to students."
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$windows" />
    </div>

    <flux:modal name="renewal-window-form" wire:model="showModal" :closable="false" class="grc-modal-shell w-full max-w-[95vw] sm:max-w-xl">
        <flux:heading size="lg">
            {{ $isEditing ? 'Edit Renewal Window' : 'Create Renewal Window' }}
        </flux:heading>
        <flux:subheading>
            {{ $isEditing ? 'Update the schedule for this renewal window.' : 'Set the schedule for a new renewal window.' }}
        </flux:subheading>

        <form wire:submit="save" class="mt-6 space-y-5">
            <flux:select wire:model.defer="academicTermId" label="Academic Term" required>
                <option value="">Select an academic term</option>
                @foreach ($academicTerms as $termId => $termLabel)
                    <option value="{{ $termId }}">{{ $termLabel }}</option>
                @endforeach
            </flux:select>
            <flux:error name="academicTermId" />

            <flux:input type="datetime-local" wire:model.defer="opensAt" label="Opens At" required />
            <flux:error name="opensAt" />

            <flux:input type="datetime-local" wire:model.defer="closesAt" label="Closes At" required />
            <flux:error name="closesAt" />

            <flux:checkbox wire:model.defer="isActive" label="Active" />
            <flux:error name="isActive" />

            <div class="flex justify-end gap-2 pt-4">
                <flux:button type="button" wire:click="closeModal" x-on:click="showModal = false" variant="ghost">Cancel</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                    {{ $isEditing ? 'Update Window' : 'Create Window' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="renewal-window-delete" wire:model="showDeleteModal" :closable="false" class="grc-modal-shell w-full max-w-[95vw] sm:max-w-md">
        <flux:heading size="lg">Delete Renewal Window</flux:heading>
        <flux:subheading class="mt-2">Are you sure you want to delete this renewal window? This action cannot be undone.</flux:subheading>

        <div class="flex justify-end gap-2 pt-6">
            <flux:button type="button" wire:click="cancelDelete" x-on:click="showDeleteModal = false" variant="ghost">Cancel</flux:button>
            <flux:button type="button" wire:click="proceedDelete" variant="danger" wire:loading.attr="disabled" wire:target="proceedDelete">Delete</flux:button>
        </div>
    </flux:modal>
</div>
