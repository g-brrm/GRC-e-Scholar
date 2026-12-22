<div
    x-data="{ showReviewModal: $wire.entangle('showReviewModal'), showBulkApprovalModal: $wire.entangle('showBulkApprovalModal') }"
    class="admin-page min-w-0"
>
    <x-admin-module-header
        :title="auth()->user()?->hasRole('superadmin') ? 'Updating' : 'Updating Progress Tracker'"
        icon="arrow-path"
        description="Track Midterm and Finals scholar progress. Complete submissions are recorded automatically; incomplete records stay here for follow-up."
        management-title="Updating Progress Tracker"
        :management-description="$termFilter === 'none' ? 'No active academic term' : ($currentTerm?->label ?? 'All academic terms')"
    >
        @if (auth()->user()?->hasRole('superadmin'))
            <x-slot:actions>
                <flux:button href="{{ route('academic-year-semester', ['tab' => 'updating-periods']) }}" wire:navigate size="sm" variant="primary" icon="calendar-days">Manage Periods</flux:button>
            </x-slot:actions>
        @endif
    </x-admin-module-header>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-500/25 bg-emerald-500/8 px-3.5 py-2.5 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-950/25 dark:text-emerald-200">
        <div class="flex flex-wrap items-center gap-2">
            <flux:badge size="sm" color="emerald">Updating Progress Tracker</flux:badge>
            <span>Complete submissions are auto-approved when Auto-Updating is enabled for their cycle; incomplete records stay here for follow-up.</span>
        </div>
        @if (auth()->user()?->hasRole('superadmin'))
            <a href="{{ route('academic-year-semester', ['tab' => 'updating-periods']) }}" wire:navigate class="font-semibold underline underline-offset-2 hover:opacity-80">Period settings</a>
        @endif
    </div>

    <x-review.bulk-run-banner :run="$activeBulkRun" />

    @php
        $updatingStats = [
            [
                'label' => 'Tracked records',
                'value' => $queueStats['total'],
                'icon' => 'arrow-path',
                'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400',
                'wireClick' => $applicationFilter === 'pending' ? "\$set('readinessFilter', 'all')" : null,
                'active' => $applicationFilter === 'pending' && $readinessFilter === 'all',
            ],
            [
                'label' => 'Complete / Ready (this page)',
                'value' => $queueStats['ready'],
                'icon' => 'check-circle',
                'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                'wireClick' => $applicationFilter === 'pending' ? "\$set('readinessFilter', 'ready')" : null,
                'active' => $applicationFilter === 'pending' && $readinessFilter === 'ready',
            ],
            [
                'label' => 'Incomplete / Follow-up (this page)',
                'value' => $queueStats['attention'],
                'icon' => 'clock',
                'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
                'wireClick' => $applicationFilter === 'pending' ? "\$set('readinessFilter', 'needs_attention')" : null,
                'active' => $applicationFilter === 'pending' && $readinessFilter === 'needs_attention',
            ],
        ];
    @endphp
    <x-admin-stat-strip
        label="Updating queue summary"
        key-prefix="updating-stat"
        :stats="$updatingStats"
    />

    @php
        $activeFilterCount = collect([
            trim((string) $search) !== '',
            $applicationFilter !== 'pending',
            $statusFilter !== 'all',
            $readinessFilter !== 'all',
            $overdueFilter !== 'all',
        ])->filter()->count();
    @endphp
    @php
        $updatingViewKey = match (true) {
            $applicationFilter === 'pending' && $readinessFilter === 'ready' => 'ready',
            $applicationFilter === 'pending' && $readinessFilter === 'incomplete' => 'incomplete',
            $applicationFilter === 'pending' && $overdueFilter === 'overdue' => 'overdue',
            $applicationFilter === 'pending' => 'pending',
            default => $applicationFilter,
        };
    @endphp
    <section class="admin-card mt-2.5 min-w-0 p-3" aria-label="Updating filters">
        <div class="flex min-w-0 flex-wrap items-center gap-2">
            <label class="sr-only" for="updating-search">Search Updating applications by student name or ID</label>
            <div class="relative min-w-[220px] flex-1 max-w-md">
                <flux:icon.magnifying-glass class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-zinc-400 dark:text-zinc-500" />
                <input
                    id="updating-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name or code"
                    aria-label="Search Updating applications by student name or ID"
                    class="min-h-9 w-full rounded-lg border border-zinc-300 bg-white pl-8 pr-3 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-500 dark:border-zinc-700/80 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:border-zinc-500"
                >
            </div>
            <select
                aria-label="Filter Updating applications by view"
                x-on:change="['pending','ready','incomplete','overdue','auto_approved'].includes($event.target.value) ? $wire.setTriageChip($event.target.value) : $wire.set('applicationFilter', $event.target.value)"
                class="min-h-9 rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 focus:border-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-500 dark:border-zinc-700/80 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="pending" @selected($updatingViewKey === 'pending')>View: Pending</option>
                <option value="ready" @selected($updatingViewKey === 'ready')>View: Ready</option>
                <option value="incomplete" @selected($updatingViewKey === 'incomplete')>View: Incomplete</option>
                <option value="overdue" @selected($updatingViewKey === 'overdue')>View: Waiting &gt; 3d</option>
                <option value="auto_approved" @selected($updatingViewKey === 'auto_approved')>View: Auto-Approved</option>
                <option value="approved" @selected($updatingViewKey === 'approved')>History: All approved</option>
                <option value="rejected" @selected($updatingViewKey === 'rejected')>History: Rejected</option>
                <option value="reversed" @selected($updatingViewKey === 'reversed')>History: Reversed</option>
            </select>
            @if ($applicationFilter === 'pending')
                <select
                    wire:model.live="statusFilter"
                    aria-label="Filter Updating applications by stage"
                    class="min-h-9 rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 focus:border-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-500 dark:border-zinc-700/80 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    <option value="all">Stage: All</option>
                    <option value="submitted">Submitted</option>
                    <option value="pending_review">Under review</option>
                </select>
            @endif
            @if ($activeFilterCount > 0)
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="ml-auto inline-flex min-h-9 items-center gap-1 rounded-lg px-2.5 text-xs font-medium text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100"
                >
                    <flux:icon.x-mark class="size-3.5" />
                    Clear
                </button>
            @endif
        </div>
    </section>

    <section class="admin-card admin-table-panel mt-2.5 overflow-hidden" data-responsive-table="scroll">
        @if ($this->canBulkApprove())
            @php
                $bulkSelectedCount = $bulkSelectionMode === 'filtered' ? $bulkSelectionTotal : count($selectedItemIds);
            @endphp
            <div data-bulk-selection-scope class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800 {{ $bulkSelectedCount > 0 || $bulkApprovalInProgress ? 'sticky top-0 z-20 bg-white/95 shadow-sm backdrop-blur dark:bg-zinc-900/95' : '' }}">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                            <input type="checkbox" wire:model.live="selectPage" @disabled($bulkApprovalInProgress) class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select applications on this page">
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
                        @elseif ($bulkSelectedCount > 1)
                            <flux:dropdown position="bottom" align="start" data-bulk-action-dropdown>
                                <flux:button type="button" icon="bars-3-bottom-left">Bulk action</flux:button>
                                <flux:menu>
                                    <flux:menu.item as="button" type="button" icon="x-mark" class="w-full cursor-pointer" wire:click="clearBulkSelection">Deselect all</flux:menu.item>
                                    <flux:menu.separator />
                                    <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="prepareBulkApproval" wire:loading.attr="disabled" wire:target="prepareBulkApproval">Approve selected</flux:menu.item>
                                    <flux:menu.item as="button" type="button" icon="check-badge" class="w-full cursor-pointer" wire:click="prepareApproveAllReady" wire:loading.attr="disabled" wire:target="prepareApproveAllReady" data-manual-bulk-approval>Manual bulk approval (matching filters)</flux:menu.item>
                                    @if ($bulkSelectionMode !== 'filtered')
                                        <flux:menu.item as="button" type="button" icon="bell-alert" class="w-full cursor-pointer" wire:click="nudgeIncompleteSelected" wire:loading.attr="disabled" wire:target="nudgeIncompleteSelected">Nudge incomplete</flux:menu.item>
                                    @endif
                                    @if ($bulkSelectionMode !== 'filtered' && auth()->user()?->hasEffectivePermission('scholarship.applications.review'))
                                        <flux:menu.separator />
                                        <flux:menu.item as="button" type="button" icon="x-circle" class="w-full cursor-pointer text-rose-600" wire:click="confirmBulkReject" wire:loading.attr="disabled" wire:target="confirmBulkReject">Reject selected</flux:menu.item>
                                    @endif
                                </flux:menu>
                            </flux:dropdown>
                        @endif
                    </div>
                </div>

                @if ($bulkSelectionMode === 'filtered' && $bulkSelectedCount > 1)
                    <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/20 dark:text-emerald-200" role="status">
                        All {{ $bulkSelectionTotal }} matching pending applications are selected.
                        <button type="button" class="font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600" wire:click="clearBulkSelection">Deselect</button>
                    </div>
                @elseif ($bulkSelectedCount === 1)
                    <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/20 dark:text-amber-200" role="status">
                        Select at least one more review item to open bulk actions.
                        <button type="button" class="font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600" wire:click="clearBulkSelection">Deselect</button>
                    </div>
                @elseif ($selectPage && $bulkSelectedCount > 0)
                    <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-800 dark:border-sky-900/60 dark:bg-sky-950/20 dark:text-sky-200" role="status">
                        All {{ $bulkSelectedCount }} applications on this page are selected.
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
            <p role="alert" class="border-t border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        @if ($bulkResult !== [])
            <div data-bulk-result class="border-t border-zinc-200 bg-zinc-50 px-5 py-3 text-sm dark:border-zinc-800 dark:bg-zinc-950/30" role="status" aria-live="polite">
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
                    <flux:table.column>Purpose</flux:table.column>
                    <flux:table.column>Submitted</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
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
                            $waitingDays = $this->waitingDays($item);
                            $aiReview = $item->aiReviews
                                ->where('status', 'completed')
                                ->sortByDesc('id')
                                ->first();
                            $rawName = $item->user?->name;
                            $displayName = $rawName
                                ? ($rawName === mb_strtoupper($rawName) ? Str::title(Str::lower($rawName)) : $rawName)
                                : '—';
                            $isReadyRow = (bool) ($readiness['is_ready'] ?? false);
                            $checkboxHint = $isReadyRow
                                ? 'Ready for bulk approval'
                                : 'Not ready: '.($readiness['blocking_reasons'][0] ?? $readiness['label']).' (can still be selected for bulk reject)';
                        @endphp
                        <flux:table.row wire:key="updating-row-{{ $item->id }}">
                            <flux:table.cell>
                                <div class="flex items-start gap-2">
                                    <input
                                        type="checkbox"
                                        value="{{ $item->id }}"
                                        wire:model.live="selectedItemIds"
                                        @disabled(! $this->canBulkApprove() || $bulkApprovalInProgress)
                                        title="{{ $checkboxHint }}"
                                        aria-label="Select {{ $displayName }}"
                                        class="mt-1 size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                    <div>
                                        <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $displayName }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $item->user?->user_code ?? '—' }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">Attempt {{ $item->attempt_number ?? 1 }}</div>
                                    </div>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>{{ str($item->scholarshipCycle?->purpose ?? '')->replace('_', ' ')->title() }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <div>{{ $item->submitted_at?->format('M d, Y') ?? '—' }}</div>
                                @if (in_array($item->status, ['submitted', 'pending_review'], true))
                                    @php
                                        $waitingColor = match (true) {
                                            $waitingDays > 7 => 'rose',
                                            $waitingDays >= 3 => 'amber',
                                            default => 'zinc',
                                        };
                                    @endphp
                                    <flux:badge size="sm" :color="$waitingColor" class="mt-0.5 tabular-nums">{{ $waitingDays }}d waiting</flux:badge>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                @php
                                    $statusColor = match ($item->status) {
                                        'approved' => 'emerald',
                                        'rejected' => 'rose',
                                        default => 'zinc',
                                    };
                                @endphp
                                <flux:badge size="sm" :color="$statusColor">{{ str($item->status)->replace('_', ' ')->title() }}</flux:badge>
                                @if ($item->approval_source === 'system_auto')
                                    <div class="mt-1"><flux:badge size="sm" color="blue">Auto-approved by system</flux:badge></div>
                                @endif
                                @if ($aiReview)
                                    <div class="mt-1">
                                        <x-review.ai-triage-badge :review="$aiReview" />
                                    </div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex flex-col items-start gap-1">
                                    <flux:badge size="sm" :color="$readinessColor">{{ $readiness['label'] }}</flux:badge>
                                    @if ($readiness['current_snapshot']['policy_pending'] ?? false)
                                        <div role="alert" class="mt-0.5 max-w-[20rem] text-xs font-medium text-rose-700 dark:text-rose-300">Policy reference missing. Approval is blocked until a referenced policy is published.</div>
                                    @endif
                                    <x-review.blocker-pills :readiness="$readiness" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                @php
                                    $canQuickApproveRow = ($readiness['is_ready'] ?? false)
                                        && $this->canApprove()
                                        && in_array($item->status, ['submitted', 'pending_review'], true)
                                        && $applicationFilter === 'pending';
                                    $canReopenRow = $this->canOverrideDecision() && $item->status === 'rejected';
                                    $canReverseRow = $this->canOverrideDecision() && $item->status === 'approved';
                                @endphp
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline" aria-label="Actions for {{ $displayName }}">
                                        Actions
                                    </flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" x-on:click="showReviewModal = true" icon="eye">Review</flux:menu.item>
                                        @if ($canQuickApproveRow)
                                            <flux:menu.item wire:click="quickApprove({{ $item->id }})" wire:loading.attr="disabled" wire:target="quickApprove({{ $item->id }})" icon="check-circle">Quick Approve</flux:menu.item>
                                        @endif
                                        @if ($canReopenRow)
                                            <flux:menu.item wire:click="requestUpdatingOverride({{ $item->id }}, 'reopen')" icon="arrow-uturn-left">Reopen with reason</flux:menu.item>
                                        @endif
                                        @if ($canReverseRow)
                                            <flux:menu.item wire:click="requestUpdatingOverride({{ $item->id }}, 'reverse')" icon="x-circle" variant="danger">Reverse approval</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                @php
                                    $emptyTitle = match (true) {
                                        $applicationFilter === 'pending' && $readinessFilter === 'ready' => 'No applications are ready for approval yet.',
                                        $applicationFilter === 'pending' => 'No Updating applications are waiting for review.',
                                        default => 'No Updating applications match this filter.',
                                    };
                                    $emptyDescription = match (true) {
                                        $applicationFilter === 'pending' && $readinessFilter === 'ready' => 'Try switching Readiness back to All to inspect pending or blocked applications.',
                                        $activeFilterCount > 0 => 'Adjust or clear your active filters to see more applications.',
                                        default => 'No records are available to display.',
                                    };
                                @endphp
                                <x-attendance-empty-state
                                    icon="document-text"
                                    :title="$emptyTitle"
                                    :description="$emptyDescription"
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$items" class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800" />
    </section>

    <x-confirm-modal
        :show="$showBulkApprovalModal"
        :title="$approveAllReadyCount > 0 ? 'Manually approve '.$approveAllReadyCount.' ready Updating applications?' : 'Approve selected Updating applications?'"
        :confirm-label="$approveAllReadyCount > 0 ? 'Confirm manual approval' : 'Confirm approval'"
        confirm-action="bulkApprove"
        cancel-action="cancelBulkApproval"
        variant="primary"
    >
        @if ($approveAllReadyCount > 0)
            Automation normally handles eligible applications. This is a manual fallback for {{ $approveAllReadyCount }} ready application(s); each is rechecked before approval and records that are no longer ready stay pending.
        @else
            Each selected record will be rechecked against its immutable rule version and current verified evidence. Records that fail will remain pending and be reported individually.
        @endif
    </x-confirm-modal>

    <div x-show="$wire.showBulkRejectModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Reject selected Updating applications">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reject Selected Updating Applications</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Provide a rejection reason that will be recorded on all {{ count($selectedItemIds) }} selected application(s).</p>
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

    <div
        x-show="$wire.showReviewModal"
        x-cloak
        x-on:keydown.escape.window="if (!['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && !$event.target.isContentEditable && $wire.showReviewModal) { $wire.closeReview(); }"
        class="grc-modal-backdrop z-[60]"
        role="dialog"
        aria-modal="true"
        aria-labelledby="updating-review-dialog-title"
    >
        <div data-updating-review-modal class="grc-modal-shell grc-review-workspace-modal grc-updating-review-modal w-full overflow-hidden" x-on:click.stop x-trap.noscroll="$wire.showReviewModal" tabindex="-1">
        @if ($reviewingItem)
            @php
                $applicationEvidence = $reviewEvidence['application'] ?? [];
                $snapshotEvidence = $reviewEvidence['snapshot'] ?? [];
                $currentRequirements = $reviewEvidence['current_requirements'] ?? [];
                $readiness = $reviewEvidence['readiness'] ?? [];
                $readinessIsReady = (bool) ($readiness['is_ready'] ?? false);
                $snapshotStatus = $applicationEvidence['snapshot_status'] ?? 'Snapshot unavailable';
                $snapshotValid = ($applicationEvidence['snapshot_integrity'] ?? null) === 'valid';
                $canApprove = auth()->user()->can('scholarship.applications.approve');
                $canReject = auth()->user()->can('scholarship.applications.review');
            @endphp

            <div class="flex h-full min-h-0 flex-col gap-3">
                <section aria-labelledby="updating-review-dialog-title" class="shrink-0 flex items-start justify-between gap-4 border-b border-zinc-200 pb-3 dark:border-zinc-800">
                    <h3 class="sr-only">Application summary</h3>
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 id="updating-review-dialog-title" class="truncate text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['student_name'] ?? $reviewingItem->user?->name ?? 'Review Updating application' }}</h2>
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
                            <span>Attempt {{ $reviewingItem->attempt_number ?? 1 }}</span>
                            @if ($reviewingItem->approval_source === 'system_auto')
                                <span class="font-medium text-blue-700 dark:text-blue-300">Auto-approved by system</span>
                            @endif
                        </div>
                    </div>
                    <button type="button" wire:click="closeReview" aria-label="Close review modal" class="shrink-0 rounded-lg p-1.5 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </section>

                <div class="grid min-h-0 flex-1 gap-3 overflow-y-auto lg:grid-cols-12 lg:overflow-hidden">
                    <div class="flex min-h-0 flex-col gap-3 overflow-y-auto pr-1 lg:col-span-5" data-updating-review-evidence>
                        @if ($readinessIsReady)
                            <div data-updating-readiness class="flex shrink-0 items-center gap-2.5 rounded-lg border border-emerald-500/25 bg-emerald-500/8 px-3 py-2.5 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/8 dark:text-emerald-300">
                                <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-500/15" aria-hidden="true">
                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold">Ready for approval</p>
                                    <p class="mt-0.5 text-[11px] text-emerald-700/80 dark:text-emerald-300/80">All current requirements are complete.</p>
                                </div>
                            </div>
                        @else
                            <details data-updating-readiness class="group shrink-0 rounded-lg border border-amber-500/30 bg-amber-500/8 px-3 py-2.5 text-amber-800 dark:border-amber-400/20 dark:bg-amber-400/8 dark:text-amber-200">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                                    <span class="flex min-w-0 items-center gap-2.5">
                                        <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-300" aria-hidden="true"><span class="size-1.5 rounded-full bg-current"></span></span>
                                        <span class="min-w-0">
                                            <span class="block text-xs font-semibold">Approval blocked</span>
                                            <span class="mt-0.5 block truncate text-[11px] text-amber-800/80 dark:text-amber-200/80">{{ count($readiness['blocking_reasons'] ?? []) }} {{ count($readiness['blocking_reasons'] ?? []) === 1 ? 'item needs' : 'items need' }} attention</span>
                                        </span>
                                    </span>
                                    <span class="flex shrink-0 items-center gap-1.5 text-[11px] font-medium text-amber-700 dark:text-amber-300">Details <svg class="size-3.5 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg></span>
                                </summary>
                                <ul class="mt-2 space-y-1 border-t border-amber-500/20 pt-2 text-[11px] text-amber-900/90 dark:border-amber-400/15 dark:text-amber-100/90">
                                    @forelse ($readiness['blocking_reasons'] ?? [] as $reason)
                                        <li class="flex items-start gap-1.5"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span><span>{{ $reason }}</span></li>
                                    @empty
                                        <li>Current evidence does not meet every approval requirement.</li>
                                    @endforelse
                                </ul>
                            </details>
                        @endif

                        <section data-updating-current-evidence aria-labelledby="updating-current-evidence" class="shrink-0 overflow-hidden rounded-lg border border-zinc-200/80 bg-zinc-50/60 dark:border-zinc-800 dark:bg-zinc-950/35">
                            <div class="flex items-center justify-between border-b border-zinc-200/80 px-3.5 py-2.5 dark:border-zinc-800">
                                <h3 id="updating-current-evidence" class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Current evidence</h3>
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
                                        $statusLabel = $isComplete ? 'Complete' : str($requirement['status'] ?? 'Needs review')->replace('_', ' ')->title();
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
                                        <span class="min-w-0 max-w-[60%] text-right text-xs font-medium tabular-nums {{ $isComplete ? 'text-emerald-700 dark:text-emerald-400' : 'text-zinc-600 dark:text-zinc-300' }}">{{ $completedLabel }} / {{ $requiredLabel }} {{ $requirement['unit'] ?? '' }} · {{ $statusLabel }}</span>
                                    </div>
                                @empty
                                    <p class="px-3.5 py-3 text-xs text-zinc-500 dark:text-zinc-400">Current evidence is unavailable.</p>
                                @endforelse
                            </div>
                        </section>

                        <details data-updating-snapshot class="group shrink-0 rounded-lg border border-zinc-200/80 bg-transparent px-3.5 py-2.5 dark:border-zinc-800">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                                <span>Submitted snapshot</span>
                                <span class="flex items-center gap-2 text-[11px] text-zinc-500 dark:text-zinc-400"><span>{{ $snapshotStatus }} · Rule v{{ $applicationEvidence['rule_version'] ?? '—' }}</span><svg class="size-3.5 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg></span>
                            </summary>
                            <div class="mt-2 space-y-1 border-t border-zinc-200 pt-2 dark:border-zinc-800">
                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Evaluated: {{ $applicationEvidence['evaluated_at'] ?? '—' }}</p>
                                @if (! $snapshotValid)
                                    <p class="text-[11px] font-medium text-amber-700 dark:text-amber-300">Snapshot unavailable or incomplete.</p>
                                @endif
                                @forelse ($snapshotEvidence['requirements'] ?? [] as $requirement)
                                    <div class="flex items-center justify-between gap-2 py-0.5 text-xs"><span class="truncate text-zinc-600 dark:text-zinc-400">{{ $requirement['label'] ?? $requirement['key'] ?? 'Requirement' }}</span><span class="shrink-0 font-medium {{ ($requirement['is_complete'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ ($requirement['is_complete'] ?? false) ? 'Complete' : 'Incomplete' }}</span></div>
                                @empty
                                    <p class="py-1 text-xs text-zinc-500">No requirement details were captured.</p>
                                @endforelse
                            </div>
                        </details>
                    </div>

                    <section data-updating-application-context wire:key="updating-application-context-{{ $reviewingItem->id }}" class="flex min-h-[18rem] min-w-0 flex-col overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900/40 lg:col-span-7">
                        <div class="flex shrink-0 items-center justify-between gap-2 border-b border-zinc-200 bg-zinc-50/70 px-3.5 py-2.5 dark:border-zinc-800 dark:bg-zinc-900/80">
                            <div class="min-w-0">
                                <h3 class="truncate text-xs font-semibold text-zinc-900 dark:text-zinc-100">Updating application</h3>
                                <p class="mt-0.5 text-[11px] text-zinc-500 dark:text-zinc-400">Read-only review context</p>
                            </div>
                            <span class="shrink-0 rounded-md border border-zinc-200 px-2 py-1 text-[11px] font-medium text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">Read-only</span>
                        </div>
                        <dl class="divide-y divide-zinc-200/80 overflow-y-auto dark:divide-zinc-800/80">
                            <div class="flex items-baseline justify-between gap-4 px-4 py-3"><dt class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">Purpose</dt><dd class="min-w-0 truncate text-right text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['purpose'] ?? 'Updating' }}</dd></div>
                            <div class="flex items-baseline justify-between gap-4 px-4 py-3"><dt class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">Term</dt><dd class="min-w-0 truncate text-right text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['term'] ?? $reviewingItem->academicTerm?->label ?? '—' }}</dd></div>
                            <div class="flex items-baseline justify-between gap-4 px-4 py-3"><dt class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">Submitted</dt><dd class="min-w-0 truncate text-right text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['submitted_at'] ?? '—' }}</dd></div>
                            <div class="flex items-baseline justify-between gap-4 px-4 py-3"><dt class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">Rule version</dt><dd class="min-w-0 truncate text-right text-sm font-medium text-zinc-900 dark:text-zinc-100">v{{ $applicationEvidence['rule_version'] ?? '—' }}</dd></div>
                            <div class="flex items-baseline justify-between gap-4 px-4 py-3"><dt class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">Submission status</dt><dd class="min-w-0 truncate text-right text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ str($applicationEvidence['snapshot_status'] ?? 'Snapshot unavailable')->replace('_', ' ')->title() }}</dd></div>
                        </dl>
                        <div class="mt-auto border-t border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                            <p class="text-xs font-semibold text-zinc-800 dark:text-zinc-200">Review context</p>
                            <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">Use current verified evidence for the decision. The submitted snapshot is preserved below as read-only context.</p>
                        </div>
                    </section>
                </div>

                <section data-updating-decision aria-labelledby="updating-review-decision" class="shrink-0 space-y-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    <h3 id="updating-review-decision" class="sr-only">Decision</h3>
                    @if ($readiness['current_snapshot']['policy_pending'] ?? false)
                        <p role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800 dark:border-rose-900/70 dark:bg-rose-950/30 dark:text-rose-200">
                            Policy reference missing. This application is blocked from approval until the rule version has a published policy reference.
                        </p>
                    @endif
                    @error('application')
                        <p role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                    @error('reviewingItemId')
                        <p role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                    @enderror

                    @if ($action === 'reject')
                        <div class="space-y-1 rounded-lg border border-rose-200 bg-rose-50/70 p-2.5 dark:border-rose-900/60 dark:bg-rose-950/20">
                            <label for="updatingRejectionReason" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Rejection reason <span class="text-rose-500">*</span></label>
                            <div class="flex flex-wrap gap-1.5">
                                <flux:button type="button" size="xs" variant="outline" wire:click="setRejectionReasonPreset('missing_requirements')">Missing requirements</flux:button>
                                <flux:button type="button" size="xs" variant="outline" wire:click="setRejectionReasonPreset('incorrect_information')">Incorrect information</flux:button>
                                <flux:button type="button" size="xs" variant="outline" wire:click="setRejectionReasonPreset('policy_review')">Policy review</flux:button>
                            </div>
                            <textarea id="updatingRejectionReason" wire:model="rejectionReason" placeholder="Enter the reason for rejection..." rows="2" required maxlength="1000" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/30 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></textarea>
                            @error('rejectionReason')
                                <p role="alert" class="text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                            <div class="flex justify-end">
                                <flux:button type="button" size="sm" variant="danger" wire:click="reject" wire:loading.attr="disabled" wire:target="reject"><span wire:loading.remove wire:target="reject">Confirm rejection</span><span wire:loading wire:target="reject">Rejecting…</span></flux:button>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Confirm the submitted snapshot and current evidence before taking an action.</p>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <flux:button variant="outline" size="sm" type="button" wire:click="closeReview">Return to queue</flux:button>
                            @if ($canReject)
                                @if ($action === 'reject')
                                    <flux:button variant="filled" size="sm" type="button" wire:click="cancelAction">Cancel</flux:button>
                                @else
                                    <flux:button variant="danger" size="sm" type="button" wire:click="prepareRejection" wire:loading.attr="disabled" wire:target="prepareRejection">Reject</flux:button>
                                @endif
                            @endif
                            @if ($canApprove)
                                <flux:button variant="outline" size="sm" type="button" wire:click="approve" wire:loading.attr="disabled" wire:target="approve,approveAndNext" :disabled="! $readinessIsReady">
                                    <span wire:loading.remove wire:target="approve">Approve</span>
                                    <span wire:loading wire:target="approve">Approving…</span>
                                </flux:button>
                                <flux:button variant="primary" size="sm" type="button" icon="forward" wire:click="approveAndNext" wire:loading.attr="disabled" wire:target="approve,approveAndNext" :disabled="! $readinessIsReady">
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
                            if ($event.key.toLowerCase() === 'a' && {{ ($canApprove && $readinessIsReady) ? 'true' : 'false' }}) { $event.preventDefault(); $wire.approveAndNext(); }
                            if ($event.key.toLowerCase() === 'r' && {{ $canReject ? 'true' : 'false' }}) { $event.preventDefault(); $wire.prepareRejection(); }
                        "
                    >
                        <span><kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-600">A</kbd> Approve &amp; Next</span>
                        <span><kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-600">R</kbd> Reject</span>
                        <span><kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-600">Esc</kbd> Close</span>
                    </div>
                </section>
            </div>
        @endif
        </div>
    </div>

    <x-confirm-modal
        :show="$showOverrideModal"
        :title="$pendingOverrideAction === 'reopen' ? 'Reopen rejected Updating application?' : 'Reverse Updating approval?'"
        :confirm-label="$pendingOverrideAction === 'reopen' ? 'Reopen application' : 'Reverse approval'"
        confirm-action="confirmUpdatingOverride"
        cancel-action="cancelUpdatingOverride"
        :variant="$pendingOverrideAction === 'reverse' ? 'danger' : 'primary'"
    >
        <p>{{ $pendingOverrideAction === 'reopen' ? 'Return this rejected application to manual review.' : 'Reverse this approval and retain the original decision in history.' }} A reason is required and will be written to the decision history and audit log.</p>
        <div class="mt-3">
            <flux:textarea wire:model="overrideReason" label="Reason" rows="3" maxlength="1000" required />
            <flux:error name="overrideReason" />
        </div>
    </x-confirm-modal>
</div>
