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

        .devotion-badge {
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

        .devotion-badge-approved {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .devotion-badge-pending {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        .devotion-badge-rejected {
            background: #4f1026 !important;
            color: #fb7185 !important;
        }

        .devotion-badge-not_started {
            background: #2a2a2e !important;
            color: #a1a1aa !important;
        }

        :root:not(.dark) .devotion-badge-approved {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .devotion-badge-pending {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        :root:not(.dark) .devotion-badge-rejected {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }

        :root:not(.dark) .devotion-badge-not_started {
            background: #f4f4f5 !important;
            color: #71717a !important;
        }

        .devotion-month-card {
            border-radius: 12px !important;
            border: 1px solid rgb(228 228 231 / 1) !important;
            padding: 16px !important;
        }

        :root.dark .devotion-month-card {
            border-color: rgb(63 63 70 / 1) !important;
        }

        .devotion-file-link {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: #0ea5e9 !important;
            text-decoration: none !important;
            transition: color 0.15s !important;
        }

        .devotion-file-link:hover {
            color: #38bdf8 !important;
            text-decoration: underline !important;
        }

        .devotion-rejection-box {
            margin-top: 8px !important;
            border-radius: 8px !important;
            background: rgba(239 68 68 / 0.08) !important;
            border: 1px solid rgba(239 68 68 / 0.2) !important;
            padding: 10px 12px !important;
            font-size: 13px !important;
            color: #f87171 !important;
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
        <span class="text-zinc-900 dark:text-zinc-100">Devotion Notebook Approval Queue</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Devotion Notebook Approval Queue</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    @if (auth()->user()?->hasRole('cell_group_leader'))
        <section data-role-context="cell-leader-devotion" class="mt-4 flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Cell Leader verification</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Verify applicable devotion months, then return to Caregroup records or open the session scanner.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.queues.caregroup-attendance') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-lg border border-zinc-300 px-3 py-2 text-sm font-semibold text-zinc-700 hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Caregroup queue</a>
                <a href="{{ route('scholarship.attendance.terminal') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-lg bg-zinc-900 px-3 py-2 text-sm font-semibold text-white hover:bg-zinc-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">Open scanner</a>
            </div>
        </section>
    @endif

    {{-- Main Section --}}
    <section class="admin-card mt-4">
        <header class="admin-card-head">
            <h2 class="admin-card-title">Pending Verifications</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and verify student devotion notebook submissions.</p>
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
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]"
                />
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
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column align="center">Month</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($items as $item)
                        <flux:table.row wire:key="dnq-row-{{ $item->id }}">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->user?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->user_code ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->department?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell align="center">
                                @if ($item->status === 'pending')
                                    <span class="grc-tag devotion-badge devotion-badge-pending">
                                        Month {{ $item->month_number }}
                                    </span>
                                @else
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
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
                            <flux:table.cell colspan="5" class="py-0">
                                <x-attendance-empty-state
                                    icon="book-open"
                                    title="All devotion notebook submissions are reviewed."
                                    description="No pending submissions to verify at this time."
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
    <flux:modal name="devotion-notebook-review" :show="$showReviewModal" :closable="false" focusable class="grc-modal-shell max-w-3xl">
        @if ($reviewingItem)
            <div class="space-y-6">
                {{-- Modal Header --}}
                <div>
                    <flux:heading size="lg">Review Devotion Notebook — {{ $reviewingItem->user?->name ?? '—' }}</flux:heading>
                    <flux:subheading>
                        Review and verify monthly devotion notebook submissions.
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

                {{-- Month Cards --}}
                @if (empty($studentMonths))
                    <p class="py-4 text-center text-sm text-zinc-500 dark:text-zinc-400">
                        No devotion notebook data available.
                    </p>
                @else
                    @foreach ($studentMonths as $monthData)
                        @php
                            $submission = $monthData['submission'];
                            $status = $monthData['status'];
                            $isReviewed = in_array($status, ['approved', 'rejected']);
                        @endphp
                        <div class="devotion-month-card">
                            <div class="flex items-start justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                        Month {{ $monthData['month'] }}
                                    </span>
                                    <span class="grc-tag devotion-badge devotion-badge-{{ $status }}">
                                        {{ match($status) {
                                            'approved' => 'Approved',
                                            'rejected' => 'Rejected',
                                            'pending' => 'Pending',
                                            'not_started' => 'Not Started',
                                            default => ucfirst($status),
                                        } }}
                                    </span>
                                </div>
                            </div>

                            {{-- File download link --}}
                            @if ($submission && $submission->file_path)
                                <div class="mt-3">
                                    <a
                                        href="{{ route('scholarship.documents.file', ['type' => 'devotion-notebook', 'document' => $submission->id]) }}"
                                        target="_blank"
                                        class="devotion-file-link"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0-3-3m3 3 3-3m2 8H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                                        </svg>
                                        <span>Download File</span>
                                    </a>
                                </div>
                            @endif

                            {{-- Rejection reason --}}
                            @if ($status === 'rejected' && $monthData['rejection_reason'])
                                <div class="devotion-rejection-box">
                                    <div class="flex items-start gap-2">
                                        <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                        </svg>
                                        <span>{{ $monthData['rejection_reason'] }}</span>
                                    </div>
                                </div>
                            @endif

                            {{-- Action buttons for pending months --}}
                            @if ($status === 'pending' && $submission)
                                {{-- Rejection form --}}
                                @if ($action === 'reject' && $reviewingItemId === $submission->id)
                                    <div class="mt-4 w-full space-y-2">
                                        <textarea
                                            wire:model="rejectionReason"
                                            placeholder="Enter rejection reason..."
                                            rows="2"
                                            maxlength="1000"
                                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                        ></textarea>
                                        @error('rejectionReason')
                                            <p class="text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                        <div class="flex items-center gap-2">
                                            <flux:button
                                                size="xs"
                                                variant="danger"
                                                type="button"
                                                wire:click="reject"
                                            >
                                                <flux:icon.x-circle class="size-3.5 shrink-0" />
                                                Confirm
                                            </flux:button>
                                            <flux:button
                                                size="xs"
                                                variant="outline"
                                                type="button"
                                                wire:click="cancelAction"
                                            >
                                                Cancel
                                            </flux:button>
                                        </div>
                                    </div>
                                @else
                                    <div class="mt-4 flex items-center gap-2">
                                        <flux:button
                                            size="xs"
                                            variant="primary"
                                            type="button"
                                            wire:click="approve"
                                        >
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                            <span>Approve</span>
                                        </flux:button>
                                        <flux:button
                                            size="xs"
                                            variant="danger"
                                            type="button"
                                            wire:click="prepareRejection"
                                        >
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                            <span>Reject</span>
                                        </flux:button>
                                    </div>
                                @endif
                            @elseif ($isReviewed)
                                {{-- Already reviewed — read-only badge --}}
                                <div class="mt-4 flex items-center gap-2">
                                    @if ($status === 'approved')
                                        <span class="grc-tag inline-flex items-center gap-1 rounded-lg bg-emerald-500/10 px-3 py-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                            Reviewed
                                        </span>
                                    @else
                                        <span class="grc-tag inline-flex items-center gap-1 rounded-lg bg-rose-500/10 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">
                                            Reviewed
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endif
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
