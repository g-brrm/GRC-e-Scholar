<div class="admin-page min-w-0 space-y-5">
    <x-admin-module-header
        title="My Cell Leaders"
        icon="user-group"
        :description="$churchLabel.' · Submitted cell leaders for Scholarship Office approval.'"
    >
        <x-slot:actions>
            <flux:button
                type="button"
                size="sm"
                variant="primary"
                wire:click="openSubmitModal('manual')"
                icon="plus"
            >
                Add Cell Leader
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="filled"
                wire:click="openSubmitModal('upload')"
                icon="arrow-up-tray"
            >
                Upload CSV
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    @if ($flashMessage)
        <flux:callout variant="success" icon="check-circle">
            {{ $flashMessage }}
        </flux:callout>
    @endif

    {{-- Compact summary strip --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="admin-card admin-card-pad">
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Approved</div>
            <div class="mt-1 text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $approvedCount }}</div>
        </div>
        <div class="admin-card admin-card-pad">
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Pending</div>
            <div class="mt-1 text-xl font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $pendingCount }}</div>
        </div>
        <div class="admin-card admin-card-pad">
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Needs Fix</div>
            <div class="mt-1 text-xl font-bold tabular-nums text-red-600 dark:text-red-400">{{ $returnedCount }}</div>
        </div>
    </div>

    {{-- Submitted Requests History --}}
    <section class="admin-card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Submitted Cell Leaders</h2>
            <select
                wire:model.live="statusFilter"
                class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
            >
                <option value="all">All Statuses</option>
                <option value="pending_review">Waiting Approval</option>
                <option value="approved">Approved</option>
                <option value="returned">Returned</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>

        <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
            @forelse ($requests as $item)
                @php
                    $statusClasses = match ($item->status) {
                        'approved' => 'text-emerald-600 dark:text-emerald-400',
                        'returned' => 'text-red-600 dark:text-red-400',
                        'cancelled' => 'text-zinc-500 dark:text-zinc-400',
                        default => 'text-amber-600 dark:text-amber-400',
                    };
                @endphp
                <div wire:key="leader-req-{{ $item->id }}" class="flex flex-col gap-2 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0 space-y-0.5">
                        <div class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $item->full_name }}</div>
                        <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $item->email }}@if ($item->caregroup_name) · {{ $item->caregroup_name }}@endif
                        </div>
                        @if ($item->status === 'returned' && filled($item->review_remark))
                            <div class="text-xs text-red-600 dark:text-red-400">Remark: {{ $item->review_remark }}</div>
                        @endif
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-xs font-semibold {{ $statusClasses }}">{{ $item->statusLabel() }}</span>
                        @if ($item->status === 'returned')
                            <flux:button type="button" variant="filled" size="xs" wire:click="startEdit({{ $item->id }})">
                                Edit &amp; Resubmit
                            </flux:button>
                        @elseif ($item->status === 'pending_review')
                            <flux:button
                                type="button"
                                variant="ghost"
                                size="xs"
                                wire:click="cancelRequest({{ $item->id }})"
                                wire:confirm="Cancel this cell leader submission?"
                            >
                                Cancel
                            </flux:button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center space-y-3">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">No cell leader submissions yet.</p>
                    <flux:button type="button" variant="primary" size="sm" icon="plus" wire:click="openSubmitModal('manual')">
                        Add Cell Leader
                    </flux:button>
                </div>
            @endforelse
        </div>

        @if ($requests->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $requests->links() }}
            </div>
        @endif
    </section>

    {{-- Submit Cell Leader Modal (explicit spacing independent of Vite build) --}}
    @if ($showSubmitModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-[2px]"
            style="padding: 20px;"
            role="dialog"
            aria-modal="true"
            aria-label="Add Cell Leaders"
            x-data
            x-on:keydown.escape.window="$wire.closeSubmitModal()"
        >
            <button type="button" class="absolute inset-0 cursor-default" aria-label="Close modal" wire:click="closeSubmitModal"></button>

            <div
                class="relative z-10 flex w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-900"
                style="max-height: 88dvh;"
                x-on:click.stop
            >
                {{-- Header --}}
                <div class="flex items-start justify-between gap-3" style="padding: 20px 20px 14px;">
                    <div class="min-w-0" style="display: flex; flex-direction: column; gap: 4px;">
                        <h3 class="text-base font-bold leading-tight text-zinc-900 dark:text-zinc-100">Add Cell Leaders</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Accounts activate after Scholarship Office approval.</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeSubmitModal"
                        aria-label="Close"
                        class="flex size-8 shrink-0 items-center justify-center rounded-full border border-zinc-200 bg-zinc-50 text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700"
                    >
                        &times;
                    </button>
                </div>

                {{-- Full-width 50/50 Segmented Switch --}}
                <div style="padding: 0 20px 16px;">
                    <div class="grid grid-cols-2 rounded-xl border border-zinc-200 bg-zinc-100 p-1 text-xs font-semibold dark:border-zinc-800 dark:bg-zinc-950">
                        <button
                            type="button"
                            wire:click="setMode('manual')"
                            class="rounded-lg transition {{ $mode === 'manual' ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-800 dark:text-zinc-100' : 'text-zinc-500 dark:text-zinc-400' }}"
                            style="padding: 8px 12px;"
                        >
                            Manual Entry{{ count($rows) > 1 ? ' ('.count($rows).')' : '' }}
                        </button>
                        <button
                            type="button"
                            wire:click="setMode('upload')"
                            class="rounded-lg transition {{ $mode === 'upload' ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-800 dark:text-zinc-100' : 'text-zinc-500 dark:text-zinc-400' }}"
                            style="padding: 8px 12px;"
                        >
                            Upload CSV / Excel
                        </button>
                    </div>
                </div>

                {{-- Scrollable Body --}}
                <div class="flex-1 overflow-y-auto" style="padding: 0 20px 20px;">
                    @if ($mode === 'manual')
                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            @error('rows')
                                <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror

                            @foreach ($rows as $index => $row)
                                @php
                                    $rowHasError = $errors->has("rows.{$index}.first_name")
                                        || $errors->has("rows.{$index}.last_name")
                                        || $errors->has("rows.{$index}.email")
                                        || $errors->has("rows.{$index}.middle_name")
                                        || $errors->has("rows.{$index}.contact_no")
                                        || $errors->has("rows.{$index}.caregroup_name");
                                    $isExpanded = $expandedIndex === $index || $rowHasError;
                                    $hasOptional = filled($row['middle_name'] ?? '') || filled($row['contact_no'] ?? '') || filled($row['caregroup_name'] ?? '');
                                    $fullLabel = trim(($row['first_name'] ?? '').' '.($row['last_name'] ?? ''));
                                @endphp

                                @if (! $isExpanded)
                                    <div wire:key="leader-chip-{{ $index }}" class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 dark:border-zinc-800 dark:bg-zinc-950">
                                        <div class="min-w-0">
                                            <div class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $fullLabel !== '' ? $fullLabel : 'Leader '.($index + 1) }}</div>
                                            <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ filled($row['email'] ?? '') ? $row['email'] : 'Tap Edit to finish details' }}</div>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-3 text-xs">
                                            <button type="button" wire:click="expandRow({{ $index }})" class="font-semibold text-sky-600 dark:text-sky-400">Edit</button>
                                            @if (count($rows) > 1)
                                                <button type="button" wire:click="removeRow({{ $index }})" class="font-medium text-red-600 dark:text-red-400">Remove</button>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <div
                                        wire:key="leader-draft-row-{{ $index }}"
                                        x-data="{ openOpt: @js($hasOptional) }"
                                        class="rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950"
                                        style="padding: 16px; display: flex; flex-direction: column; gap: 14px;"
                                    >
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Leader {{ $index + 1 }}</span>
                                            @if (count($rows) > 1)
                                                <button type="button" wire:click="removeRow({{ $index }})" class="text-xs font-medium text-red-600 dark:text-red-400">Remove</button>
                                            @endif
                                        </div>

                                        <div class="grid grid-cols-2" style="gap: 12px;">
                                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                                <flux:input wire:model="rows.{{ $index }}.first_name" label="First name *" placeholder="Juan" size="sm" />
                                                <flux:error name="rows.{{ $index }}.first_name" />
                                            </div>
                                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                                <flux:input wire:model="rows.{{ $index }}.last_name" label="Last name *" placeholder="Dela Cruz" size="sm" />
                                                <flux:error name="rows.{{ $index }}.last_name" />
                                            </div>
                                        </div>

                                        <div style="display: flex; flex-direction: column; gap: 6px;">
                                            <flux:input type="email" wire:model="rows.{{ $index }}.email" label="Active email *" placeholder="juan@church.org" size="sm" />
                                            <flux:error name="rows.{{ $index }}.email" />
                                        </div>

                                        <button
                                            type="button"
                                            x-on:click="openOpt = !openOpt"
                                            class="flex items-center gap-1.5 text-xs font-medium text-zinc-500 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100"
                                            style="padding-top: 2px;"
                                        >
                                            <span x-text="openOpt ? '▾' : '▸'"></span>
                                            <span>Optional details (Middle name, Phone, Caregroup)</span>
                                        </button>

                                        <div x-show="openOpt" x-cloak class="grid grid-cols-2" style="gap: 12px; padding-top: 2px;">
                                            <div class="col-span-2" style="display: flex; flex-direction: column; gap: 6px;">
                                                <flux:input wire:model="rows.{{ $index }}.middle_name" label="Middle name" placeholder="Optional" size="sm" />
                                            </div>
                                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                                <flux:input wire:model="rows.{{ $index }}.contact_no" label="Contact no." placeholder="0917..." size="sm" />
                                            </div>
                                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                                <flux:input wire:model="rows.{{ $index }}.caregroup_name" label="Caregroup" placeholder="e.g. Youth A" size="sm" />
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach

                            <button
                                type="button"
                                wire:click="addRow"
                                class="w-full rounded-xl border border-dashed border-zinc-300 bg-transparent px-3 py-2.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800/50"
                            >
                                + Add another leader
                            </button>
                        </div>
                    @else
                        <div class="space-y-3">
                            <div class="space-y-3 rounded-xl border-2 border-dashed border-zinc-300 bg-zinc-50 p-5 text-center dark:border-zinc-700 dark:bg-zinc-950">
                                <div class="space-y-1">
                                    <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Choose Excel or CSV</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">.xlsx, .xls, or .csv · Max 2 MB / 50 rows</div>
                                </div>
                                <div class="text-left">
                                    <flux:input type="file" wire:model="importFile" accept=".csv,.txt,.xlsx,.xls" />
                                    <flux:error name="importFile" />
                                </div>
                                <div class="flex justify-center">
                                    <flux:button type="button" variant="filled" size="xs" wire:click="downloadTemplate" icon="arrow-down-tray">
                                        Download Template
                                    </flux:button>
                                </div>
                            </div>

                            <div class="space-y-1 rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-xs text-zinc-500 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-400">
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">Required columns</div>
                                <div><code>first_name</code>, <code>last_name</code>, <code>email</code></div>
                                <div>You’ll review every row before anything is sent for approval.</div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Sticky 2-Button Footer --}}
                <div class="flex items-center border-t border-zinc-200 bg-white sm:justify-end dark:border-zinc-800 dark:bg-zinc-900" style="padding: 16px 20px; gap: 12px;">
                    @if ($mode === 'manual')
                        <flux:button type="button" variant="filled" size="sm" class="flex-1 sm:flex-none" wire:click="closeSubmitModal">
                            Cancel
                        </flux:button>
                        <flux:button
                            type="button"
                            variant="primary"
                            size="sm"
                            class="sm:flex-none"
                            style="flex: 1.6;"
                            wire:click="submitList"
                            wire:loading.attr="disabled"
                            wire:target="submitList"
                        >
                            {{ count($rows) === 1 ? 'Submit for Approval' : 'Submit '.count($rows).' Leaders' }}
                        </flux:button>
                    @else
                        <flux:button type="button" variant="filled" size="sm" class="flex-1 sm:flex-none" wire:click="closeSubmitModal">
                            Close
                        </flux:button>
                        <flux:button
                            type="button"
                            variant="primary"
                            size="sm"
                            class="sm:flex-none"
                            style="flex: 1.6;"
                            wire:click="loadImportFile"
                            wire:loading.attr="disabled"
                            wire:target="loadImportFile,importFile"
                        >
                            Preview Rows
                        </flux:button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Edit Returned Modal (same bottom-sheet / centered dialog pattern) --}}
    @if ($editingId !== null)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-[2px]"
            style="padding: 20px;"
            role="dialog"
            aria-modal="true"
            aria-label="Fix and Resubmit Cell Leader"
            x-data
            x-on:keydown.escape.window="$wire.closeEdit()"
        >
            <button type="button" class="absolute inset-0 cursor-default" aria-label="Close modal" wire:click="closeEdit"></button>

            <div
                class="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-900"
                x-on:click.stop
            >
                <div class="flex items-start justify-between gap-3" style="padding: 20px 20px 14px;">
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Fix &amp; Resubmit</h3>
                    <button
                        type="button"
                        wire:click="closeEdit"
                        aria-label="Close"
                        class="flex size-8 shrink-0 items-center justify-center rounded-full border border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300"
                    >
                        &times;
                    </button>
                </div>

                <div class="grid grid-cols-2" style="padding: 0 20px 20px; gap: 12px;">
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <flux:input wire:model="editFirstName" label="First name *" size="sm" />
                        <flux:error name="editFirstName" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <flux:input wire:model="editLastName" label="Last name *" size="sm" />
                        <flux:error name="editLastName" />
                    </div>
                    <div class="col-span-2" style="display: flex; flex-direction: column; gap: 6px;">
                        <flux:input type="email" wire:model="editEmail" label="Active email *" size="sm" />
                        <flux:error name="editEmail" />
                    </div>
                    <div class="col-span-2" style="display: flex; flex-direction: column; gap: 6px;">
                        <flux:input wire:model="editMiddleName" label="Middle name" placeholder="Optional" size="sm" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <flux:input wire:model="editContactNo" label="Contact no." placeholder="Optional" size="sm" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <flux:input wire:model="editCaregroupName" label="Caregroup" placeholder="Optional" size="sm" />
                    </div>
                </div>

                <div class="flex items-center border-t border-zinc-200 sm:justify-end dark:border-zinc-800" style="padding: 16px 20px; gap: 12px;">
                    <flux:button type="button" variant="filled" size="sm" class="flex-1 sm:flex-none" wire:click="closeEdit">Cancel</flux:button>
                    <flux:button type="button" variant="primary" size="sm" class="sm:flex-none" style="flex: 1.6;" wire:click="resubmit">Save &amp; Resubmit</flux:button>
                </div>
            </div>
        </div>
    @endif
</div>
