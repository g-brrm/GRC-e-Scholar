<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
        showConfirmApproveModal: false,
    }"
    class="{{ $embedded ? 'space-y-4' : 'admin-page' }}"
>
    @unless ($embedded)
        <div class="flex items-center gap-2 text-sm text-zinc-400">
            <span>Admin</span>
            <flux:icon.chevron-right class="size-4" />
            <span>Review Queues</span>
            <flux:icon.chevron-right class="size-4" />
            <span class="text-zinc-900 dark:text-zinc-100">Advance Duty Requests</span>
        </div>

        <div>
            <flux:heading size="xl">Advance Duty Requests</flux:heading>
            <flux:subheading>{{ $termFilter === 'none' ? 'No active academic term' : ($currentTerm?->label ?? 'All academic terms') }}</flux:subheading>
        </div>
    @endunless

    <section class="admin-card admin-table-panel {{ $embedded ? '' : 'mt-4' }}" data-responsive-table="scroll" aria-labelledby="advance-duty-requests-title">
        <header class="admin-card-head">
            <div>
                <flux:heading id="advance-duty-requests-title" size="lg">Advance Duty Requests</flux:heading>
                <flux:subheading>Review submitted Gratis hour requests here. Planned duty shifts are listed separately below.</flux:subheading>
            </div>
            <flux:badge color="amber">{{ number_format($items->total()) }} pending</flux:badge>
        </header>

        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search scholar name or ID"
                    aria-label="Search advance duty requests by scholar name or ID"
                    class="h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)] sm:max-w-md dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
            </div>
        </div>

        <div class="reference-table-toolbar" data-table-selection-toolbar>
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select advance duty requests on this page">
                    Select page
                </label>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedItemIds) }} selected</span>
                @if ($selectedItemIds !== [])
                    <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearBulkSelection">Clear Selection</flux:button>
                @endif
            </div>
            <x-bulk-action-menu
                :selected-count="count($selectedItemIds)"
                selected-label="advance duty requests"
                single-selection-message="Select at least one more advance duty request to open bulk actions."
            >
                @if ($this->canApprove())
                    <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="openSimpleBulkApproveModal">Approve selected</flux:menu.item>
                @endif
            </x-bulk-action-menu>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror

        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-[58rem] text-sm">
                <flux:table.columns>
                    <flux:table.column class="w-10"></flux:table.column>
                    <flux:table.column>Scholar</flux:table.column>
                    <flux:table.column>Student ID</flux:table.column>
                    <flux:table.column align="center">Hours</flux:table.column>
                    <flux:table.column>Description</flux:table.column>
                    <flux:table.column>Requested</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($items as $item)
                        <flux:table.row wire:key="adq-row-{{ $item->id }}">
                            <flux:table.cell>
                                <input type="checkbox" value="{{ $item->id }}" wire:model.live="selectedItemIds" aria-label="Select advance duty request for {{ $item->user?->name ?? 'scholar' }}" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950">
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->user?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->user_code ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell align="center" class="tabular-nums">
                                {{ $item->hours ? number_format($item->hours, 2) : '—' }}
                            </flux:table.cell>
                            <flux:table.cell class="max-w-xs">
                                <span class="block truncate" title="{{ $item->description ?? '' }}">{{ $item->description ?? '—' }}</span>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                {{ $item->created_at?->format('M d, Y · h:i A') ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" icon="eye">Review</flux:menu.item>
                                        @if ($this->canApprove())
                                            <flux:menu.item wire:click="quickApprove({{ $item->id }})" wire:loading.attr="disabled" wire:target="quickApprove" icon="check-circle">Quick Approve</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-0">
                                <x-attendance-empty-state
                                    icon="arrow-up"
                                    title="No pending advance duty requests."
                                    description="New submitted requests will appear here for review."
                                    class="!min-h-24 !py-4"
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        {{-- Pagination --}}
        <x-attendance-pagination
            :paginator="$items"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </section>

    {{-- Review Modal --}}
    <flux:modal name="advance-duty-review" wire:model="showReviewModal" :closable="false" focusable class="grc-modal-shell max-w-lg">
        @if ($reviewingItem)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Review Advance Duty</flux:heading>
                    <flux:subheading>
                        Review and approve this student's advance duty request.
                    </flux:subheading>
                </div>

                {{-- Student Info --}}
                <x-detail-card title="Student" icon="user" accent="sky">
                    <x-detail-row label="Name" :value="$reviewingItem->user?->name ?? '—'" long />
                    <x-detail-row label="Student ID" :value="$reviewingItem->user?->user_code ?? '—'" />
                    <x-detail-row label="Department" :value="$reviewingItem->user?->department?->name ?? '—'" long />
                </x-detail-card>

                {{-- Duty Details --}}
                <x-detail-card title="Duty details" icon="clock" accent="violet">
                    <x-detail-row label="Hours" :value="$reviewingItem->hours ? number_format($reviewingItem->hours, 2) : '—'" />
                    <x-detail-row label="Description" :value="$reviewingItem->description ?? '—'" long />
                    <x-detail-row label="Requested date" :value="$reviewingItem->created_at?->format('F d, Y') ?? '—'" />
                </x-detail-card>

                {{-- Approve Button --}}
                <div class="pt-2">
                    <flux:button
                        variant="primary"
                        type="button"
                        loading
                        wire:loading.attr="data-flux-loading"
                        wire:target="approve"
                        x-on:click="showConfirmApproveModal = true"
                        class="w-full"
                    >

                        <span>Approve</span>
                    </flux:button>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <flux:modal.close>
                    <flux:button variant="filled" type="button" wire:click="closeReview">
                        Close
                    </flux:button>
                </flux:modal.close>
            </div>
        @endif

        <div
            x-show="showConfirmApproveModal"
            x-cloak
            x-on:click="showConfirmApproveModal = false"
            class="fixed inset-0 z-[90] flex items-center justify-center bg-zinc-950/70 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-label="Approve advance duty request"
        >
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Approve Advance Duty Request</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to approve this advance duty request?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showConfirmApproveModal = false">Cancel</flux:button>
                    <flux:button type="button" variant="primary" x-on:click="$wire.approve(); showConfirmApproveModal = false">Confirm Approval</flux:button>
                </div>
            </div>
        </div>
    </flux:modal>

    <x-confirm-modal
        :show="$showSimpleBulkApproveModal"
        title="Approve Selected Advance Duty Requests"
        confirm-label="Approve Selected"
        confirm-action="confirmSimpleBulkApprove"
        cancel-action="cancelSimpleBulkApprove"
        variant="primary"
    >
        Approve <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedItemIds) }}</strong> selected advance duty request(s)?
    </x-confirm-modal>
</div>
