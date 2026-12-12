<div
    x-data="{ showReviewModal: $wire.entangle('showReviewModal'), showBulkApprovalModal: $wire.entangle('showBulkApprovalModal'), showConfirmApproveModal: false }"
    class="admin-page min-w-0"
>
    <x-admin-module-header
        :title="auth()->user()?->hasRole('superadmin') ? 'Updating' : 'Updating Approval Queue'"
        icon="arrow-path"
        description="Review Midterm and Finals Updating submissions, inspect requirement readiness, and process approvals."
        management-title="Updating Applications"
        :management-description="$termFilter === 'none' ? 'No active academic term' : ($currentTerm?->label ?? 'All academic terms')"
    >
        @if (auth()->user()?->hasRole('superadmin'))
            <x-slot:actions>
                <flux:button href="{{ route('academic-year-semester', ['tab' => 'updating-periods']) }}" wire:navigate size="sm" variant="primary" icon="calendar-days">Manage Periods</flux:button>
            </x-slot:actions>
        @endif
    </x-admin-module-header>

    <x-admin-stat-strip
        label="Updating queue summary"
        key-prefix="updating-stat"
        :stats="[
            ['label' => 'Total applications', 'value' => $queueStats['total'], 'icon' => 'arrow-path', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Ready to approve (page)', 'value' => $queueStats['ready'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Needs attention (page)', 'value' => $queueStats['attention'], 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ]"
    />

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Updating filters">
        <div class="admin-filters-label">Filters</div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="sr-only" for="updating-search">Search Updating applications by student name or ID</label>
            <input
                id="updating-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search student name or code"
                aria-label="Search Updating applications by student name or ID"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
            >
            <select
                wire:model.live="statusFilter"
                aria-label="Filter Updating applications by status"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="all">All statuses</option>
                <option value="submitted">Submitted</option>
                <option value="pending_review">Pending review</option>
            </select>
            <select
                wire:model.live="readinessFilter"
                aria-label="Filter Updating applications by readiness"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                @foreach ($readinessOptions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </section>

    <section class="admin-card admin-table-panel mt-4 overflow-hidden" data-responsive-table="scroll">
        @if ($this->canBulkApprove())
            <div class="flex flex-col gap-3 border-t border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <input type="checkbox" wire:model.live="selectPage" @disabled($bulkApprovalInProgress) class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select ready applications on this page">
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
            <p role="alert" class="border-t border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        @if ($bulkResult !== [])
            <div class="border-t border-zinc-200 bg-zinc-50 px-5 py-3 text-sm dark:border-zinc-800 dark:bg-zinc-950/30" role="status">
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
                        @endphp
                        <flux:table.row wire:key="updating-row-{{ $item->id }}">
                            <flux:table.cell>
                                <div class="flex items-start gap-2">
                                    <input
                                        type="checkbox"
                                        value="{{ $item->id }}"
                                        wire:model.live="selectedItemIds"
                                        @disabled(! $this->canBulkApprove() || $bulkApprovalInProgress)
                                        aria-label="Select {{ $item->user?->name ?? 'application' }}"
                                        class="mt-1 size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                    <div>
                                        <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $item->user?->name ?? '—' }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $item->user?->user_code ?? '—' }}</div>
                                    </div>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>{{ str($item->scholarshipCycle?->purpose ?? '')->replace('_', ' ')->title() }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $item->submitted_at?->format('M d, Y') ?? '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="amber">{{ str($item->status)->replace('_', ' ')->title() }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="$readinessColor">{{ $readiness['label'] }}</flux:badge>
                                @if (! empty($readiness['blocking_reasons']))
                                    <span class="ml-2 inline-block max-w-[18rem] truncate align-middle text-xs text-zinc-500 dark:text-zinc-400" title="{{ $readiness['blocking_reasons'][0] }}">{{ $readiness['blocking_reasons'][0] }}</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if (($readiness['is_ready'] ?? false) && $this->canApprove() && $item->status === 'pending_review')
                                        <flux:button
                                            type="button"
                                            size="xs"
                                            variant="primary"
                                            wire:click="quickApprove({{ $item->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="quickApprove({{ $item->id }})"
                                        >Approve</flux:button>
                                    @endif
                                    <flux:button
                                        type="button"
                                        size="xs"
                                        variant="outline"
                                        wire:click="openReview({{ $item->id }})"
                                        x-on:click="showReviewModal = true"
                                    >Review</flux:button>
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            <flux:menu.item wire:click="openReview({{ $item->id }})" x-on:click="showReviewModal = true" icon="eye">Review</flux:menu.item>
                                            @if (($readiness['is_ready'] ?? false) && $this->canApprove() && $item->status === 'pending_review')
                                                <flux:menu.item wire:click="quickApprove({{ $item->id }})" icon="check-circle">Quick Approve</flux:menu.item>
                                            @endif
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state
                                    icon="document-text"
                                    title="No Updating applications are waiting for review."
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$items" class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800" />
    </section>

    <div
        x-show="showBulkApprovalModal"
        x-cloak
        x-on:keydown.escape.window="showBulkApprovalModal = false; $wire.cancelBulkApproval()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/70 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="updating-bulk-approval-title"
    >
        <div class="w-full max-w-lg rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900 sm:p-6" x-on:click.stop x-trap.noscroll="showBulkApprovalModal" tabindex="-1">
            <h2 id="updating-bulk-approval-title" class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Approve selected Updating applications?</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Each record will be rechecked against its immutable rule version and current verified evidence. Records that fail will remain pending and be reported individually; filtered selections are processed in batches of 25.</p>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" x-on:click="showBulkApprovalModal = false; $wire.cancelBulkApproval()" class="min-h-10 rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Cancel</button>
                <button type="button" wire:click="bulkApprove" wire:loading.attr="disabled" wire:target="bulkApprove" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50"><span wire:loading wire:target="bulkApprove" class="inline-flex"></span><span wire:loading.remove wire:target="bulkApprove">Confirm approval</span><span wire:loading wire:target="bulkApprove">Approving…</span></button>
            </div>
        </div>
    </div>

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
        x-show="showReviewModal"
        x-cloak
        x-on:keydown.escape.window="showReviewModal = false; $wire.closeReview()"
        class="grc-modal-backdrop z-[60]"
        role="dialog"
        aria-modal="true"
        aria-label="Review Updating application"
    >
        <div class="grc-modal-shell max-h-[calc(100dvh-2rem)] w-full overflow-y-auto" style="width: min(74rem, calc(100vw - 2rem)); max-width: min(74rem, calc(100vw - 2rem));" x-on:click.stop x-trap.noscroll="showReviewModal" tabindex="-1">
            @if ($reviewingItem)
                @php
                    $applicationEvidence = $reviewEvidence['application'] ?? [];
                    $snapshotEvidence = $reviewEvidence['snapshot'] ?? [];
                    $currentRequirements = $reviewEvidence['current_requirements'] ?? [];
                    $readiness = $reviewEvidence['readiness'] ?? [];
                @endphp

                <div class="border-b border-zinc-200 pb-3 dark:border-zinc-800">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Review Updating application</h2>
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $applicationEvidence['student_name'] ?? $reviewingItem->user?->name }} · {{ $applicationEvidence['user_code'] ?? $reviewingItem->user?->user_code }}
                    </p>
                </div>

                <h3 class="sr-only">Application summary</h3>
                <div class="mt-3 grid gap-3 lg:grid-cols-3">
                    <x-detail-card title="Student" icon="user" accent="sky">
                        <x-detail-row label="Name" :value="$applicationEvidence['student_name'] ?? '—'" long />
                        <x-detail-row label="Student ID" :value="$applicationEvidence['user_code'] ?? '—'" />
                        <x-detail-row label="Department" :value="$applicationEvidence['department'] ?? '—'" long />
                    </x-detail-card>
                    <x-detail-card title="Application" icon="document-text" accent="violet">
                        <x-detail-row label="Term" :value="$applicationEvidence['term'] ?? '—'" long />
                        <x-detail-row label="Purpose" :value="$applicationEvidence['purpose'] ?? '—'" long />
                        <x-detail-row label="Submitted" :value="$applicationEvidence['submitted_at'] ?? '—'" />
                    </x-detail-card>
                    <div class="flex flex-col gap-2.5">
                        <div class="rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 dark:border-sky-900/60 dark:bg-sky-950/20">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-sky-700 dark:text-sky-300">Eligibility at submission</p>
                                <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-sky-800 ring-1 ring-sky-200 dark:bg-sky-950/50 dark:text-sky-200 dark:ring-sky-800">Rule version {{ $applicationEvidence['rule_version'] ?? '—' }}</span>
                            </div>
                            <p class="mt-1 text-xs font-medium text-sky-800 dark:text-sky-200">{{ $applicationEvidence['snapshot_status'] ?? 'Snapshot unavailable' }}</p>
                        </div>
                        <div class="flex-1 rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 dark:border-zinc-700 dark:bg-zinc-950/40">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Current review readiness</p>
                            <p class="mt-0.5 text-xs font-semibold text-zinc-900 dark:text-zinc-100">{{ $readiness['label'] ?? 'Needs review' }}</p>
                            @if (! empty($readiness['blocking_reasons']))
                                <ul class="mt-1.5 list-disc space-y-0.5 ps-4 text-xs text-zinc-600 dark:text-zinc-300">
                                    @foreach ($readiness['blocking_reasons'] as $reason)
                                        <li>{{ $reason }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-300">Current verified evidence satisfies the configured requirements.</p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="mt-3 grid gap-3 lg:grid-cols-2">
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50/50 p-3 dark:border-zinc-800 dark:bg-zinc-950/30">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-zinc-900 dark:text-zinc-100">Submitted snapshot</h3>
                            <div class="flex flex-wrap gap-x-3 text-[11px] text-zinc-500 dark:text-zinc-400">
                                <span>Rule v<strong>{{ $applicationEvidence['rule_version'] ?? '—' }}</strong></span>
                                <span>Evaluated: <strong>{{ $applicationEvidence['evaluated_at'] ?? '—' }}</strong></span>
                            </div>
                        </div>
                        @if (($applicationEvidence['snapshot_integrity'] ?? null) !== 'valid')
                            <p class="mt-1.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300">The submitted snapshot is unavailable or incomplete. Do not use it as approval evidence.</p>
                        @endif
                        <div class="mt-2 space-y-1.5">
                            @forelse ($snapshotEvidence['requirements'] ?? [] as $requirement)
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs dark:border-zinc-700 dark:bg-zinc-900/60">
                                    <span class="text-zinc-700 dark:text-zinc-300">{{ $requirement['label'] ?? $requirement['key'] ?? 'Requirement' }}</span>
                                    <span class="font-semibold {{ ($requirement['is_complete'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ ($requirement['is_complete'] ?? false) ? 'Complete' : 'Incomplete' }}</span>
                                </div>
                            @empty
                                <p class="rounded-lg border border-dashed border-zinc-300 px-3 py-3 text-center text-xs text-zinc-500 dark:border-zinc-700">No requirement details were captured.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-xl border border-zinc-200 bg-zinc-50/50 p-3 dark:border-zinc-800 dark:bg-zinc-950/30">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-zinc-900 dark:text-zinc-100">Current evidence</h3>
                            <span class="text-[11px] text-zinc-500 dark:text-zinc-400">Context only</span>
                        </div>
                        <div class="mt-2 space-y-1.5">
                            @forelse ($currentRequirements as $key => $requirement)
                                @php
                                    $completed = $requirement['completed'] ?? null;
                                    $required = $requirement['required'] ?? null;
                                    $isComplete = (bool) ($requirement['is_complete'] ?? false);
                                    $completedLabel = $completed === null ? 'Not available' : number_format((float) $completed, $key === 'gratis_hours' ? 2 : 0);
                                    $requiredLabel = $required === null ? '—' : number_format((float) $required, $key === 'academic' ? 2 : ($key === 'gratis_hours' ? 2 : 0));
                                @endphp
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 dark:border-zinc-700 dark:bg-zinc-900/60">
                                    <div>
                                        <p class="text-xs font-semibold text-zinc-800 dark:text-zinc-100">{{ $requirement['label'] }}</p>
                                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $completedLabel }} / {{ $requiredLabel }} {{ $requirement['unit'] ?? '' }}</p>
                                    </div>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $isComplete ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300' }}">{{ $isComplete ? 'Complete' : str($requirement['status'] ?? 'Needs review')->replace('_', ' ')->title() }}</span>
                                </div>
                            @empty
                                <p class="rounded-lg border border-dashed border-zinc-300 px-3 py-3 text-center text-xs text-zinc-500 dark:border-zinc-700">Current evidence is unavailable.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="mt-3 space-y-2.5 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    <h3 class="sr-only">Decision</h3>
                    @error('application')
                        <p role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                    @error('reviewingItemId')
                        <p role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-amber-700 dark:text-amber-300">Confirm the submitted snapshot and current evidence before taking an action.</p>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <flux:button type="button" size="sm" variant="outline" x-on:click="showReviewModal = false; $wire.closeReview()">Return to queue</flux:button>
                            @if (auth()->user()->can('scholarship.applications.review'))
                                <flux:button type="button" size="sm" variant="danger" wire:click="prepareRejection" wire:loading.attr="disabled" wire:target="prepareRejection">Reject</flux:button>
                            @endif
                            @if (auth()->user()->can('scholarship.applications.approve'))
                                <flux:button type="button" size="sm" variant="primary" x-on:click.prevent="showConfirmApproveModal = true" wire:loading.attr="disabled" wire:target="approve" :disabled="! ($readiness['is_ready'] ?? false)">
                                    <span wire:loading.remove wire:target="approve">Approve</span>
                                    <span wire:loading wire:target="approve">Approving…</span>
                                </flux:button>
                            @endif
                        </div>
                    </div>

                    @if ($action === 'reject')
                        <div class="space-y-2 rounded-lg border border-rose-200 bg-rose-50/70 p-3 dark:border-rose-900/60 dark:bg-rose-950/20">
                            <div class="flex items-center justify-between gap-2">
                                <label for="updatingRejectionReason" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Reason for rejection</label>
                                <span class="text-[11px] text-zinc-500 dark:text-zinc-400">Required</span>
                            </div>
                            <textarea id="updatingRejectionReason" wire:model="rejectionReason" rows="2" required maxlength="1000" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/30 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></textarea>
                            @error('rejectionReason')<p role="alert" class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            <div class="flex justify-end">
                                <flux:button type="button" size="sm" variant="danger" wire:click="reject" wire:loading.attr="disabled" wire:target="reject">
                                    <span wire:loading.remove wire:target="reject">Confirm rejection</span>
                                    <span wire:loading wire:target="reject">Rejecting…</span>
                                </flux:button>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
    <div x-show="showConfirmApproveModal" x-cloak class="grc-modal-backdrop z-[80]" role="dialog" aria-modal="true" aria-label="Approve Updating application">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Approve Updating Application</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Approve this Updating application?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showConfirmApproveModal = false">Cancel</flux:button>
                <flux:button type="button" variant="primary" x-on:click="$wire.approve(); showConfirmApproveModal = false">Confirm Approval</flux:button>
            </div>
        </div>
    </div>
</div>
