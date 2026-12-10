<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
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

    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Scholarship Operations</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Renewal</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="document-check" class="size-5" />
            </div>
            <flux:heading size="xl">Renewal Approval Queue</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Verify submitted Old COR, Grade Slips, and compliance readiness for semester Renewal approvals.</flux:text>
    </div>

    <div class="admin-header">
        <div>
            <flux:heading>Renewal Management</flux:heading>
            <flux:subheading>{{ $currentTerm?->label ?? 'No active term' }} · Review pending renewal requests or manage periods and grade slips.</flux:subheading>
        </div>
        <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-full sm:flex-wrap sm:items-center sm:justify-end min-[1700px]:w-auto">
            @can('renewal.window.manage')
                <flux:button type="button" wire:click="openSupportingModule('periods')" size="sm" variant="outline" icon="calendar-days">Manage Periods</flux:button>
            @endcan
            @can('grade.slips.verify')
                <flux:button type="button" wire:click="openSupportingModule('grade-slips')" size="sm" variant="outline" icon="document-check">Review Grade Slips</flux:button>
            @endcan
            @canany(['renewal.requests.review', 'renewal.requests.approve'])
                <flux:button type="button" wire:click="openSupportingModule('history')" size="sm" variant="outline" icon="clock">Renewal History</flux:button>
            @endcanany
        </div>
    </div>

    <flux:separator class="mb-6" />

    <section class="grid gap-4 md:grid-cols-2 lg:grid-cols-3" aria-label="Renewal queue summary">
        @foreach ([
            ['label' => 'Total requests', 'value' => $queueStats['total'], 'icon' => 'document-check', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Ready to approve (page)', 'value' => $queueStats['ready'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Needs attention (page)', 'value' => $queueStats['attention'], 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ] as $stat)
            <section class="admin-stat" wire:key="renewal-stat-{{ $loop->index }}">
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ number_format($stat['value']) }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </section>
        @endforeach
    </section>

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
    </section>

    <div class="admin-card admin-table-panel mt-4">
        @if ($this->canBulkApprove())
            <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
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
        <div class="w-full overflow-x-auto scrollbar-hide">
            <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column>Student Name</flux:table.column>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Submitted Date</flux:table.column>
                    <flux:table.column>Preferred Renewal Date</flux:table.column>
                    <flux:table.column align="center">Status</flux:table.column>
                    <flux:table.column>Readiness</flux:table.column>
                    <flux:table.column class="w-28 text-right">Actions</flux:table.column>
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
                                <flux:badge size="sm" :color="$statusColor">{{ $item->statusLabel() }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="$readinessColor">{{ $readiness['label'] }}</flux:badge>
                                @if (! empty($readiness['blocking_reasons']))
                                    <span class="ml-2 inline-block max-w-[18rem] truncate align-middle text-xs text-zinc-500 dark:text-zinc-400" title="{{ $readiness['blocking_reasons'][0] }}">{{ $readiness['blocking_reasons'][0] }}</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="w-28 whitespace-nowrap text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" icon="check-circle">Review</flux:menu.item>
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
                <button type="button" x-on:click="if (window.confirm('Approve the selected Renewal requests and issue their vouchers?')) $wire.bulkApprove()" wire:loading.attr="disabled" wire:target="bulkApprove" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50"><span wire:loading wire:target="bulkApprove" class="inline-flex"></span><span wire:loading.remove wire:target="bulkApprove">Confirm approval</span><span wire:loading wire:target="bulkApprove">Approving…</span></button>
            </div>
        </div>
    </div>

    {{-- Review Modal --}}
    <flux:modal name="renewal-approval-review" wire:model="showReviewModal" :closable="false" focusable x-trap.noscroll="showReviewModal" class="grc-modal-shell grc-user-info-modal w-full">
        @if ($reviewingItem)
            @php
                $alreadyReviewed = in_array($reviewingItem->status, ['approved', 'rejected']);
                $canApprove = auth()->user()->isScholarshipHead()
                    && auth()->user()->hasEffectivePermission('renewal.requests.approve');
                $canReject = auth()->user()->can('renewal.requests.review');
                $canReviewDocuments = auth()->user()->hasEffectivePermission('scholarship.documents.review');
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
                            class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-semibold text-zinc-600 hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        >

                            <span class="hidden sm:inline">Return to queue</span>
                        </button>
                    </flux:modal.close>
                </div>

                <section aria-labelledby="renewal-application-summary" class="space-y-3">
                    <h3 id="renewal-application-summary" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Application summary</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                    <x-detail-card title="Student" icon="user" accent="sky">
                        <x-detail-row label="Name" :value="$applicationEvidence['student_name'] ?? $reviewingItem->user?->name ?? '—'" long />
                        <x-detail-row label="Student ID" :value="$applicationEvidence['user_code'] ?? $reviewingItem->user?->user_code ?? '—'" />
                        <x-detail-row label="Department" :value="$applicationEvidence['department'] ?? '—'" long />
                    </x-detail-card>
                    <x-detail-card title="Application" icon="document-text" accent="violet">
                        <x-detail-row label="Term" :value="$applicationEvidence['term'] ?? $reviewingItem->academicTerm?->label ?? '—'" long />
                        <x-detail-row label="Submitted" :value="$applicationEvidence['submitted_at'] ?? $reviewingItem->created_at?->format('F d, Y') ?? '—'" />
                        <x-detail-row label="Renewal date" :value="$reviewingItem->selected_renewal_date?->format('F d, Y') ?? '—'" />
                    </x-detail-card>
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
                </section>

                <section aria-labelledby="renewal-submitted-snapshot" class="space-y-4">
                    <h3 id="renewal-submitted-snapshot" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Submitted snapshot</h3>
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
                </section>

                {{-- Evidence and decision panels --}}
                <div class="space-y-5">
                    {{-- Evidence and documents --}}
                    <section aria-labelledby="renewal-current-evidence" class="space-y-4">
                        <h3 id="renewal-current-evidence" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Current evidence and documents</h3>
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
                                                <button type="button" x-on:click.prevent="if (window.confirm('Mark this document as verified?')) $wire.verifyDocument({{ $document->id }})" wire:loading.attr="disabled" wire:target="verifyDocument" class="inline-flex items-center justify-center gap-1.5 rounded-md border border-emerald-300 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 disabled:opacity-50 dark:border-emerald-800 dark:text-emerald-300 dark:hover:bg-emerald-950/30"><span wire:loading wire:target="verifyDocument" class="inline-flex"></span>Verify</button>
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
                    </section>

                    {{-- Decision --}}
                    <section aria-labelledby="renewal-review-decision" class="space-y-4">
                        <h3 id="renewal-review-decision" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Decision</h3>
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
                                            :disabled="! ($readiness['is_ready'] ?? false)"
                                            class="w-full"
                                        >

                                            <span wire:loading.remove wire:target="approve">Approve</span>
                                            <span wire:loading wire:target="approve">Approving…</span>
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
                    </section>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <flux:modal.close>
                    <flux:button variant="filled" type="button" wire:click="closeReview">
                        Return to queue
                    </flux:button>
                </flux:modal.close>
            </div>
        @endif
    </flux:modal>
    <flux:modal :closable="false" wire:model.self="showSupportingModuleModal" class="w-[95vw] max-w-7xl">
        @if ($showSupportingModuleModal)
            <div class="max-h-[82vh] overflow-y-auto">
                <div class="mb-4 flex justify-end">
                    <flux:button type="button" size="sm" variant="ghost" wire:click="closeSupportingModule">Close</flux:button>
                </div>
                @if ($activeSupportingModule === 'periods')
                    <livewire:renewal-windows :key="'renewal-periods-inline'" />
                @elseif ($activeSupportingModule === 'grade-slips')
                    <livewire:admin-grade-slips :key="'renewal-grade-slips-inline'" />
                @elseif ($activeSupportingModule === 'history')
                    <livewire:renewal-requests :key="'renewal-history-inline'" />
                @endif
            </div>
        @endif
    </flux:modal>
</div>
