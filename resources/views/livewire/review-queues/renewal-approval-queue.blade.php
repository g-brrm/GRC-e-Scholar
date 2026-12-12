<div
    x-data="{
        showBulkApprovalModal: $wire.entangle('showBulkApprovalModal'),
    }"
    class="admin-page min-w-0"
>
    <style>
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

    <x-admin-module-header
        title="Renewal Approval Queue"
        icon="document-check"
        description="Verify submitted Old COR, Grade Slips, and compliance readiness for semester Renewal approvals."
        management-title="Renewal Management"
        :management-description="($currentTerm?->label ?? 'No active term').' · Review pending renewal requests or manage periods and grade slips.'"
    >
        <x-slot:actions>
            <flux:button type="button" wire:click="setViewMode('pending')" size="sm" :variant="$viewMode === 'pending' ? 'primary' : 'filled'" icon="inbox">Pending Queue</flux:button>
            <flux:button type="button" wire:click="setViewMode('history')" size="sm" :variant="$viewMode === 'history' ? 'primary' : 'filled'" icon="clock">Renewal History</flux:button>
            @can('renewal.window.manage')
                <flux:button href="{{ route('academic-year-semester', ['tab' => 'renewal-windows']) }}" wire:navigate size="sm" variant="filled" icon="calendar-days">Manage Periods</flux:button>
            @endcan
        </x-slot:actions>
    </x-admin-module-header>

    <x-admin-stat-strip
        label="Renewal queue summary"
        key-prefix="renewal-stat"
        :stats="[
            ['label' => 'Total requests', 'value' => $queueStats['total'], 'icon' => 'document-check', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Ready to approve (page)', 'value' => $queueStats['ready'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Needs attention (page)', 'value' => $queueStats['attention'], 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ]"
    />

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Renewal filters">
        <div class="admin-filters-label">Filters</div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="sr-only" for="renewal-search">Search Renewal applications by student name or ID</label>
            <input
                id="renewal-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search student name, code, or email"
                aria-label="Search Renewal applications by student name or ID"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
            >
            <select
                wire:model.live="statusFilter"
                aria-label="Filter Renewal applications by status"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="all">All statuses</option>
                <option value="submitted">Pending</option>
                <option value="pending_review">Pending review</option>
            </select>
            <select
                wire:model.live="readinessFilter"
                aria-label="Filter Renewal applications by readiness"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                @foreach ($readinessOptions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        @if ($this->canBulkApprove())
            <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                            <input type="checkbox" wire:model.live="selectPage" @disabled($bulkApprovalInProgress) class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select ready Renewals on this page">
                            Select ready on page
                        </label>
                        <flux:button type="button" size="xs" variant="filled" wire:click="selectAllFiltered" :disabled="$bulkApprovalInProgress">Select all ready in filters</flux:button>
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
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($bulkApprovalInProgress)
                            <flux:button type="button" size="xs" variant="primary" wire:click="bulkApprove" wire:loading.attr="disabled" wire:target="bulkApprove">
                                <span wire:loading.remove wire:target="bulkApprove">Continue approval</span>
                                <span wire:loading wire:target="bulkApprove">Processing…</span>
                            </flux:button>
                        @else
                            <flux:button type="button" size="xs" variant="primary" icon="check-circle" wire:click="prepareBulkApproval" :disabled="$selectedItemIds === [] && $bulkSelectionMode !== 'filtered'">Approve selected</flux:button>
                            <flux:button type="button" size="xs" variant="danger" icon="x-circle" wire:click="confirmBulkReject" :disabled="$selectedItemIds === []">Reject selected</flux:button>
                        @endif
                    </div>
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
        <div class="w-full overflow-x-auto scrollbar-hide">
            <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column>Student</flux:table.column>
                    <flux:table.column>Term &amp; Dates</flux:table.column>
                    <flux:table.column align="center">Status</flux:table.column>
                    <flux:table.column>Readiness</flux:table.column>
                    <flux:table.column class="text-right">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($items as $item)
                        @php
                            $readiness = $readinessById[$item->id] ?? [
                                'label' => 'Needs review',
                                'blocking_reasons' => [],
                                'state' => 'needs_attention',
                            ];
                            $readinessColor = match ($readiness['state'] ?? 'needs_attention') {
                                'ready' => 'emerald',
                                'awaiting_verification' => 'sky',
                                'incomplete' => 'amber',
                                default => 'rose',
                            };
                            $statusColor = match ($item->status) {
                                'approved' => 'emerald',
                                'rejected' => 'rose',
                                default => 'amber',
                            };
                        @endphp
                        <flux:table.row wire:key="raq-row-{{ $item->id }}" class="transition-colors hover:bg-zinc-50/70 dark:hover:bg-zinc-800/35">
                            <flux:table.cell>
                                <div class="flex items-start gap-2.5">
                                    <input
                                        type="checkbox"
                                        value="{{ $item->id }}"
                                        wire:model.live="selectedItemIds"
                                        @disabled(! $this->canBulkApprove() || $bulkApprovalInProgress)
                                        aria-label="Select {{ $item->user?->name ?? 'Renewal application' }}"
                                        class="mt-1 size-4 shrink-0 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-zinc-900 dark:text-zinc-100">{{ $item->user?->name ?? '—' }}</p>
                                        <p class="text-xs tabular-nums text-zinc-500 dark:text-zinc-400">{{ $item->user?->user_code ?? '—' }}</p>
                                    </div>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <p class="font-medium text-zinc-800 dark:text-zinc-200">{{ $item->academicTerm?->label ?? '—' }}</p>
                                <p class="text-xs tabular-nums text-zinc-500 dark:text-zinc-400">
                                    Submitted {{ $item->created_at?->format('M d, Y') ?? '—' }}
                                    @if ($item->selected_renewal_date)
                                        · Renewal {{ $item->selected_renewal_date->format('M d, Y') }}
                                    @endif
                                </p>
                            </flux:table.cell>
                            <flux:table.cell align="center" class="whitespace-nowrap">
                                <flux:badge size="sm" :color="$statusColor">{{ $item->statusLabel() }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex flex-col items-start gap-1">
                                    <flux:badge size="sm" :color="$readinessColor">{{ $readiness['label'] }}</flux:badge>
                                    @if (! empty($readiness['blocking_reasons']))
                                        <p class="max-w-[20rem] truncate text-xs text-zinc-500 dark:text-zinc-400" title="{{ $readiness['blocking_reasons'][0] }}">{{ $readiness['blocking_reasons'][0] }}</p>
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                @php
                                    $gradeSlipDoc = $item->renewalDocuments->firstWhere('document_type', 'grade_slip');
                                    $oldCorDoc = $item->renewalDocuments->firstWhere('document_type', 'old_cor');
                                    $canRowApprove = (auth()->user()->isSuperAdmin() || auth()->user()->isScholarshipHead())
                                        && (auth()->user()->isSuperAdmin() || auth()->user()->hasEffectivePermission('renewal.requests.approve'));
                                @endphp
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" icon="eye">Review</flux:menu.item>
                                        @if ($viewMode !== 'history' && $canRowApprove)
                                            <flux:menu.item wire:click="quickApprove({{ $item->id }})" icon="check-circle">Quick Approve</flux:menu.item>
                                        @endif
                                        @if ($gradeSlipDoc)
                                            <flux:menu.item :href="route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $gradeSlipDoc->id])" target="_blank" icon="document-text">View Grade Slip</flux:menu.item>
                                        @endif
                                        @if ($oldCorDoc)
                                            <flux:menu.item :href="route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $oldCorDoc->id])" target="_blank" icon="document">View Old COR</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-0">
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
                <button type="button" wire:click="bulkApprove" wire:loading.attr="disabled" wire:target="bulkApprove" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50"><span wire:loading wire:target="bulkApprove" class="inline-flex"></span><span wire:loading.remove wire:target="bulkApprove">Confirm approval</span><span wire:loading wire:target="bulkApprove">Approving…</span></button>
            </div>
        </div>
    </div>

    <div x-show="$wire.showBulkRejectModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Reject selected Renewal requests">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reject Selected Renewal Requests</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Provide a rejection reason that will be recorded on all {{ count($selectedItemIds) }} selected request(s).</p>
            <form wire:submit="proceedBulkReject" class="mt-4 space-y-4">
                <div>
                    <flux:textarea wire:model="bulkRejectionReason" label="Rejection reason" rows="3" maxlength="1000" required />
                    <flux:error name="bulkRejectionReason" />
                </div>
                <div class="flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="cancelBulkReject">Cancel</flux:button>
                    <flux:button type="submit" variant="danger">Reject Selected</flux:button>
                </div>
            </form>
        </div>
    </div>

    {{-- Review Modal --}}
    <div
        x-show="$wire.showReviewModal"
        x-cloak
        x-on:keydown.escape.window="if ($wire.showReviewModal) { $wire.closeReview(); }"
        class="grc-modal-backdrop z-[60]"
        role="dialog"
        aria-modal="true"
        aria-label="Review Renewal Request"
    >
        <div class="grc-modal-shell max-h-[calc(100dvh-2rem)] w-full overflow-hidden" style="width: min(74rem, calc(100vw - 2rem)); max-width: min(74rem, calc(100vw - 2rem));" x-on:click.stop>
        @if ($reviewingItem)
            @php
                $alreadyReviewed = in_array($reviewingItem->status, ['approved', 'rejected']);
                $canApprove = (auth()->user()->isSuperAdmin() || auth()->user()->isScholarshipHead())
                    && (auth()->user()->isSuperAdmin() || auth()->user()->hasEffectivePermission('renewal.requests.approve'));
                $canReject = auth()->user()->can('renewal.requests.review');
                $applicationEvidence = $reviewEvidence['application'] ?? [];
                $snapshotEvidence = $reviewEvidence['snapshot'] ?? [];
                $currentRequirements = $reviewEvidence['current_requirements'] ?? [];
                $readiness = $reviewEvidence['readiness'] ?? [];
                $readinessIsReady = (bool) ($readiness['is_ready'] ?? false);
                $snapshotStatus = $applicationEvidence['snapshot_status'] ?? 'Snapshot unavailable';
                $snapshotValid = ($applicationEvidence['snapshot_integrity'] ?? null) === 'valid';

                $firstDocument = $reviewingItem->renewalDocuments->first();
                $initialPreviewUrl = $firstDocument
                    ? route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $firstDocument->id])
                    : '';
                $initialPreviewLabel = $firstDocument
                    ? ($firstDocument->type === 'old_cor' ? 'Old COR' : 'Gradeslip')
                    : '';
                $initialPreviewIsImage = $firstDocument
                    ? str_starts_with((string) $firstDocument->mime_type, 'image/')
                    : false;
            @endphp

            <div class="flex max-h-[84vh] flex-col gap-4">
                {{-- Clean Header --}}
                <section aria-labelledby="renewal-application-summary" class="shrink-0 flex items-start justify-between gap-4 border-b border-zinc-200 pb-3 dark:border-zinc-800">
                    <h3 id="renewal-application-summary" class="sr-only">Application summary</h3>
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <flux:heading size="lg" class="truncate">{{ $applicationEvidence['student_name'] ?? $reviewingItem->user?->name ?? 'Review Renewal Request' }}</flux:heading>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $readinessIsReady ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                <span class="size-1.5 rounded-full {{ $readinessIsReady ? 'bg-emerald-500' : 'bg-amber-500' }}" aria-hidden="true"></span>
                                {{ $readiness['label'] ?? 'Needs review' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                            <span class="font-medium tabular-nums text-zinc-700 dark:text-zinc-300">{{ $applicationEvidence['user_code'] ?? $reviewingItem->user?->user_code ?? '—' }}</span>
                            @if (! empty($applicationEvidence['department']) && $applicationEvidence['department'] !== '—')
                                <span>{{ $applicationEvidence['department'] }}</span>
                            @endif
                            <span>{{ $applicationEvidence['term'] ?? $reviewingItem->academicTerm?->label ?? '—' }}</span>
                            <span class="tabular-nums">Submitted {{ $applicationEvidence['submitted_at'] ?? $reviewingItem->created_at?->format('M d, Y') ?? '—' }}</span>
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="closeReview"
                        aria-label="Close review modal"
                        class="shrink-0 rounded-lg p-1.5 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </section>

                {{-- 2-Column Body --}}
                <div class="grid flex-1 min-h-0 gap-4 lg:grid-cols-12">
                    {{-- Left Column: Blockers + Flat Compliance List + Collapsible Snapshot --}}
                    <div class="lg:col-span-5 flex flex-col gap-3 overflow-y-auto pr-1">
                        @if (! empty($readiness['blocking_reasons']))
                            <div class="rounded-lg border border-amber-200/80 bg-amber-50/70 px-3 py-2.5 dark:border-amber-900/50 dark:bg-amber-950/20">
                                <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">Action needed before approval</p>
                                <ul class="mt-1 space-y-0.5 text-xs text-amber-900/90 dark:text-amber-200/90">
                                    @foreach ($readiness['blocking_reasons'] as $reason)
                                        <li class="flex items-start gap-1.5">
                                            <span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                                            <span>{{ $reason }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <section aria-labelledby="renewal-current-evidence" class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900/40">
                            <div class="flex items-center justify-between border-b border-zinc-200 bg-zinc-50/70 px-3.5 py-2 dark:border-zinc-800 dark:bg-zinc-900/80">
                                <h3 id="renewal-current-evidence" class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Current evidence</h3>
                                <span class="text-[11px] text-zinc-500 dark:text-zinc-400">Live compliance</span>
                            </div>
                            <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @forelse ($currentRequirements as $key => $requirement)
                                    @php
                                        $completed = $requirement['completed'] ?? null;
                                        $required = $requirement['required'] ?? null;
                                        $isComplete = (bool) ($requirement['is_complete'] ?? false);
                                        $completedLabel = $completed === null ? '—' : number_format((float) $completed, $key === 'gratis_hours' ? 2 : 0);
                                        $requiredLabel = $required === null ? '—' : number_format((float) $required, $key === 'academic' ? 2 : ($key === 'gratis_hours' ? 2 : 0));
                                    @endphp
                                    <div class="flex items-center justify-between gap-3 px-3.5 py-2">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            <span class="inline-flex size-4 shrink-0 items-center justify-center rounded-full {{ $isComplete ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }}" aria-hidden="true">
                                                @if ($isComplete)
                                                    <svg class="size-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                                @else
                                                    <span class="size-1.5 rounded-full bg-current"></span>
                                                @endif
                                            </span>
                                            <span class="truncate text-xs font-medium text-zinc-800 dark:text-zinc-200">{{ $requirement['label'] }}</span>
                                        </div>
                                        <span class="shrink-0 text-xs font-medium tabular-nums {{ $isComplete ? 'text-emerald-700 dark:text-emerald-400' : 'text-zinc-600 dark:text-zinc-300' }}">
                                            {{ $completedLabel }} / {{ $requiredLabel }} {{ $requirement['unit'] ?? '' }}
                                        </span>
                                    </div>
                                @empty
                                    <p class="px-3.5 py-3 text-xs text-zinc-500 dark:text-zinc-400">Current evidence is unavailable.</p>
                                @endforelse
                            </div>
                        </section>

                        <details class="group rounded-xl border border-zinc-200 bg-zinc-50/40 px-3.5 py-2 dark:border-zinc-800 dark:bg-zinc-900/30">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                                <span>Submitted snapshot</span>
                                <span class="flex items-center gap-2 text-[11px] text-zinc-500 dark:text-zinc-400">
                                    <span>{{ $snapshotStatus }} · Rule v{{ $applicationEvidence['rule_version'] ?? '—' }}</span>
                                    <svg class="size-3.5 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                </span>
                            </summary>
                            <div class="mt-2 space-y-1 border-t border-zinc-200 pt-2 dark:border-zinc-800">
                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Evaluated: {{ $applicationEvidence['evaluated_at'] ?? '—' }}</p>
                                @if (! $snapshotValid)
                                    <p class="text-[11px] font-medium text-amber-700 dark:text-amber-300">Snapshot unavailable or incomplete.</p>
                                @endif
                                @forelse ($snapshotEvidence['requirements'] ?? [] as $requirement)
                                    <div class="flex items-center justify-between gap-2 py-0.5 text-xs">
                                        <span class="truncate text-zinc-600 dark:text-zinc-400">{{ $requirement['label'] ?? $requirement['key'] ?? 'Requirement' }}</span>
                                        <span class="shrink-0 font-medium {{ ($requirement['is_complete'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ ($requirement['is_complete'] ?? false) ? 'Complete' : 'Incomplete' }}</span>
                                    </div>
                                @empty
                                    <p class="py-1 text-xs text-zinc-500">No requirement details were captured.</p>
                                @endforelse
                            </div>
                        </details>
                    </div>

                    {{-- Right Column: Unified Document Preview Panel --}}
                    <div
                        wire:key="renewal-docs-preview-{{ $reviewingItem->id }}"
                        x-data="{
                            previewUrl: @js($initialPreviewUrl),
                            previewLabel: @js($initialPreviewLabel),
                            previewIsImage: @js($initialPreviewIsImage),
                        }"
                        class="lg:col-span-7 flex flex-col min-h-[300px] overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900/40"
                    >
                        <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-zinc-200 bg-zinc-50/70 px-3 py-2 dark:border-zinc-800 dark:bg-zinc-900/80">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @forelse ($reviewingItem->renewalDocuments as $document)
                                    @php
                                        $docUrl = route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $document->id]);
                                        $docLabel = $document->type === 'old_cor' ? 'Old COR' : 'Gradeslip';
                                        $docIsImage = str_starts_with((string) $document->mime_type, 'image/');
                                        $docDotColor = match ($document->status) {
                                            'verified' => 'bg-emerald-500',
                                            'rejected' => 'bg-rose-500',
                                            default => 'bg-amber-500',
                                        };
                                    @endphp
                                    <button
                                        type="button"
                                        x-on:click="previewUrl = @js($docUrl); previewLabel = @js($docLabel); previewIsImage = @js($docIsImage)"
                                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
                                        :class="previewUrl === @js($docUrl)
                                            ? 'border-zinc-900 bg-zinc-900 text-white dark:border-zinc-100 dark:bg-zinc-100 dark:text-zinc-900'
                                            : 'border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800'"
                                    >
                                        <span class="size-1.5 rounded-full {{ $docDotColor }}" aria-hidden="true"></span>
                                        <span class="sr-only">Open protected document: </span>
                                        <span>{{ $docLabel }}</span>
                                        <span class="text-[10px] opacity-75">· {{ ucfirst($document->status) }}</span>
                                    </button>
                                @empty
                                    <span class="text-xs text-zinc-500">No Renewal documents uploaded.</span>
                                @endforelse
                            </div>
                            <template x-if="previewUrl">
                                <a :href="previewUrl" target="_blank" rel="noopener" class="shrink-0 text-xs font-medium text-sky-600 hover:underline dark:text-sky-400">Open in new tab ↗</a>
                            </template>
                        </div>

                        @error('document')
                            <p role="alert" class="m-2.5 shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-1 min-h-0 flex-col bg-zinc-50/50 dark:bg-zinc-950/60">
                            <template x-if="previewUrl">
                                <div class="flex h-full flex-1 flex-col min-h-0">
                                    <template x-if="previewIsImage">
                                        <img :src="previewUrl" :alt="previewLabel" class="h-full max-h-[420px] w-full object-contain p-3" />
                                    </template>
                                    <template x-if="! previewIsImage">
                                        <iframe :src="previewUrl" :title="previewLabel" class="h-full w-full min-h-[290px]"></iframe>
                                    </template>
                                </div>
                            </template>
                            <template x-if="! previewUrl">
                                <div class="flex flex-1 items-center justify-center p-6 text-xs text-zinc-500 dark:text-zinc-400">
                                    No document uploaded for preview.
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Sticky Footer --}}
                <section aria-labelledby="renewal-review-decision" class="shrink-0 space-y-2 border-t border-zinc-200 pt-2.5 dark:border-zinc-800">
                    <h3 id="renewal-review-decision" class="sr-only">Decision</h3>
                    @error('application')
                        <p role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                    @enderror

                    @if ($alreadyReviewed)
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <span class="rounded-full px-2.5 py-1 font-semibold {{ $reviewingItem->status === 'approved' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400' }}">
                                    {{ $reviewingItem->status === 'approved' ? 'Approved' : 'Rejected' }}
                                </span>
                                @if ($reviewingItem->reviewer)
                                    <span class="text-zinc-600 dark:text-zinc-300">By <strong>{{ $reviewingItem->reviewer->name }}</strong></span>
                                @endif
                                @if ($reviewingItem->reviewed_at)
                                    <span class="text-zinc-500 dark:text-zinc-400">{{ $reviewingItem->reviewed_at->format('M d, Y h:i A') }}</span>
                                @endif
                                @if ($reviewingItem->scholarshipVoucher?->code ?? $reviewingItem->voucher)
                                    <span class="font-mono font-semibold text-zinc-800 dark:text-zinc-200">Voucher: {{ $reviewingItem->scholarshipVoucher?->code ?? $reviewingItem->voucher }}</span>
                                @endif
                            </div>
                            <flux:button variant="outline" size="sm" type="button" wire:click="closeReview">Return to queue</flux:button>
                        </div>
                        @if ($reviewingItem->notes)
                            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
                                <strong>Notes:</strong> {{ $reviewingItem->notes }}
                            </div>
                        @endif
                    @else
                        <div
                            x-show="$wire.action === 'reject'"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="space-y-1 rounded-lg border border-rose-200 bg-rose-50/70 p-2.5 dark:border-rose-900/60 dark:bg-rose-950/20"
                        >
                            <label for="raqRejectionReason" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                                Rejection Reason <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                id="raqRejectionReason"
                                wire:model="rejectionReason"
                                placeholder="Enter the reason for rejection..."
                                rows="2"
                                required
                                maxlength="1000"
                                class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                            ></textarea>
                            @error('rejectionReason')
                                <p role="alert" class="text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-sky-700 dark:text-sky-300">Approval issues one unique voucher automatically.</p>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <flux:button variant="outline" size="sm" type="button" wire:click="closeReview">Return to queue</flux:button>
                                @if ($canReject)
                                    <flux:button variant="danger" size="sm" type="button" wire:click="{{ $this->action === 'reject' ? 'reject' : 'prepareRejection' }}">
                                        {{ $this->action === 'reject' ? 'Confirm Rejection' : 'Reject' }}
                                    </flux:button>
                                @endif
                                @if ($canApprove)
                                    @php
                                        $canApproveItem = $this->isItemBulkReady($reviewingItem, $readiness);
                                    @endphp
                                    <flux:button
                                        variant="primary"
                                        size="sm"
                                        type="button"
                                        loading
                                        wire:click="approve"
                                        wire:loading.attr="data-flux-loading"
                                        wire:target="approve"
                                        :disabled="! $canApproveItem"
                                    >
                                        <span wire:loading.remove wire:target="approve">Approve</span>
                                        <span wire:loading wire:target="approve">Approving…</span>
                                    </flux:button>
                                @endif
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        @endif
        </div>
    </div>
</div>
