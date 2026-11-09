<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
    }"
    class="admin-page"
>
    <style>
        .faq-filters {
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
        }

        .faq-filter-search {
            width: 100% !important;
            height: 40px !important;
        }

        @media (min-width: 768px) {
            .faq-filters {
                flex-direction: row !important;
                align-items: center !important;
            }

            .faq-filter-search {
                flex: 1 1 auto !important;
                min-width: 280px !important;
            }
        }

        .bcq-badge {
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
        }

        .bcq-badge-pending {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        :root:not(.dark) .bcq-badge-pending {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }
    </style>

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span>Review Queues</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Beadle Credit Approval Queue</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-zinc-100">Beadle Credit Approval Queue</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    {{-- Main Section --}}
    <section class="admin-card mt-4">
        <header class="admin-card-head">
            <h2 class="admin-card-title">Pending Approvals</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and approve beadle credit submissions by students.</p>
        </header>

        {{-- Search --}}
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="faq-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    class="faq-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
            </div>
        </div>

        {{-- Table --}}
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>Student Name</flux:table.column>
                        <flux:table.column>Code</flux:table.column>
                        <flux:table.column align="center">Credits/Hours</flux:table.column>
                        <flux:table.column>Description</flux:table.column>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($items as $item)
                        <flux:table.row wire:key="bcq-row-{{ $item->id }}">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->user?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->user_code ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell align="center">
                            {{ $item->hours ? number_format($item->hours, 2) : '—' }}
                            </flux:table.cell>
                            <flux:table.cell class="max-w-xs truncate">
                                {{ $item->description ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->created_at?->format('M d, Y') ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" icon="check-circle">Review</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state
                                    icon="credit-card"
                                    title="No pending beadle credit approvals."
                                    description="All submitted requests have been reviewed."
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
    </div>

    {{-- Review Modal --}}
    <flux:modal name="beadle-credit-review" :show="$showReviewModal" :closable="false" focusable class="grc-modal-shell max-w-lg">
        @if ($reviewingItem)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Review Beadle Credit</flux:heading>
                    <flux:subheading>
                        Review and approve this student's beadle credit submission.
                    </flux:subheading>
                </div>

                {{-- Student Info --}}
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Student</p>
                    <p class="mt-1 text-base font-bold text-zinc-900 dark:text-zinc-100">
                        {{ $reviewingItem->user?->name ?? '—' }}
                    </p>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        {{ $reviewingItem->user?->user_code ?? '' }}
                        @if ($reviewingItem->user?->department)
                            &middot; {{ $reviewingItem->user->department->name }}
                        @endif
                    </p>
                </div>

                {{-- Credit Details --}}
                <div class="space-y-3">
                    {{-- Credits/Hours --}}
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Credits/Hours</p>
                        <p class="mt-1 text-base font-bold text-zinc-900 dark:text-zinc-100">
                            {{ $reviewingItem->hours ? number_format($reviewingItem->hours, 2) : '—' }}
                        </p>
                    </div>

                    {{-- Description --}}
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Description</p>
                        <p class="mt-1 text-sm text-zinc-900 dark:text-zinc-100">
                            {{ $reviewingItem->description ?? '—' }}
                        </p>
                    </div>

                    {{-- Date --}}
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Date</p>
                        <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                            {{ $reviewingItem->created_at?->format('F d, Y') ?? '—' }}
                        </p>
                    </div>
                </div>

                {{-- Approve Button --}}
                <div class="pt-2">
                    <flux:button
                        variant="primary"
                        type="button"
                        loading
                        wire:loading.attr="data-flux-loading"
                        wire:target="approve"
                        x-on:click="if (confirm('Are you sure you want to approve this beadle credit submission?')) $wire.approve()"
                        class="w-full"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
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
    </flux:modal>
</div>
