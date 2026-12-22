<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
    }"
    x-on:keydown.window="
        if (!showReviewModal) return;
        const tag = ($event.target.tagName || '').toLowerCase();
        if (['input', 'textarea', 'select'].includes(tag) || $event.target.isContentEditable) return;
        if ($event.key === 'a' || $event.key === 'A') { $event.preventDefault(); $wire.approveAndNext(); }
        else if ($event.key === 'r' || $event.key === 'R') { $event.preventDefault(); $wire.prepareRejection(); }
        else if ($event.key === 'Escape') { $wire.closeReview(); }
    "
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

        .gs-badge {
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

        .gs-badge-verified {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .gs-badge-pending {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        .gs-badge-rejected {
            background: #4f1026 !important;
            color: #fb7185 !important;
        }

        :root:not(.dark) .gs-badge-verified {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .gs-badge-pending {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        :root:not(.dark) .gs-badge-rejected {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }

        .gs-file-link {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: #0ea5e9 !important;
            text-decoration: none !important;
            transition: color 0.15s !important;
        }

        .gs-file-link:hover {
            color: #38bdf8 !important;
            text-decoration: underline !important;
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
        <span class="text-zinc-900 dark:text-zinc-100">Grade Slip Verification Queue</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Grade Slip Verification Queue</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    {{-- Main Section --}}
    <section class="admin-card mt-4">
        <header class="admin-card-head">
            <h2 class="admin-card-title">Pending Verifications</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and verify grade slip submissions.</p>
        </header>

        {{-- Filters --}}
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="faq-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    aria-label="Search grade verification requests by scholar name or ID"
                    class="faq-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    containerClass="review-filter-status"
                    :options="[
                        'all' => 'All',
                        'pending' => 'Pending',
                        'verified' => 'Verified',
                        'rejected' => 'Rejected',
                    ]"
                />
                <label class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200">
                    <input type="checkbox" wire:model.live="overdueOnly" class="size-4 rounded border-zinc-300 text-rose-600 focus:ring-rose-500 dark:border-zinc-700 dark:bg-zinc-950">
                    <span>Overdue (3d+)</span>
                </label>
            </div>
        </div>

        {{-- Table --}}
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="reference-table-toolbar" data-table-selection-toolbar>
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select pending grade slips on this page">
                    Select page
                </label>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedItemIds) }} selected</span>
                @if ($selectedItemIds !== [])
                    <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearBulkSelection">Clear Selection</flux:button>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-bulk-action-menu
                    :selected-count="count($selectedItemIds)"
                    selected-label="grade slips"
                    single-selection-message="Select at least one more grade slip to open bulk actions."
                >
                    @if ($this->canApprove())
                        <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="openSimpleBulkApproveModal">Verify selected</flux:menu.item>
                        <flux:menu.item as="button" type="button" icon="check-badge" class="w-full cursor-pointer" wire:click="prepareApproveAllReady" wire:loading.attr="disabled" wire:target="prepareApproveAllReady" data-manual-bulk-approval>Verify pending (matching filters)</flux:menu.item>
                        <flux:menu.item as="button" type="button" icon="x-circle" class="w-full cursor-pointer text-rose-600" wire:click="openSimpleBulkRejectModal">Reject selected</flux:menu.item>
                    @endif
                </x-bulk-action-menu>
            </div>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column class="w-10"></flux:table.column>
                        <flux:table.column>Student Name</flux:table.column>
                        <flux:table.column>Code</flux:table.column>
                        <flux:table.column align="center">GWA</flux:table.column>
                        <flux:table.column align="center">Status</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($items as $item)
                        @php
                            $gwa = $item->gwa;
                            $gwaPass = !is_null($gwa) && $gwa <= $maximumGwa;
                        @endphp
                        <flux:table.row wire:key="gsq-row-{{ $item->id }}">
                            <flux:table.cell>
                                <input type="checkbox" value="{{ $item->id }}" wire:model.live="selectedItemIds" @disabled($item->status !== 'pending') aria-label="Select grade slip for {{ $item->user?->name ?? 'student' }}" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950">
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->user?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->user_code ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell align="center">
                                @if (!is_null($gwa))
                                    <span class="font-semibold {{ $gwaPass ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ number_format($gwa, 2) }}
                                    </span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell align="center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                    <span class="grc-tag gs-badge gs-badge-{{ $item->status }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                    @if ($item->status === 'pending')
                                        <x-review.days-waiting-badge :since="$item->submission_date ?? $item->created_at" />
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" icon="eye">Review</flux:menu.item>
                                        @if ($this->canApprove() && $item->status === 'pending')
                                            <flux:menu.item wire:click="quickApprove({{ $item->id }})" icon="check-circle">Quick Approve</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state
                                    icon="document-text"
                                    title="All grade slip submissions are reviewed."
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
    <flux:modal name="grade-slip-review" wire:model="showReviewModal" :closable="false" focusable class="grc-modal-shell max-w-4xl">
        @if ($reviewingItem)
            @php
                $filePath = $reviewingItem->studentDocument?->original_name ?? $reviewingItem->file_path;
                $isPdf = $filePath && preg_match('/\.pdf$/i', $filePath);
                $isImage = $filePath && preg_match('/\.(png|jpe?g|gif|webp|bmp)$/i', $filePath);
                $fileName = $filePath ? basename($filePath) : null;
                $alreadyReviewed = !is_null($reviewingItem->verified_at);
                $gwa = $reviewingItem->gwa;
                $gwaPass = !is_null($gwa) && $gwa <= $maximumGwa;
            @endphp

            <div class="space-y-5">
                {{-- Modal Header --}}
                <div>
                    <flux:heading size="lg">Review Grade Slip</flux:heading>
                    <flux:subheading>
                        Review and verify this student's grade slip submission.
                    </flux:subheading>
                </div>

                {{-- 2-Column Grid --}}
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    {{-- Left: File Preview --}}
                    <div class="flex min-h-[20rem] flex-col overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-2.5 dark:border-zinc-700">
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                Submitted File
                            </p>
                            @if ($filePath && $this->reviewingFileAvailable())
                                <a href="{{ route('scholarship.documents.file', ['type' => 'grade-slip', 'document' => $reviewingItem->id]) }}" target="_blank" rel="noopener" class="text-xs font-medium text-sky-600 hover:underline dark:text-sky-400">Open in new tab ↗</a>
                            @endif
                        </div>

                        <x-review.document-preview
                            :url="$filePath ? route('scholarship.documents.file', ['type' => 'grade-slip', 'document' => $reviewingItem->id]) : ''"
                            label="Grade Slip"
                            :is-image="$isImage"
                            :unavailable="! $this->reviewingFileAvailable()"
                            :unavailable-reason="$filePath ? 'The grade slip file could not be found in storage.' : 'No grade slip file was attached to this submission.'"
                            :can-request-reupload="! $alreadyReviewed"
                            request-reupload-action="requestDocumentReupload"
                            :can-override="! $alreadyReviewed && (auth()->user()?->canOverrideScholarshipDecisions() ?? false)"
                            override-action="overrideApproveDocument"
                        />
                    </div>

                    {{-- Right: Details & Actions --}}
                    <div class="space-y-4">
                        {{-- Student Info --}}
                        <x-detail-card title="Student" icon="user" accent="sky">
                            <x-detail-row label="Name" :value="$reviewingItem->user?->name ?? '—'" long />
                            <x-detail-row label="Student ID" :value="$reviewingItem->user?->user_code ?? '—'" />
                            <x-detail-row label="Department" :value="$reviewingItem->user?->department?->name ?? '—'" long />
                        </x-detail-card>

                        {{-- GWA Display --}}
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Grade Weighted Average</p>
                            @if (!is_null($gwa))
                                <p class="mt-1 flex items-center gap-2 text-2xl font-bold {{ $gwaPass ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ number_format($gwa, 2) }}
                                    @if ($gwaPass)
                                        <span class="grc-tag inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                            Pass
                                        </span>
                                    @else
                                        <span class="grc-tag inline-flex items-center gap-1 rounded-full bg-rose-500/10 px-2.5 py-0.5 text-xs font-semibold text-rose-600 dark:text-rose-400">
                                            Fail
                                        </span>
                                    @endif
                                </p>
                            @else
                                <p class="mt-1 text-sm text-zinc-400 dark:text-zinc-500">Not provided</p>
                            @endif
                        </div>

                        {{-- Term & Submission Date --}}
                        <x-detail-card title="Submission" icon="document-text" accent="violet">
                            <x-detail-row label="Term" :value="$reviewingItem->academicTerm?->label ?? '—'" long />
                            <x-detail-row label="Submitted" :value="$reviewingItem->submission_date?->format('F d, Y') ?? ($reviewingItem->created_at?->format('F d, Y') ?? '—')" />
                        </x-detail-card>

                        {{-- Status Badge --}}
                        <div>
                            <span class="grc-tag gs-badge gs-badge-{{ $reviewingItem->status }}">
                                {{ ucfirst($reviewingItem->status) }}
                            </span>
                        </div>

                        {{-- Reviewed Info (read-only) --}}
                        @if ($alreadyReviewed)
                            <div class="flex items-center gap-2 rounded-lg bg-emerald-500/10 px-4 py-3 text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>
                                    Reviewed on {{ $reviewingItem->verified_at?->format('M d, Y h:i A') }}
                                </span>
                            </div>
                            @if ($reviewingItem->notes)
                                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
                                    <p class="text-xs font-semibold uppercase tracking-wide">Notes</p>
                                    <p class="mt-1">{{ $reviewingItem->notes }}</p>
                                </div>
                            @endif
                        @else
                            {{-- Reject reason textarea (x-show) --}}
                            <div
                                x-show="$wire.action === 'reject'"
                                x-cloak
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="space-y-2 rounded-lg border border-rose-200 bg-rose-50/70 p-3 dark:border-rose-900/50 dark:bg-rose-950/30"
                            >
                                <label for="gsqRejectionReason" class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                                    Rejection Reason <span class="text-rose-500">*</span>
                                </label>
                                <x-review.reject-reason-presets
                                    :presets="\App\Support\ReviewPresets::forWorkflow('grade_slip')"
                                    model="rejectionReason"
                                />
                                <textarea
                                    id="gsqRejectionReason"
                                    wire:model="rejectionReason"
                                    placeholder="Enter the reason for rejection..."
                                    rows="3"
                                    required
                                    maxlength="1000"
                                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                ></textarea>
                                @error('rejectionReason')
                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Action Buttons --}}
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @if ($action === 'reject')
                                    <flux:button size="sm" variant="filled" type="button" wire:click="cancelAction">Cancel</flux:button>
                                    <flux:button size="sm" variant="danger" type="button" wire:click="reject" wire:loading.attr="disabled" wire:target="reject">
                                        <span wire:loading.remove wire:target="reject">Confirm Rejection</span>
                                        <span wire:loading wire:target="reject">Rejecting…</span>
                                    </flux:button>
                                @else
                                    <flux:button
                                        size="sm"
                                        variant="outline"
                                        type="button"
                                        wire:click="approve"
                                        wire:loading.attr="disabled"
                                        wire:target="approve,approveAndNext"
                                    >
                                        <span wire:loading.remove wire:target="approve">Verify</span>
                                        <span wire:loading wire:target="approve">Verifying…</span>
                                    </flux:button>

                                    <flux:button
                                        size="sm"
                                        variant="primary"
                                        type="button"
                                        icon="forward"
                                        wire:click="approveAndNext"
                                        wire:loading.attr="disabled"
                                        wire:target="approve,approveAndNext"
                                    >
                                        <span wire:loading.remove wire:target="approveAndNext">Verify &amp; Next</span>
                                        <span wire:loading wire:target="approveAndNext">Verifying…</span>
                                    </flux:button>

                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        type="button"
                                        wire:click="prepareRejection"
                                    >
                                        <span>Reject</span>
                                    </flux:button>
                                @endif
                            </div>
                        @endif
                    </div>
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

    <x-review.approve-all-ready-modal
        :show="$showApproveAllReadyModal"
        :count="$approveAllReadyCount"
        entity-label="pending grade slips"
        action-label="Verify"
        confirm-action="approveAllReady"
        cancel-action="cancelApproveAllReady"
    />

    <x-confirm-modal
        :show="$showSimpleBulkApproveModal"
        title="Verify Selected Grade Slips"
        confirm-label="Verify Selected"
        confirm-action="confirmSimpleBulkApprove"
        cancel-action="cancelSimpleBulkApprove"
        variant="primary"
    >
        Verify <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedItemIds) }}</strong> selected pending grade slip submission(s)?
    </x-confirm-modal>

    @if ($showBulkRejectModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="gsq-bulk-reject-title" x-on:keydown.escape.window="$wire.cancelSimpleBulkReject()" x-on:click.self="$wire.cancelSimpleBulkReject()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="gsq-bulk-reject-title">Reject Selected Grade Slips ({{ count($selectedItemIds) }})</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Provide a reason applied to all selected pending grade slips.</p>
                <form wire:submit="proceedSimpleBulkReject" class="mt-4 space-y-4">
                    <div>
                        <flux:textarea wire:model="bulkRejectionReason" label="Rejection reason" rows="3" placeholder="e.g. Blurry or unreadable grade slip scan" required />
                        <flux:error name="bulkRejectionReason" />
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelSimpleBulkReject">Cancel</flux:button>
                        <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="proceedSimpleBulkReject">Reject Selected</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
