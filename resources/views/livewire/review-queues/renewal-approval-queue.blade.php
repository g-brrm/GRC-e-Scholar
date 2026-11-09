<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
        showBulkApprovalModal: $wire.entangle('showBulkApprovalModal'),
        activeReviewTab: 'summary',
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
        <span class="text-zinc-900 dark:text-zinc-100">Renewal Approval Queue</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Renewal Approval Queue</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    {{-- Main Section --}}
    <section class="admin-card mt-4">
        <header class="admin-card-head">
            <h2 class="admin-card-title">Pending Renewal Requests</h2>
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
                        'pending_review' => 'Pending review',
                    ]"
                />
                <x-filter-dropdown
                    model="readinessFilter"
                    :value="$readinessFilter"
                    containerClass="review-filter-readiness"
                    :options="$readinessOptions"
                />
            </div>
            @if ($this->canBulkApprove())
                <div class="mt-3 flex flex-col gap-3 border-t border-zinc-200 pt-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="inline-flex min-h-10 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                            <input type="checkbox" wire:model.live="selectPage" @disabled($bulkApprovalInProgress) class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select ready Renewals on this page">
                            Select ready on page
                        </label>
                        <button type="button" wire:click="selectAllFiltered" @disabled($bulkApprovalInProgress) class="min-h-10 rounded-lg border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Select all ready in filters</button>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">
                            @if ($bulkApprovalInProgress)
                                {{ $bulkResult['pending'] ?? 0 }} remaining
                            @elseif ($bulkSelectionMode === 'filtered')
                                {{ $bulkSelectionTotal }} matching records queued; checked in batches of 25
                            @else
                                {{ count($selectedItemIds) }} selected
                            @endif
                        </span>
                    </div>
                    @if ($bulkApprovalInProgress)
                        <button type="button" wire:click="bulkApprove" wire:loading.attr="disabled" wire:target="bulkApprove" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50"><span wire:loading wire:target="bulkApprove" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span><span wire:loading.remove wire:target="bulkApprove">Continue approval</span><span wire:loading wire:target="bulkApprove">Processing…</span></button>
                    @else
                        <button type="button" wire:click="prepareBulkApproval" class="min-h-10 rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50" @disabled($selectedItemIds === [] && $bulkSelectionMode !== 'filtered')>Approve selected</button>
                    @endif
                </div>
            @endif
            @error('bulk')
                <p role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror
            @if ($bulkResult !== [])
                <div class="mt-3 rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 text-sm dark:border-zinc-800 dark:bg-zinc-950/30" role="status">
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($bulkResult['approved'] ?? []) }} approved; {{ count($bulkResult['skipped'] ?? []) }} skipped. @if (($bulkResult['pending'] ?? 0) > 0) {{ $bulkResult['pending'] }} remaining in bounded batches.@endif</p>
                        @if (($bulkResult['pending'] ?? 0) > 0)
                            <button type="button" wire:click="bulkApprove" wire:loading.attr="disabled" wire:target="bulkApprove" class="mt-2 inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-sky-300 px-3 py-2 text-xs font-semibold text-sky-700 hover:bg-sky-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50 dark:border-sky-800 dark:text-sky-300 dark:hover:bg-sky-950/30"><span wire:loading wire:target="bulkApprove" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span>Continue processing</button>
                        @endif
                    @if (! empty($bulkResult['skipped']))
                        <ul class="mt-2 list-disc space-y-1 ps-5 text-zinc-600 dark:text-zinc-300">
                            @foreach ($bulkResult['skipped'] as $skipped)
                                <li>{{ $skipped['student'] }}: {{ $skipped['reason'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>

        {{-- Table --}}
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>Student Name</flux:table.column>
                        <flux:table.column>Code</flux:table.column>
                        <flux:table.column>Term</flux:table.column>
                        <flux:table.column>Submitted Date</flux:table.column>
                        <flux:table.column>Preferred Renewal Date</flux:table.column>
                        <flux:table.column align="center">Status</flux:table.column>
                        <flux:table.column>Readiness</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($items as $item)
                        @php
                            $readiness = $readinessById[$item->id] ?? [
                                'label' => 'Needs review',
                                'blocking_reasons' => [],
                                'state' => 'needs_attention',
                            ];
                            $readinessClasses = match ($readiness['state'] ?? 'needs_attention') {
                                'ready' => 'raq-badge-approved',
                                'awaiting_verification' => 'raq-badge-pending',
                                'incomplete' => 'raq-badge-pending',
                                default => 'raq-badge-rejected',
                            };
                        @endphp
                        <flux:table.row wire:key="raq-row-{{ $item->id }}">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                <div class="flex items-start gap-2">
                                    <input
                                        type="checkbox"
                                        value="{{ $item->id }}"
                                        wire:model.live="selectedItemIds"
                                        @disabled(! ($readiness['is_ready'] ?? false) || ! $this->canBulkApprove() || $bulkApprovalInProgress)
                                        aria-label="Select {{ $item->user?->name ?? 'Renewal application' }}"
                                        class="mt-1 size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                    <span>{{ $item->user?->name ?? '—' }}</span>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->user_code ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->academicTerm?->label ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->created_at?->format('M d, Y') ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->selected_renewal_date?->format('M d, Y') ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell align="center">
                                <span class="grc-tag raq-badge raq-badge-{{ $item->status }}">
                                    {{ $item->statusLabel() }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag raq-badge {{ $readinessClasses }}">{{ $readiness['label'] }}</span>
                                @if (! empty($readiness['blocking_reasons']))
                                    <p class="mt-1 max-w-xs text-xs text-zinc-500 dark:text-zinc-400">{{ $readiness['blocking_reasons'][0] }}</p>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" x-on:click="activeReviewTab = 'summary'" icon="check-circle">Review</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-0">
                                <x-attendance-empty-state
                                    icon="arrow-path"
                                    title="No pending renewal requests."
                                    description="All submitted renewal requests have been reviewed."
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

    <div
        x-show="showBulkApprovalModal"
        x-cloak
        x-on:keydown.escape.window="showBulkApprovalModal = false; $wire.cancelBulkApproval()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/70 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="renewal-bulk-approval-title"
    >
        <div class="w-full max-w-lg rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900 sm:p-6" x-on:click.stop x-trap.noscroll="showBulkApprovalModal" tabindex="-1">
            <h2 id="renewal-bulk-approval-title" class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Approve selected Renewals?</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Each request will be rechecked against its immutable rule version and current verified evidence before one voucher is issued. Records selected by filters are processed in batches of 25 and ineligible requests remain pending.</p>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" x-on:click="showBulkApprovalModal = false; $wire.cancelBulkApproval()" class="min-h-10 rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Cancel</button>
                <button type="button" x-on:click="if (window.confirm('Approve the selected Renewal requests and issue their vouchers?')) $wire.bulkApprove()" wire:loading.attr="disabled" wire:target="bulkApprove" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50"><span wire:loading wire:target="bulkApprove" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span><span wire:loading.remove wire:target="bulkApprove">Confirm approval</span><span wire:loading wire:target="bulkApprove">Approving…</span></button>
            </div>
        </div>
    </div>

    {{-- Review Modal --}}
    <flux:modal name="renewal-approval-review" wire:model="showReviewModal" :closable="false" focusable x-trap.noscroll="showReviewModal" class="grc-modal-shell max-w-4xl">
        @if ($reviewingItem)
            @php
                $alreadyReviewed = in_array($reviewingItem->status, ['approved', 'rejected']);
                $canApprove = (auth()->user()->isScholarshipHead() || auth()->user()->hasRole('superadmin'))
                    && auth()->user()->can('renewal.requests.approve');
                $canOverride = auth()->user()->hasRole('superadmin');
                $canReject = auth()->user()->can('renewal.requests.review');
                $canReviewDocuments = auth()->user()->hasRole('superadmin') || auth()->user()->can('scholarship.documents.review');
                $applicationEvidence = $reviewEvidence['application'] ?? [];
                $snapshotEvidence = $reviewEvidence['snapshot'] ?? [];
                $currentRequirements = $reviewEvidence['current_requirements'] ?? [];
                $readiness = $reviewEvidence['readiness'] ?? [];
            @endphp

            <div class="space-y-5">
                {{-- Modal Header --}}
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <flux:heading size="lg">Review Renewal Request</flux:heading>
                        <flux:subheading>
                            Review this student's compliance and approve or reject their renewal request.
                        </flux:subheading>
                    </div>
                    <flux:modal.close>
                        <button
                            type="button"
                            wire:click="closeReview"
                            x-on:click="activeReviewTab = 'summary'"
                            class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-semibold text-zinc-600 hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        >
                            <flux:icon.arrow-left class="size-4" />
                            <span class="hidden sm:inline">Return to queue</span>
                        </button>
                    </flux:modal.close>
                </div>

                <div class="border-b border-zinc-200 dark:border-zinc-700">
                    <div class="flex gap-1 overflow-x-auto" role="tablist" aria-label="Renewal review sections">
                        @foreach (['summary' => 'Application summary', 'evidence' => 'Evidence & documents', 'snapshot' => 'Submitted snapshot', 'decision' => 'Decision'] as $tab => $label)
                            <button
                                type="button"
                                role="tab"
                                id="renewal-review-tab-{{ $tab }}"
                                aria-controls="renewal-review-panel-{{ $tab }}"
                                :aria-selected="activeReviewTab === '{{ $tab }}'"
                                x-on:click="activeReviewTab = '{{ $tab }}'"
                                class="min-h-11 shrink-0 border-b-2 px-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
                                :class="activeReviewTab === '{{ $tab }}' ? 'border-sky-500 text-sky-700 dark:text-sky-300' : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100'"
                            >{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div x-show="activeReviewTab === 'summary'" x-cloak role="tabpanel" id="renewal-review-panel-summary" aria-labelledby="renewal-review-tab-summary" class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Student</p>
                        <p class="mt-1 text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['student_name'] ?? $reviewingItem->user?->name ?? '—' }}</p>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">
                            {{ $applicationEvidence['user_code'] ?? $reviewingItem->user?->user_code ?? '—' }}
                            @if (! empty($applicationEvidence['department']))
                                &middot; {{ $applicationEvidence['department'] }}
                            @endif
                        </p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Application</p>
                        <dl class="mt-2 space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Term</dt><dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['term'] ?? $reviewingItem->academicTerm?->label ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Submitted</dt><dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['submitted_at'] ?? $reviewingItem->created_at?->format('F d, Y') ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Renewal date</dt><dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $reviewingItem->selected_renewal_date?->format('F d, Y') ?? '—' }}</dd></div>
                        </dl>
                    </div>
                    <div class="sm:col-span-2 rounded-xl border border-sky-200 bg-sky-50 p-4 dark:border-sky-900/60 dark:bg-sky-950/20">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700 dark:text-sky-300">Eligibility captured at submission</p>
                                <p class="mt-1 text-sm text-sky-800 dark:text-sky-200">{{ $applicationEvidence['snapshot_status'] ?? 'Snapshot unavailable' }}</p>
                            </div>
                            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-sky-800 ring-1 ring-sky-200 dark:bg-sky-950/50 dark:text-sky-200 dark:ring-sky-800">Rule version {{ $applicationEvidence['rule_version'] ?? '—' }}</span>
                        </div>
                    </div>
                    <div class="sm:col-span-2 rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Current review readiness</p>
                        <p class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $readiness['label'] ?? 'Needs review' }}</p>
                        @if (! empty($readiness['blocking_reasons']))
                            <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-zinc-600 dark:text-zinc-300">
                                @foreach ($readiness['blocking_reasons'] as $reason)
                                    <li>{{ $reason }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-1 text-sm text-emerald-700 dark:text-emerald-300">Current verified evidence satisfies the configured requirements.</p>
                        @endif
                    </div>
                </div>

                <div x-show="activeReviewTab === 'snapshot'" x-cloak role="tabpanel" id="renewal-review-panel-snapshot" aria-labelledby="renewal-review-tab-snapshot" class="space-y-4">
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-zinc-700 dark:text-zinc-300">
                            <span>Rule version: <strong>{{ $applicationEvidence['rule_version'] ?? '—' }}</strong></span>
                            <span>Evaluated: <strong>{{ $applicationEvidence['evaluated_at'] ?? '—' }}</strong></span>
                        </div>
                        @if (($applicationEvidence['snapshot_integrity'] ?? null) === 'valid')
                            <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">This is the immutable compliance snapshot captured when the application was submitted.</p>
                        @else
                            <p class="mt-3 text-xs font-semibold text-amber-700 dark:text-amber-300">The submitted snapshot is unavailable or incomplete. Do not use it as approval evidence.</p>
                        @endif
                    </div>
                    <div class="space-y-2">
                        @forelse ($snapshotEvidence['requirements'] ?? [] as $requirement)
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 px-3 py-3 text-sm dark:border-zinc-700">
                                <span class="text-zinc-700 dark:text-zinc-300">{{ $requirement['label'] ?? $requirement['key'] ?? 'Requirement' }}</span>
                                <span class="font-semibold {{ ($requirement['is_complete'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ ($requirement['is_complete'] ?? false) ? 'Complete' : 'Incomplete' }}</span>
                            </div>
                        @empty
                            <p class="rounded-lg border border-dashed border-zinc-300 px-4 py-6 text-center text-sm text-zinc-500 dark:border-zinc-700">No requirement details were captured.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Evidence and decision panels --}}
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    {{-- Evidence and documents --}}
                    <div x-show="activeReviewTab === 'evidence'" x-cloak role="tabpanel" id="renewal-review-panel-evidence" aria-labelledby="renewal-review-tab-evidence" class="space-y-4">
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Current compliance evidence</p>
                            <div class="space-y-2">
                                @forelse ($currentRequirements as $key => $requirement)
                                    @php
                                        $completed = $requirement['completed'] ?? null;
                                        $required = $requirement['required'] ?? null;
                                        $isComplete = (bool) ($requirement['is_complete'] ?? false);
                                        $completedLabel = $completed === null ? 'Not available' : number_format((float) $completed, $key === 'gratis_hours' ? 2 : 0);
                                        $requiredLabel = $required === null ? '—' : number_format((float) $required, $key === 'academic' ? 2 : ($key === 'gratis_hours' ? 2 : 0));
                                    @endphp
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 px-3 py-3 dark:border-zinc-700">
                                        <div>
                                            <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $requirement['label'] }}</p>
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $completedLabel }} / {{ $requiredLabel }} {{ $requirement['unit'] ?? '' }}</p>
                                        </div>
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $isComplete ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300' }}">{{ $isComplete ? 'Complete' : str($requirement['status'] ?? 'Needs review')->replace('_', ' ')->title() }}</span>
                                    </div>
                                @empty
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Current evidence is unavailable.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Renewal documents</p>
                            @error('document')
                                <p role="alert" class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                            @enderror
                            <div class="space-y-2">
                                @forelse ($reviewingItem->renewalDocuments as $document)
                                    <div class="flex items-center justify-between gap-3 text-sm">
                                        <a href="{{ route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $document->id]) }}" target="_blank" rel="noopener" class="font-medium text-sky-600 hover:underline dark:text-sky-400">Open protected document: {{ $document->type === 'old_cor' ? 'Old COR' : 'Gradeslip' }}</a>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-semibold uppercase {{ $document->status === 'verified' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $document->status }}</span>
                                            @if ($document->status === 'pending' && $canReviewDocuments)
                                                <button type="button" x-on:click.prevent="if (window.confirm('Mark this document as verified?')) $wire.verifyDocument({{ $document->id }})" wire:loading.attr="disabled" wire:target="verifyDocument" class="inline-flex items-center justify-center gap-1.5 rounded-md border border-emerald-300 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 disabled:opacity-50 dark:border-emerald-800 dark:text-emerald-300 dark:hover:bg-emerald-950/30"><span wire:loading wire:target="verifyDocument" class="inline-flex"><flux:icon.loading class="size-3.5 animate-spin" /></span>Verify</button>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-sm text-zinc-500">No Renewal documents uploaded.</p>
                                @endforelse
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

                    {{-- Decision --}}
                    <div x-show="activeReviewTab === 'decision'" x-cloak role="tabpanel" id="renewal-review-panel-decision" aria-labelledby="renewal-review-tab-decision" class="space-y-4">
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                Action
                            </p>

                            @error('application')
                                <p role="alert" class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                            @enderror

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

                                    @if ($reviewingItem->scholarshipVoucher?->code ?? $reviewingItem->voucher)
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Voucher Number</p>
                                            <p class="mt-0.5 text-sm font-mono font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ $reviewingItem->scholarshipVoucher?->code ?? $reviewingItem->voucher }}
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

                                        <p class="rounded-lg bg-sky-50 px-3 py-2 text-sm text-sky-700 dark:bg-sky-950/30 dark:text-sky-300">
                                            Approval issues one unique voucher automatically.
                                        </p>

                                        <flux:button
                                            variant="primary"
                                            type="button"
                                            loading
                                            x-on:click.prevent="if (window.confirm('Approve this Renewal request and issue its voucher?')) $wire.approve()"
                                            wire:loading.attr="data-flux-loading"
                                            wire:target="approve"
                                            class="w-full"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                            <span wire:loading.remove wire:target="approve">Approve</span>
                                            <span wire:loading wire:target="approve">Approving…</span>
                                        </flux:button>
                                    </div>

                                    <hr class="my-3 border-zinc-200 dark:border-zinc-700">
                                @endif

                                @if ($canOverride)
                                    <div class="space-y-3 rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/20">
                                        <div>
                                            <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">Super Admin override</p>
                                            <p class="mt-1 text-sm text-amber-800 dark:text-amber-300">
                                                Use only for a documented exception. This action keeps the submitted rule version and evidence snapshots unchanged, records the reason in the audit trail, and issues the voucher.
                                            </p>
                                        </div>
                                        <div class="space-y-2">
                                            <label for="raqOverrideReason" class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                                                Override reason <span class="text-rose-500">*</span>
                                            </label>
                                            <textarea
                                                id="raqOverrideReason"
                                                wire:model="overrideReason"
                                                rows="3"
                                                maxlength="2000"
                                                placeholder="Document the approved exception..."
                                                class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-zinc-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/30 dark:border-amber-800 dark:bg-zinc-950 dark:text-zinc-100"
                                            ></textarea>
                                            @error('overrideReason')
                                                <p role="alert" class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <flux:button
                                            variant="filled"
                                            type="button"
                                            loading
                                            x-on:click.prevent="if (window.confirm('Approve this Renewal request as a documented Super Admin exception and issue its voucher?')) $wire.overrideApprove()"
                                            wire:loading.attr="data-flux-loading"
                                            wire:target="overrideApprove"
                                            class="w-full"
                                        >
                                            <span wire:loading.remove wire:target="overrideApprove">Approve with documented override</span>
                                            <span wire:loading wire:target="overrideApprove">Recording override…</span>
                                        </flux:button>
                                    </div>

                                    <hr class="my-3 border-zinc-200 dark:border-zinc-700">
                                @endif

                                {{-- Reject Section --}}
                                @if ($canReject)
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
                                            <p role="alert" class="text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <flux:button
                                        variant="danger"
                                        type="button"
                                        wire:click="{{ $this->action === 'reject' ? 'reject' : 'prepareRejection' }}"
                                        class="w-full"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                        @if ($this->action === 'reject')
                                            <span>Confirm Rejection</span>
                                        @else
                                            <span>Reject</span>
                                        @endif
                                    </flux:button>
                                </div>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <flux:modal.close>
                    <flux:button variant="filled" type="button" wire:click="closeReview" x-on:click="activeReviewTab = 'summary'">
                        Return to queue
                    </flux:button>
                </flux:modal.close>
            </div>
        @endif
    </flux:modal>
</div>
