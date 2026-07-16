<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
    }"
    class="space-y-6"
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

        .raq-badge {
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
            white-space: nowrap !important;
        }

        .raq-badge-submitted,
        .raq-badge-pending {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        .raq-badge-approved,
        .raq-badge-verified {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .raq-badge-rejected {
            background: #4f1026 !important;
            color: #fb7185 !important;
        }

        :root:not(.dark) .raq-badge-submitted,
        :root:not(.dark) .raq-badge-pending {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        :root:not(.dark) .raq-badge-approved,
        :root:not(.dark) .raq-badge-verified {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .raq-badge-rejected {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }

        .raq-checklist-item {
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
            padding: 6px 0 !important;
        }

        .raq-checklist-icon {
            flex-shrink: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 20px !important;
            height: 20px !important;
            border-radius: 9999px !important;
        }

        .raq-checklist-icon-pass {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .raq-checklist-icon-fail {
            background: #4f1026 !important;
            color: #fb7185 !important;
        }

        :root:not(.dark) .raq-checklist-icon-pass {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .raq-checklist-icon-fail {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }
    </style>

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span>Renewals</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Renewal Approvals</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Renewal Approvals</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    {{-- Main Section --}}
    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Pending Renewal Requests</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and approve scholarship renewal requests.</p>
        </header>

        {{-- Filters --}}
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="faq-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    class="faq-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    containerClass="review-filter-status"
                    :options="[
                        'all' => 'All',
                        'submitted' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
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
                        <th class="px-4 py-3 text-left">Term</th>
                        <th class="px-4 py-3 text-left">Submitted Date</th>
                        <th class="px-4 py-3 text-left">Preferred Renewal Date</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($items as $item)
                        <tr wire:key="raq-row-{{ $item->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->user?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $item->user?->user_code ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $item->academicTerm?->label ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $item->created_at?->format('M d, Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $item->selected_renewal_date?->format('M d, Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="raq-badge raq-badge-{{ $item->status }}">
                                    {{ $item->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button
                                    type="button"
                                    wire:click="openReview({{ $item->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/10 px-3 py-1.5 text-xs font-semibold text-emerald-600 transition hover:bg-emerald-500/20 dark:text-emerald-400 dark:hover:bg-emerald-500/20"
                                >
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Review</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <svg class="mx-auto size-12 text-zinc-300 dark:text-zinc-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859M12 3v8.25m0 0-3-3m3 3 3-3" />
                                </svg>
                                <p class="mt-3 text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                    No pending renewal requests.
                                </p>
                                <p class="mt-1 text-xs text-zinc-400 dark:text-zinc-500">
                                    All submitted renewal requests have been reviewed.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $items->links() }}
        </div>
    </section>

    {{-- Review Modal --}}
    <flux:modal name="renewal-approval-review" :show="$showReviewModal" focusable class="max-w-4xl">
        @if ($reviewingItem)
            @php
                $alreadyReviewed = in_array($reviewingItem->status, ['approved', 'rejected']);
                $canApprove = auth()->user()->can('renewal.requests.approve');
            @endphp

            <div class="space-y-5">
                {{-- Modal Header --}}
                <div>
                    <flux:heading size="lg">Review Renewal Request</flux:heading>
                    <flux:subheading>
                        Review this student's compliance and approve or reject their renewal request.
                    </flux:subheading>
                </div>

                {{-- 2-Column Grid --}}
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    {{-- Left Column --}}
                    <div class="space-y-4">
                        {{-- Student Info Card --}}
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

                            <hr class="my-3 border-zinc-200 dark:border-zinc-700">

                            <div class="space-y-2">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Term</p>
                                    <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                        {{ $reviewingItem->academicTerm?->label ?? '—' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Submitted Date</p>
                                    <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                        {{ $reviewingItem->created_at?->format('F d, Y') ?? '—' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Preferred Renewal Date</p>
                                    <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                        {{ $reviewingItem->selected_renewal_date?->format('F d, Y') ?? '—' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Compliance Checklist Card --}}
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                Compliance Checklist
                            </p>
                            <div class="space-y-1">
                                @forelse ($studentChecklist as $checkItem)
                                    <div class="raq-checklist-item">
                                        @if ($checkItem['isComplete'])
                                            <span class="raq-checklist-icon raq-checklist-icon-pass">
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m4.5 12.75 6 6 9-13.5" />
                                                </svg>
                                            </span>
                                        @else
                                            <span class="raq-checklist-icon raq-checklist-icon-fail">
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18 18 6M6 6l12 12" />
                                                </svg>
                                            </span>
                                        @endif
                                        <span class="text-sm font-medium text-zinc-800 dark:text-zinc-200">
                                            {{ $checkItem['label'] }}
                                        </span>
                                    </div>
                                @empty
                                    <p class="py-2 text-sm text-zinc-400 dark:text-zinc-500">
                                        No compliance data available.
                                    </p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Right Column: Action Card --}}
                    <div class="space-y-4">
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                Action
                            </p>

                            @if ($alreadyReviewed)
                                {{-- Already Reviewed: Show review details --}}
                                <div class="space-y-3">
                                    <div class="flex items-center gap-2 rounded-lg px-4 py-3 text-sm font-semibold
                                        {{ $reviewingItem->status === 'approved'
                                            ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                            : 'bg-rose-500/10 text-rose-600 dark:text-rose-400' }}">
                                        @if ($reviewingItem->status === 'approved')
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                            <span>Approved</span>
                                        @else
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                            <span>Rejected</span>
                                        @endif
                                    </div>

                                    @if ($reviewingItem->reviewer)
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Reviewed By</p>
                                            <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ $reviewingItem->reviewer->name }}
                                            </p>
                                        </div>
                                    @endif

                                    @if ($reviewingItem->reviewed_at)
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Review Date</p>
                                            <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ $reviewingItem->reviewed_at->format('F d, Y h:i A') }}
                                            </p>
                                        </div>
                                    @endif

                                    @if ($reviewingItem->voucher)
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Voucher Number</p>
                                            <p class="mt-0.5 text-sm font-mono font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ $reviewingItem->voucher }}
                                            </p>
                                        </div>
                                    @endif

                                    @if ($reviewingItem->control_number)
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Control Number</p>
                                            <p class="mt-0.5 text-sm font-mono font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ $reviewingItem->control_number }}
                                            </p>
                                        </div>
                                    @endif

                                    @if ($reviewingItem->notes)
                                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
                                            <p class="text-xs font-semibold uppercase tracking-wide">Notes</p>
                                            <p class="mt-1">{{ $reviewingItem->notes }}</p>
                                        </div>
                                    @endif
                                </div>
                            @else
                                {{-- Pending: Action buttons --}}

                                {{-- Approve Section --}}
                                @if ($canApprove)
                                    <div class="space-y-3">
                                        <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Approve</p>

                                        <div>
                                            <label for="raqVoucher" class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                                Voucher Number <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                id="raqVoucher"
                                                type="text"
                                                wire:model="voucher"
                                                placeholder="Enter voucher number"
                                                class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                            >
                                            @error('voucher')
                                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="raqControlNumber" class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                                Control Number <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                id="raqControlNumber"
                                                type="text"
                                                wire:model="controlNumber"
                                                placeholder="Enter control number"
                                                class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                            >
                                            @error('controlNumber')
                                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <button
                                            type="button"
                                            wire:click="approve"
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                            <span>Approve</span>
                                        </button>
                                    </div>

                                    <hr class="my-3 border-zinc-200 dark:border-zinc-700">
                                @endif

                                {{-- Reject Section --}}
                                <div class="space-y-3">
                                    <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Reject</p>

                                    <div
                                        x-show="$wire.action === 'reject'"
                                        x-transition:enter="transition ease-out duration-200"
                                        x-transition:enter-start="opacity-0 translate-y-1"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        class="space-y-2"
                                    >
                                        <label for="raqRejectionReason" class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                                            Rejection Reason <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea
                                            id="raqRejectionReason"
                                            wire:model="rejectionReason"
                                            placeholder="Enter the reason for rejection..."
                                            rows="3"
                                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                        ></textarea>
                                        @error('rejectionReason')
                                            <p class="text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="{{ $this->action === 'reject' ? 'reject' : 'prepareRejection' }}"
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-rose-300 px-4 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-700 dark:text-rose-400 dark:hover:bg-rose-900/20"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                        @if ($this->action === 'reject')
                                            <span>Confirm Rejection</span>
                                        @else
                                            <span>Reject</span>
                                        @endif
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <flux:modal.close>
                    <flux:button variant="filled" type="button" wire:click="closeReviewModal">
                        Close
                    </flux:button>
                </flux:modal.close>
            </div>
        @endif
    </flux:modal>
</div>
