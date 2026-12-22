<div
    x-data="{
        showBulkApprovalModal: $wire.entangle('showBulkApprovalModal'),
        documentPreviewOpen: false,
        documentPreviewUrl: '',
        documentPreviewLabel: '',
        documentPreviewIsImage: false,
        openDocumentPreview(url, label, isImage) {
            this.documentPreviewUrl = url;
            this.documentPreviewLabel = label;
            this.documentPreviewIsImage = isImage;
            this.documentPreviewOpen = true;
        },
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
            <flux:button href="{{ route('scholarship.vouchers') }}" wire:navigate size="sm" variant="filled" icon="ticket">Vouchers</flux:button>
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

    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sky-500/25 bg-sky-500/8 px-3.5 py-2 text-xs text-sky-900 dark:border-sky-500/30 dark:bg-sky-950/25 dark:text-sky-200">
        <div class="flex items-center gap-2">
            <flux:badge size="sm" color="sky">Automation + Manual Fallback</flux:badge>
            <span>Eligible Renewals are verified automatically. Manual bulk approval is only a fallback for records that remain pending or when automation is disabled.</span>
        </div>
    </div>

    <x-review.bulk-run-banner :run="$activeBulkRun" />

    @php
        $renewalViewKey = match (true) {
            $viewMode === 'pending' && $readinessFilter === 'ready' => 'ready',
            $viewMode === 'pending' && $readinessFilter === 'awaiting_verification' => 'awaiting_verification',
            $viewMode === 'pending' && $readinessFilter === 'incomplete' => 'incomplete',
            $viewMode === 'pending' && $overdueOnly => 'overdue',
            default => 'all',
        };
    @endphp
    <section class="admin-card mt-2.5 min-w-0 p-3" aria-label="Renewal filters">
        <div class="flex min-w-0 flex-wrap items-center gap-2">
            <label class="sr-only" for="renewal-search">Search Renewal applications by student name or ID</label>
            <div class="relative min-w-[220px] flex-1 max-w-md">
                <flux:icon.magnifying-glass class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-zinc-400 dark:text-zinc-500" />
                <input
                    id="renewal-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, or email"
                    aria-label="Search Renewal applications by student name or ID"
                    class="min-h-9 w-full rounded-lg border border-zinc-300 bg-white pl-8 pr-3 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-500 dark:border-zinc-700/80 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:border-zinc-500"
                >
            </div>
            @if ($viewMode !== 'history')
                <select
                    aria-label="Filter Renewal applications by view"
                    x-on:change="$wire.setTriageChip($event.target.value)"
                    class="min-h-9 rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 focus:border-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-500 dark:border-zinc-700/80 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    <option value="all" @selected($renewalViewKey === 'all')>View: All</option>
                    <option value="ready" @selected($renewalViewKey === 'ready')>View: Ready</option>
                    <option value="awaiting_verification" @selected($renewalViewKey === 'awaiting_verification')>View: Awaiting verification</option>
                    <option value="incomplete" @selected($renewalViewKey === 'incomplete')>View: Incomplete</option>
                    <option value="overdue" @selected($renewalViewKey === 'overdue')>View: Waiting &gt; 3d</option>
                </select>
            @endif
            <select
                wire:model.live="statusFilter"
                aria-label="Filter Renewal applications by status"
                class="min-h-9 rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 focus:border-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-500 dark:border-zinc-700/80 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="all">Stage: All</option>
                @if ($viewMode === 'history')
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="reversed">Reversed</option>
                @else
                    <option value="submitted">Submitted</option>
                    <option value="pending_review">Under review</option>
                @endif
            </select>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-2.5">
        @php
            $canBulkReject = auth()->user()?->hasEffectivePermission('renewal.requests.review') ?? false;
            $canUseBulkBar = $viewMode !== 'history' && ($this->canBulkApprove() || $canBulkReject);
        @endphp
        @if ($canUseBulkBar)
            @php
                $bulkSelectedCount = $bulkSelectionMode === 'filtered' ? $bulkSelectionTotal : count($selectedItemIds);
            @endphp
            <div data-bulk-selection-scope class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 {{ $bulkSelectedCount > 0 || $bulkApprovalInProgress ? 'sticky top-0 z-20 bg-white/95 shadow-sm backdrop-blur dark:bg-zinc-900/95' : '' }}">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                            <input type="checkbox" wire:model.live="selectPage" @disabled($bulkApprovalInProgress) class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select Renewals on this page">
                            Select page
                        </label>
                        <span data-bulk-selected-count class="text-xs text-zinc-500 dark:text-zinc-400">
                            @if ($bulkApprovalInProgress)
                                {{ $bulkResult['pending'] ?? 0 }} remaining
                            @else
                                {{ $bulkSelectedCount }} selected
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
                            @if ($bulkSelectedCount > 1)
                            <flux:dropdown position="bottom" align="start" data-bulk-action-dropdown>
                                <flux:button type="button" icon="bars-3-bottom-left">Bulk action</flux:button>
                                <flux:menu>
                                    <flux:menu.item as="button" type="button" icon="x-mark" class="w-full cursor-pointer" wire:click="clearBulkSelection">Deselect all</flux:menu.item>
                                    <flux:menu.separator />
                                    @if ($this->canBulkApprove())
                                        <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="prepareBulkApproval" wire:loading.attr="disabled" wire:target="prepareBulkApproval">Approve selected</flux:menu.item>
                                        <flux:menu.item as="button" type="button" icon="check-badge" class="w-full cursor-pointer" wire:click="prepareApproveAllReady" wire:loading.attr="disabled" wire:target="prepareApproveAllReady" data-manual-bulk-approval>Manual bulk approval (matching filters)</flux:menu.item>
                                    @endif
                                    @if ($bulkSelectionMode !== 'filtered' && (auth()->user()?->hasEffectivePermission('scholarship.documents.review') || $canBulkReject))
                                        <flux:menu.separator />
                                        <flux:menu.item as="button" type="button" icon="document-check" class="w-full cursor-pointer" wire:click="bulkVerifyDocuments('old_cor')" wire:loading.attr="disabled">Verify pending Old COR</flux:menu.item>
                                        <flux:menu.item as="button" type="button" icon="document-text" class="w-full cursor-pointer" wire:click="bulkVerifyDocuments('gradeslip')" wire:loading.attr="disabled">Verify pending Gradeslips</flux:menu.item>
                                    @endif
                                    @if ($bulkSelectionMode !== 'filtered' && $canBulkReject)
                                        <flux:menu.separator />
                                        <flux:menu.item as="button" type="button" icon="x-circle" class="w-full cursor-pointer text-rose-600" wire:click="confirmBulkReject" wire:loading.attr="disabled" wire:target="confirmBulkReject">Reject selected</flux:menu.item>
                                    @endif
                                </flux:menu>
                            </flux:dropdown>
                            @endif
                        @endif
                    </div>
                </div>

                @if ($bulkSelectionMode === 'filtered' && $bulkSelectedCount > 1)
                    <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/20 dark:text-emerald-200" role="status">
                        All {{ $bulkSelectionTotal }} matching pending Renewals are selected.
                        <button type="button" class="font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600" wire:click="clearBulkSelection">Deselect</button>
                    </div>
                @elseif ($bulkSelectedCount === 1)
                    <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/20 dark:text-amber-200" role="status">
                        Select at least one more review item to open bulk actions.
                        <button type="button" class="font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600" wire:click="clearBulkSelection">Deselect</button>
                    </div>
                @elseif ($selectPage && $bulkSelectedCount > 0)
                    <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-800 dark:border-sky-900/60 dark:bg-sky-950/20 dark:text-sky-200" role="status">
                        All {{ $bulkSelectedCount }} Renewals on this page are selected.
                        <button type="button" class="font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-600" wire:click="selectAllFiltered" wire:loading.attr="disabled" wire:target="selectAllFiltered">Select all matching</button>
                        <button type="button" class="font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-600" wire:click="clearBulkSelection">Deselect</button>
                    </div>
                @elseif ($bulkSelectedCount > 1)
                    <div class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
                        Selections stay active until you clear them or change a filter.
                        <button type="button" class="ml-1 font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-600" wire:click="clearBulkSelection">Deselect</button>
                    </div>
                @endif
            </div>
        @endif
            @error('bulk')
                <p role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror
            @if ($bulkResult !== [])
                <div data-bulk-result class="mt-3 rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 text-sm dark:border-zinc-800 dark:bg-zinc-950/30" role="status" aria-live="polite">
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
                                'reversed' => 'zinc',
                                default => 'amber',
                            };
                            $aiReview = $item->aiReviews
                                ->where('status', 'completed')
                                ->sortByDesc('id')
                                ->first();
                        @endphp
                        <flux:table.row wire:key="raq-row-{{ $item->id }}" class="transition-colors hover:bg-zinc-50/70 dark:hover:bg-zinc-800/35">
                            <flux:table.cell>
                                <div class="flex items-start gap-2.5">
                                    @if ($canUseBulkBar)
                                        <input
                                            type="checkbox"
                                            value="{{ $item->id }}"
                                            wire:model.live="selectedItemIds"
                                            @disabled($bulkApprovalInProgress)
                                            aria-label="Select {{ $item->user?->name ?? 'Renewal application' }}"
                                            class="mt-1 size-4 shrink-0 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                        >
                                    @endif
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
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                    <flux:badge size="sm" :color="$statusColor">{{ $item->statusLabel() }}</flux:badge>
                                    @if ($viewMode !== 'history')
                                        <x-review.days-waiting-badge :since="$item->submitted_at ?? $item->created_at" />
                                    @endif
                                    @if ($item->overrideDecisions->isNotEmpty())
                                        @php
                                            $latestOverride = $item->overrideDecisions->sortByDesc('id')->first();
                                        @endphp
                                        <x-review.overridden-badge
                                            :reason="$latestOverride?->reason"
                                            :approver-name="$latestOverride?->approver?->name"
                                            :created-at="$latestOverride?->created_at"
                                        />
                                    @endif
                                    @if ($aiReview)
                                        <x-review.ai-triage-badge :review="$aiReview" />
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex flex-col items-start gap-1">
                                    <flux:badge size="sm" :color="$readinessColor">{{ $readiness['label'] }}</flux:badge>
                                    <x-review.blocker-pills :readiness="$readiness" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                @php
                                    $gradeSlipDoc = $item->renewalDocuments->firstWhere('type', 'gradeslip');
                                    $oldCorDoc = $item->renewalDocuments->firstWhere('type', 'old_cor');
                                    $canRowApprove = auth()->user()->hasEffectivePermission('renewal.requests.approve');
                                    $gradeSlipUrl = $gradeSlipDoc
                                        ? route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $gradeSlipDoc->id])
                                        : '';
                                    $oldCorUrl = $oldCorDoc
                                        ? route('scholarship.documents.file', ['type' => 'renewal-document', 'document' => $oldCorDoc->id])
                                        : '';
                                    $gradeSlipIsImage = $gradeSlipDoc && str_starts_with((string) $gradeSlipDoc->mime_type, 'image/');
                                    $oldCorIsImage = $oldCorDoc && str_starts_with((string) $oldCorDoc->mime_type, 'image/');
                                @endphp
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" icon="eye">Review</flux:menu.item>
                                        @if ($item->status === 'approved' && auth()->user()?->canOverrideScholarshipDecisions())
                                            <flux:menu.item wire:click="prepareRenewalReversal({{ $item->id }})" icon="arrow-uturn-left">Reverse approval</flux:menu.item>
                                        @endif
                                        @if ($viewMode !== 'history' && $canRowApprove)
                                            <flux:menu.item wire:click="quickApprove({{ $item->id }})" icon="check-circle">Quick Approve</flux:menu.item>
                                        @endif
                                        @if ($gradeSlipDoc)
                                            <flux:menu.item
                                                as="button"
                                                type="button"
                                                data-document-preview-url="{{ $gradeSlipUrl }}"
                                                data-document-preview-label="Grade Slip"
                                                data-document-preview-is-image="{{ $gradeSlipIsImage ? 'true' : 'false' }}"
                                                x-on:click.prevent="openDocumentPreview($el.dataset.documentPreviewUrl, $el.dataset.documentPreviewLabel, $el.dataset.documentPreviewIsImage === 'true')"
                                                icon="document-text"
                                            >View Grade Slip</flux:menu.item>
                                        @endif
                                        @if ($oldCorDoc)
                                            <flux:menu.item
                                                as="button"
                                                type="button"
                                                data-document-preview-url="{{ $oldCorUrl }}"
                                                data-document-preview-label="Old COR"
                                                data-document-preview-is-image="{{ $oldCorIsImage ? 'true' : 'false' }}"
                                                x-on:click.prevent="openDocumentPreview($el.dataset.documentPreviewUrl, $el.dataset.documentPreviewLabel, $el.dataset.documentPreviewIsImage === 'true')"
                                                icon="document"
                                            >View Old COR</flux:menu.item>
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

    {{-- Protected document preview stays on the queue page. --}}
    <div
        x-show="documentPreviewOpen"
        x-cloak
        x-on:click.self="documentPreviewOpen = false"
        x-on:keydown.escape.window="if (!['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && !$event.target.isContentEditable && documentPreviewOpen) documentPreviewOpen = false"
        class="grc-modal-backdrop z-[70]"
        role="dialog"
        aria-modal="true"
        aria-labelledby="renewal-document-preview-title"
    >
        <div
            data-renewal-document-preview-modal
            class="grc-modal-shell flex max-h-[calc(100dvh-2rem)] w-full max-w-[min(64rem,calc(100vw-2rem))] flex-col overflow-hidden"
            x-on:click.stop
            x-trap.noscroll="documentPreviewOpen"
            tabindex="-1"
        >
            <div class="grc-modal-header">
                <div class="min-w-0">
                    <h2 id="renewal-document-preview-title" x-text="documentPreviewLabel || 'Document preview'"></h2>
                    <p class="grc-modal-subtitle mt-1">Protected Renewal document</p>
                </div>
                <button
                    type="button"
                    x-on:click="documentPreviewOpen = false"
                    aria-label="Close document preview"
                    class="shrink-0 rounded-lg p-1.5 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="mt-4 min-h-0 flex-1 overflow-hidden rounded-lg border border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950/60">
                <template x-if="documentPreviewUrl && documentPreviewIsImage">
                    <div class="flex min-h-[20rem] items-center justify-center overflow-auto p-4">
                        <img :src="documentPreviewUrl" :alt="documentPreviewLabel" class="max-h-[calc(100dvh-8rem)] max-w-full object-contain" />
                    </div>
                </template>
                <template x-if="documentPreviewUrl && ! documentPreviewIsImage">
                    <iframe :src="documentPreviewUrl" :title="documentPreviewLabel" class="h-[min(70vh,calc(100dvh-8rem))] min-h-[20rem] w-full border-0"></iframe>
                </template>
                <template x-if="! documentPreviewUrl">
                    <div class="flex min-h-[20rem] items-center justify-center p-6 text-sm text-zinc-500 dark:text-zinc-400">No document is available for preview.</div>
                </template>
            </div>
        </div>
    </div>

    <div
        x-show="showBulkApprovalModal"
        x-cloak
        x-on:click.self="showBulkApprovalModal = false; $wire.cancelBulkApproval()"
        x-on:keydown.escape.window="if (!['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && !$event.target.isContentEditable) { showBulkApprovalModal = false; $wire.cancelBulkApproval(); }"
        class="grc-modal-backdrop z-[70]"
        role="dialog"
        aria-modal="true"
        aria-labelledby="renewal-bulk-approval-title"
    >
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop x-trap.noscroll="showBulkApprovalModal" tabindex="-1">
            <h3 id="renewal-bulk-approval-title">Approve selected Renewals?</h3>
            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">Each request will be rechecked against its immutable rule version and current verified evidence before one voucher is issued. Records selected by filters are processed in batches of 25 and ineligible requests remain pending.</p>
            <div class="grc-modal-footer">
                <flux:button type="button" variant="filled" x-on:click="showBulkApprovalModal = false; $wire.cancelBulkApproval()">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="bulkApprove" wire:loading.attr="disabled" wire:target="bulkApprove">
                    <span wire:loading.remove wire:target="bulkApprove">Confirm approval</span>
                    <span wire:loading wire:target="bulkApprove">Approving…</span>
                </flux:button>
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

    <x-review.approve-all-ready-modal
        :show="$showApproveAllReadyModal"
        :count="$approveAllReadyCount"
        entity-label="pending renewals"
        action-label="Approve"
        confirm-action="approveAllReady"
        cancel-action="cancelApproveAllReady"
    />

    <x-confirm-modal
        :show="$showRenewalReversalModal"
        title="Reverse this approved Renewal?"
        confirm-label="Reverse approval"
        confirm-action="confirmRenewalReversal"
        cancel-action="cancelRenewalReversal"
    >
        <p>The action will be recorded in the audit history. An issued, unredeemed voucher will be voided. A redeemed voucher blocks reversal.</p>
        <flux:textarea class="mt-3" wire:model="renewalReversalReason" label="Reason" rows="3" maxlength="1000" required />
        <flux:error name="renewalReversalReason" />
        <flux:error name="renewal" />
    </x-confirm-modal>

    {{-- Review Modal --}}
    <div
        x-show="$wire.showReviewModal"
        x-cloak
        x-on:keydown.escape.window="if (!['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && !$event.target.isContentEditable && $wire.showReviewModal) { $wire.closeReview(); }"
        class="grc-modal-backdrop z-[60]"
        role="dialog"
        aria-modal="true"
        aria-label="Review Renewal Request"
    >
        <div data-renewal-review-modal class="grc-modal-shell grc-review-workspace-modal grc-renewal-review-modal w-full overflow-hidden" x-on:click.stop>
        @if ($reviewingItem)
            @php
                $alreadyReviewed = in_array($reviewingItem->status, ['approved', 'rejected', 'reversed']);
                $canApprove = auth()->user()->hasEffectivePermission('renewal.requests.approve');
                $canReject = auth()->user()->can('renewal.requests.review');
                $canOverride = auth()->user()->canOverrideScholarshipDecisions();
                $applicationEvidence = $reviewEvidence['application'] ?? [];
                $snapshotEvidence = $reviewEvidence['snapshot'] ?? [];
                $currentRequirements = $reviewEvidence['current_requirements'] ?? [];
                $readiness = $reviewEvidence['readiness'] ?? [];
                $readinessIsReady = (bool) ($readiness['is_ready'] ?? false);
                $snapshotStatus = $applicationEvidence['snapshot_status'] ?? 'Snapshot unavailable';
                $snapshotValid = ($applicationEvidence['snapshot_integrity'] ?? null) === 'valid';

                $activeDoc = collect($latestDocuments)->firstWhere('id', $activeDocumentId) ?? ($latestDocuments[0] ?? null);
                $initialPreviewUrl = $activeDoc['url'] ?? '';
                $initialPreviewLabel = $activeDoc['label'] ?? '';
                $initialPreviewIsImage = (bool) ($activeDoc['is_image'] ?? false);
            @endphp

            <div class="flex h-full min-h-0 flex-col gap-3">
                {{-- Compact application identity --}}
                <section aria-labelledby="renewal-application-summary" class="shrink-0 flex items-start justify-between gap-4 border-b border-zinc-200 pb-3 dark:border-zinc-800">
                    <h3 id="renewal-application-summary" class="sr-only">Application summary</h3>
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <flux:heading size="lg" class="truncate">{{ $applicationEvidence['student_name'] ?? $reviewingItem->user?->name ?? 'Review Renewal Request' }}</flux:heading>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $readinessIsReady ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                <span class="size-1.5 rounded-full {{ $readinessIsReady ? 'bg-emerald-500' : 'bg-amber-500' }}" aria-hidden="true"></span>
                                {{ $readiness['label'] ?? 'Needs review' }}
                            </span>
                            @if (! $alreadyReviewed)
                                <x-review.days-waiting-badge :since="$reviewingItem->submitted_at ?? $reviewingItem->created_at" />
                            @endif
                            @if ($reviewingItem->overrideDecisions->isNotEmpty())
                                @php
                                    $latestOverride = $reviewingItem->overrideDecisions->sortByDesc('id')->first();
                                @endphp
                                <x-review.overridden-badge
                                    :reason="$latestOverride?->reason"
                                    :approver-name="$latestOverride?->approver?->name"
                                    :created-at="$latestOverride?->created_at"
                                />
                            @endif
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

                {{-- Review workspace --}}
                <div class="grid min-h-0 flex-1 gap-3 overflow-y-auto lg:grid-cols-12 lg:overflow-hidden">
                    {{-- Evidence stays scannable; secondary submission details stay collapsed. --}}
                    <div class="flex min-h-0 flex-col gap-3 overflow-y-auto pr-1 lg:col-span-5" data-renewal-review-evidence>
                        @if ($readinessIsReady)
                            <div data-renewal-readiness class="flex shrink-0 items-center gap-2.5 rounded-lg border border-emerald-500/25 bg-emerald-500/8 px-3 py-2.5 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/8 dark:text-emerald-300">
                                <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-500/15" aria-hidden="true">
                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold">Ready for approval</p>
                                    <p class="mt-0.5 text-[11px] text-emerald-700/80 dark:text-emerald-300/80">All current requirements are complete.</p>
                                </div>
                            </div>
                        @else
                            <details data-renewal-readiness class="group shrink-0 rounded-lg border border-amber-500/30 bg-amber-500/8 px-3 py-2.5 text-amber-800 dark:border-amber-400/20 dark:bg-amber-400/8 dark:text-amber-200">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                                    <span class="flex min-w-0 items-center gap-2.5">
                                        <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-300" aria-hidden="true">
                                            <span class="size-1.5 rounded-full bg-current"></span>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-xs font-semibold">Approval blocked</span>
                                            <span class="mt-0.5 block truncate text-[11px] text-amber-800/80 dark:text-amber-200/80">{{ count($readiness['blocking_reasons'] ?? []) }} {{ count($readiness['blocking_reasons'] ?? []) === 1 ? 'item needs' : 'items need' }} attention</span>
                                        </span>
                                    </span>
                                    <span class="flex shrink-0 items-center gap-1.5 text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                        Details
                                        <svg class="size-3.5 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                    </span>
                                </summary>
                                <ul class="mt-2 space-y-1 border-t border-amber-500/20 pt-2 text-[11px] text-amber-900/90 dark:border-amber-400/15 dark:text-amber-100/90">
                                    @forelse ($readiness['blocking_reasons'] ?? [] as $reason)
                                        <li class="flex items-start gap-1.5">
                                            <span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                                            <span>{{ $reason }}</span>
                                        </li>
                                    @empty
                                        <li>Current evidence does not meet every approval requirement.</li>
                                    @endforelse
                                </ul>
                            </details>
                        @endif

                        <section data-renewal-current-evidence aria-labelledby="renewal-current-evidence" class="shrink-0 overflow-hidden rounded-lg border border-zinc-200/80 bg-zinc-50/60 dark:border-zinc-800 dark:bg-zinc-950/35">
                            <div class="flex items-center justify-between border-b border-zinc-200/80 px-3.5 py-2.5 dark:border-zinc-800">
                                <h3 id="renewal-current-evidence" class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Current evidence</h3>
                                <span class="text-[11px] text-zinc-500 dark:text-zinc-400">Live</span>
                            </div>
                            <div class="divide-y divide-zinc-200/70 dark:divide-zinc-800/80">
                                @forelse ($currentRequirements as $key => $requirement)
                                    @php
                                        $completed = $requirement['completed'] ?? null;
                                        $required = $requirement['required'] ?? null;
                                        $isComplete = (bool) ($requirement['is_complete'] ?? false);
                                        $completedLabel = $completed === null ? '—' : number_format((float) $completed, $key === 'gratis_hours' ? 2 : 0);
                                        $requiredLabel = $required === null ? '—' : number_format((float) $required, $key === 'academic' ? 2 : ($key === 'gratis_hours' ? 2 : 0));
                                    @endphp
                                    <div class="flex items-center justify-between gap-3 px-3.5 py-2.5">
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

                        <details data-renewal-snapshot class="group shrink-0 rounded-lg border border-zinc-200/80 bg-transparent px-3.5 py-2.5 dark:border-zinc-800">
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

                    {{-- Document preview gets the strongest visual weight. --}}
                    <div
                        data-renewal-document-preview
                        wire:key="renewal-docs-preview-{{ $reviewingItem->id }}-{{ $activeDoc['id'] ?? 'none' }}"
                        x-data="{
                            showDocRejectInput: false,
                            docRejectReason: '',
                        }"
                        class="flex min-h-[18rem] min-w-0 flex-col overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900/40 lg:col-span-7"
                    >
                        <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-zinc-200 bg-zinc-50/70 px-3 py-2 dark:border-zinc-800 dark:bg-zinc-900/80">
                            <div class="flex min-w-0 flex-wrap items-center gap-1.5" role="group" aria-label="Renewal documents">
                                @forelse ($latestDocuments as $document)
                                    @php
                                        $isActiveDoc = $activeDoc && $activeDoc['id'] === $document['id'];
                                        $docDotColor = match ($document['status']) {
                                            'verified' => 'bg-emerald-500',
                                            'rejected' => 'bg-rose-500',
                                            default => 'bg-amber-500',
                                        };
                                    @endphp
                                    <button
                                        type="button"
                                        wire:click="selectDocument({{ $document['id'] }})"
                                        x-on:click="showDocRejectInput = false; docRejectReason = ''"
                                        aria-pressed="{{ $isActiveDoc ? 'true' : 'false' }}"
                                        class="inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-[11px] font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 {{ $isActiveDoc ? 'border-zinc-900 bg-zinc-900 text-white dark:border-zinc-100 dark:bg-zinc-100 dark:text-zinc-900' : 'border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800' }}"
                                    >
                                        <span class="size-1.5 rounded-full {{ $docDotColor }}" aria-hidden="true"></span>
                                        <span class="sr-only">Open protected document: </span>
                                        <span>{{ $document['label'] }}</span>
                                        <span class="text-[10px] opacity-75">· {{ ucfirst($document['status']) }}</span>
                                    </button>
                                @empty
                                    <span class="text-xs text-zinc-500">No Renewal documents uploaded.</span>
                                @endforelse
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                @if (! $alreadyReviewed && $canReject && $activeDoc)
                                    @if ($activeDoc['status'] !== 'verified' && $activeDoc['available'])
                                        <flux:button
                                            type="button"
                                            size="xs"
                                            variant="filled"
                                            icon="check"
                                            wire:click="verifyDocument({{ $activeDoc['id'] }})"
                                            wire:loading.attr="disabled"
                                            wire:target="verifyDocument,rejectDocument,requestDocumentReupload,overrideApproveDocument"
                                        >
                                            Verify Doc
                                        </flux:button>
                                    @endif
                                    @if ($activeDoc['status'] !== 'rejected')
                                        <flux:button
                                            type="button"
                                            size="xs"
                                            variant="ghost"
                                            icon="x-mark"
                                            class="text-rose-600 dark:text-rose-400"
                                            x-on:click="showDocRejectInput = !showDocRejectInput"
                                        >
                                            Reject Doc
                                        </flux:button>
                                    @endif
                                @endif
                                @if ($activeDoc && $activeDoc['available'])
                                    <a href="{{ $activeDoc['url'] }}" target="_blank" rel="noopener" class="shrink-0 text-[11px] font-medium text-sky-600 underline-offset-2 hover:underline dark:text-sky-400">Open in new tab ↗</a>
                                @endif
                            </div>
                        </div>

                        @if ($activeDoc)
                            <div x-show="showDocRejectInput" x-cloak class="space-y-2 border-b border-rose-200 bg-rose-50/70 px-3 py-2.5 dark:border-rose-900/50 dark:bg-rose-950/30">
                                <x-review.reject-reason-presets
                                    :presets="\App\Support\ReviewPresets::forWorkflow('renewal_document')"
                                    alpine-target="docRejectReason"
                                />
                                <div class="flex flex-wrap items-center gap-2">
                                    <input
                                        type="text"
                                        x-model="docRejectReason"
                                        placeholder="Reason for rejecting this document..."
                                        aria-label="Document rejection reason"
                                        class="min-h-8 flex-1 rounded-md border border-rose-300 bg-white px-2.5 text-xs text-zinc-900 dark:border-rose-800 dark:bg-zinc-950 dark:text-zinc-100"
                                    >
                                    <flux:button
                                        type="button"
                                        size="xs"
                                        variant="danger"
                                        x-on:click="$wire.rejectDocument({{ $activeDoc['id'] }}, docRejectReason); if (docRejectReason.trim().length >= 3) { showDocRejectInput = false; docRejectReason = ''; }"
                                        wire:loading.attr="disabled"
                                        wire:target="rejectDocument"
                                    >
                                        Confirm Reject
                                    </flux:button>
                                    <flux:button type="button" size="xs" variant="ghost" x-on:click="showDocRejectInput = false; docRejectReason = ''">Cancel</flux:button>
                                </div>
                            </div>
                        @endif

                        @error('document')
                            <p role="alert" class="m-2.5 shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                        @enderror

                        <x-review.document-preview
                            :url="$initialPreviewUrl"
                            :label="$initialPreviewLabel ?: 'Document'"
                            :is-image="$initialPreviewIsImage"
                            :unavailable="$activeDoc !== null && ! $activeDoc['available']"
                            :unavailable-reason="$activeDoc['unavailable_reason'] ?? 'The private document file is unavailable.'"
                            :document-id="$activeDoc['id'] ?? null"
                            :can-request-reupload="! $alreadyReviewed && $canReject && $activeDoc !== null && $activeDoc['status'] !== 'rejected'"
                            :request-reupload-action="$activeDoc ? 'requestDocumentReupload('.$activeDoc['id'].')' : null"
                            :can-override="! $alreadyReviewed && $canOverride && $activeDoc !== null && $activeDoc['status'] !== 'verified'"
                            override-action="overrideApproveDocument"
                        />

                        @if (! empty($olderDocuments))
                            <details class="shrink-0 border-t border-zinc-200 bg-zinc-50/70 px-3 py-2 text-xs dark:border-zinc-800 dark:bg-zinc-900/60">
                                <summary class="cursor-pointer font-medium text-zinc-600 dark:text-zinc-300">
                                    Document history ({{ count($olderDocuments) }} older)
                                </summary>
                                <ul class="mt-2 space-y-1">
                                    @foreach ($olderDocuments as $oldDoc)
                                        <li class="flex items-center justify-between gap-2 text-zinc-500 dark:text-zinc-400">
                                            <span>{{ $oldDoc['label'] }} · {{ ucfirst($oldDoc['status']) }} · {{ $oldDoc['created_at'] ?? '—' }}</span>
                                            @if ($oldDoc['available'] && filled($oldDoc['url']))
                                                <a href="{{ $oldDoc['url'] }}" target="_blank" rel="noopener" class="text-sky-600 hover:underline dark:text-sky-400">Open ↗</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">File unavailable</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                </div>

                {{-- One focused decision area --}}
                <section data-renewal-decision aria-labelledby="renewal-review-decision" class="shrink-0 space-y-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    <h3 id="renewal-review-decision" class="sr-only">Decision</h3>
                    @error('application')
                        <p role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                    @enderror

                    @if ($alreadyReviewed)
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <span class="rounded-full px-2.5 py-1 font-semibold {{ $reviewingItem->status === 'approved' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : ($reviewingItem->status === 'reversed' ? 'bg-zinc-500/10 text-zinc-600 dark:text-zinc-400' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400') }}">
                                    {{ $reviewingItem->statusLabel() }}
                                </span>
                                @if ($reviewingItem->status === 'approved' && $canOverride)
                                    <flux:button variant="danger" size="sm" type="button" wire:click="prepareRenewalReversal({{ $reviewingItem->id }})">Reverse approval</flux:button>
                                @endif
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
                        @php
                            $canApproveItem = $canApprove && $this->isItemBulkReady($reviewingItem, $readiness);
                        @endphp
                        <div
                            x-show="$wire.action === 'reject'"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="space-y-2 rounded-lg border border-rose-200 bg-rose-50/70 p-2.5 dark:border-rose-900/60 dark:bg-rose-950/20"
                        >
                            <label for="raqRejectionReason" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                                Rejection Reason <span class="text-rose-500">*</span>
                            </label>
                            <x-review.reject-reason-presets
                                :presets="\App\Support\ReviewPresets::forWorkflow('renewal')"
                                model="rejectionReason"
                            />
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

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">A unique voucher is created automatically after approval.</p>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <flux:button variant="outline" size="sm" type="button" wire:click="closeReview">Return to queue</flux:button>
                                @if ($canReject)
                                    @if ($this->action === 'reject')
                                        <flux:button variant="filled" size="sm" type="button" wire:click="cancelAction">Cancel</flux:button>
                                        <flux:button variant="danger" size="sm" type="button" wire:click="reject" wire:loading.attr="disabled" wire:target="reject">
                                            <span wire:loading.remove wire:target="reject">Confirm Rejection</span>
                                            <span wire:loading wire:target="reject">Rejecting…</span>
                                        </flux:button>
                                    @else
                                        <flux:button variant="danger" size="sm" type="button" wire:click="prepareRejection">Reject</flux:button>
                                    @endif
                                @endif
                                @if ($canApprove)
                                    <flux:button
                                        variant="outline"
                                        size="sm"
                                        type="button"
                                        wire:click="approve"
                                        wire:loading.attr="disabled"
                                        wire:target="approve,approveAndNext"
                                        :disabled="! $canApproveItem"
                                    >
                                        <span wire:loading.remove wire:target="approve">Approve</span>
                                        <span wire:loading wire:target="approve">Approving…</span>
                                    </flux:button>
                                    <flux:button
                                        variant="primary"
                                        size="sm"
                                        type="button"
                                        icon="forward"
                                        wire:click="approveAndNext"
                                        wire:loading.attr="disabled"
                                        wire:target="approve,approveAndNext"
                                        :disabled="! $canApproveItem"
                                    >
                                        <span wire:loading.remove wire:target="approveAndNext">Approve &amp; Next</span>
                                        <span wire:loading wire:target="approveAndNext">Approving…</span>
                                    </flux:button>
                                @endif
                            </div>
                        </div>
                        <div
                            class="mt-2 hidden items-center justify-end gap-3 text-[11px] text-zinc-500 sm:flex dark:text-zinc-400"
                            x-on:keydown.window="
                                if (['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) || $event.target.isContentEditable || $event.metaKey || $event.ctrlKey || $event.altKey) return;
                                if ($event.key.toLowerCase() === 'a' && {{ $canApproveItem ? 'true' : 'false' }}) { $event.preventDefault(); $wire.approveAndNext(); }
                                if ($event.key.toLowerCase() === 'r' && {{ $canReject ? 'true' : 'false' }}) { $event.preventDefault(); $wire.prepareRejection(); }
                            "
                        >
                            <span><kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-600">A</kbd> Approve &amp; Next</span>
                            <span><kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-600">R</kbd> Reject</span>
                            <span><kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-600">Esc</kbd> Close</span>
                        </div>
                    @endif
                </section>
            </div>
        @endif
        </div>
    </div>
</div>
