<div
    x-data="{ showReviewModal: $wire.entangle('showReviewModal'), showBulkApprovalModal: $wire.entangle('showBulkApprovalModal'), activeReviewTab: 'summary' }"
    class="admin-page"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <span aria-hidden="true">/</span>
        <span class="text-zinc-900 dark:text-zinc-100">Updating Approval Queue</span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Updating Approval Queue</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTerm?->label ?? 'All academic terms' }}</p>
        </div>
    </div>

    <section class="admin-card admin-table-panel mt-4 overflow-hidden" data-responsive-table="scroll" data-table-density="compact">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-4 md:flex-row md:items-center dark:border-zinc-800">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search student name or code"
                aria-label="Search Updating applications"
                class="h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:max-w-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
            <x-filter-dropdown
                model="statusFilter"
                :value="$statusFilter"
                containerClass="review-filter-status"
                :options="['all' => 'All', 'submitted' => 'Submitted', 'pending_review' => 'Pending review']"
            />
            <x-filter-dropdown
                model="readinessFilter"
                :value="$readinessFilter"
                containerClass="review-filter-readiness"
                :options="$readinessOptions"
            />
        </div>
        @if ($this->canBulkApprove())
            <div class="flex flex-col gap-3 border-t border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="inline-flex min-h-10 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <input type="checkbox" wire:model.live="selectPage" @disabled($bulkApprovalInProgress) class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select ready applications on this page">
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

        <div class="overflow-x-auto">
            <table class="min-w-[52rem] text-sm">
                <thead class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-5 py-3">Student</th>
                        <th scope="col" class="px-5 py-3">Purpose</th>
                        <th scope="col" class="px-5 py-3">Submitted</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Readiness</th>
                        <th scope="col" class="px-5 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($items as $item)
                        @php
                            $readiness = $readinessById[$item->id] ?? [
                                'label' => 'Needs review',
                                'blocking_reasons' => [],
                                'state' => 'needs_attention',
                            ];
                            $readinessClasses = match ($readiness['state'] ?? 'needs_attention') {
                                'ready' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
                                'awaiting_verification' => 'bg-sky-100 text-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
                                'incomplete' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
                                default => 'bg-rose-100 text-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
                            };
                        @endphp
                        <tr wire:key="updating-row-{{ $item->id }}" class="text-zinc-700 dark:text-zinc-300">
                            <td class="px-5 py-3">
                                <div class="flex items-start gap-2">
                                    <input
                                        type="checkbox"
                                        value="{{ $item->id }}"
                                        wire:model.live="selectedItemIds"
                                        @disabled(! ($readiness['is_ready'] ?? false) || ! $this->canBulkApprove() || $bulkApprovalInProgress)
                                        aria-label="Select {{ $item->user?->name ?? 'application' }}"
                                        class="mt-1 size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                    <div>
                                        <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $item->user?->name ?? '—' }}</div>
                                        <div class="text-xs text-zinc-500">{{ $item->user?->user_code ?? '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">{{ str($item->scholarshipCycle?->purpose ?? '')->replace('_', ' ')->title() }}</td>
                            <td class="px-5 py-3">{{ $item->submitted_at?->format('M d, Y') ?? '—' }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">{{ str($item->status)->replace('_', ' ')->title() }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $readinessClasses }}">{{ $readiness['label'] }}</span>
                                @if (! empty($readiness['blocking_reasons']))
                                    <p class="mt-1 max-w-xs text-xs text-zinc-500 dark:text-zinc-400">{{ $readiness['blocking_reasons'][0] }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button
                                    type="button"
                                    wire:click="openReview({{ $item->id }})"
                                    x-on:click="showReviewModal = true; activeReviewTab = 'summary'"
                                    class="rounded-lg border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-sky-500 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                >Review</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <x-attendance-empty-state
                                    icon="document-text"
                                    title="No Updating applications are waiting for review."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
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
                <button type="button" x-on:click="if (window.confirm('Approve the selected Updating applications?')) $wire.bulkApprove()" wire:loading.attr="disabled" wire:target="bulkApprove" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50"><span wire:loading wire:target="bulkApprove" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span><span wire:loading.remove wire:target="bulkApprove">Confirm approval</span><span wire:loading wire:target="bulkApprove">Approving…</span></button>
            </div>
        </div>
    </div>

    <div
        x-show="showReviewModal"
        x-cloak
        x-on:keydown.escape.window="showReviewModal = false; $wire.closeReview()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/70 p-4"
        role="dialog"
        aria-modal="true"
        aria-label="Review Updating application"
    >
        <div class="max-h-[calc(100vh-2rem)] w-full max-w-4xl overflow-y-auto rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900 sm:p-6" x-on:click.stop x-trap.noscroll="showReviewModal" tabindex="-1">
            @if ($reviewingItem)
                @php
                    $applicationEvidence = $reviewEvidence['application'] ?? [];
                    $snapshotEvidence = $reviewEvidence['snapshot'] ?? [];
                    $currentRequirements = $reviewEvidence['current_requirements'] ?? [];
                    $readiness = $reviewEvidence['readiness'] ?? [];
                @endphp

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Review Updating application</h2>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                            {{ $applicationEvidence['student_name'] ?? $reviewingItem->user?->name }} · {{ $applicationEvidence['user_code'] ?? $reviewingItem->user?->user_code }}
                        </p>
                    </div>
                    <button type="button" aria-label="Return to queue" x-on:click="showReviewModal = false; activeReviewTab = 'summary'; $wire.closeReview()" class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-semibold text-zinc-600 hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:text-zinc-300 dark:hover:bg-zinc-800">
                        <flux:icon.arrow-left class="size-4" />
                        <span class="hidden sm:inline">Return to queue</span>
                    </button>
                </div>

                <div class="mt-5 border-b border-zinc-200 dark:border-zinc-700">
                    <div class="flex gap-1 overflow-x-auto" role="tablist" aria-label="Updating review sections">
                        @foreach (['summary' => 'Application summary', 'snapshot' => 'Submitted snapshot', 'evidence' => 'Current evidence', 'decision' => 'Decision'] as $tab => $label)
                            <button
                                type="button"
                                role="tab"
                                id="updating-review-tab-{{ $tab }}"
                                aria-controls="updating-review-panel-{{ $tab }}"
                                :aria-selected="activeReviewTab === '{{ $tab }}'"
                                x-on:click="activeReviewTab = '{{ $tab }}'"
                                class="min-h-11 shrink-0 border-b-2 px-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
                                :class="activeReviewTab === '{{ $tab }}' ? 'border-sky-500 text-sky-700 dark:text-sky-300' : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100'"
                            >{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div
                    x-show="activeReviewTab === 'summary'"
                    x-cloak
                    role="tabpanel"
                    id="updating-review-panel-summary"
                    aria-labelledby="updating-review-tab-summary"
                    class="mt-5 grid gap-4 sm:grid-cols-2"
                >
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950/40">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Student</p>
                        <p class="mt-1 text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['student_name'] ?? '—' }}</p>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">
                            {{ $applicationEvidence['user_code'] ?? '—' }}
                            @if (! empty($applicationEvidence['department']))
                                · {{ $applicationEvidence['department'] }}
                            @endif
                        </p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950/40">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Application</p>
                        <dl class="mt-2 space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Term</dt><dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['term'] ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Purpose</dt><dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['purpose'] ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Submitted</dt><dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $applicationEvidence['submitted_at'] ?? '—' }}</dd></div>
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
                    <div class="sm:col-span-2 rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950/40">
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

                <div
                    x-show="activeReviewTab === 'snapshot'"
                    x-cloak
                    role="tabpanel"
                    id="updating-review-panel-snapshot"
                    aria-labelledby="updating-review-tab-snapshot"
                    class="mt-5 space-y-4"
                >
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-950/40">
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

                <div
                    x-show="activeReviewTab === 'evidence'"
                    x-cloak
                    role="tabpanel"
                    id="updating-review-panel-evidence"
                    aria-labelledby="updating-review-tab-evidence"
                    class="mt-5 space-y-2"
                >
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Current verification evidence is shown for reviewer context only. It does not replace the submitted snapshot.</p>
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
                        <p class="rounded-lg border border-dashed border-zinc-300 px-4 py-6 text-center text-sm text-zinc-500 dark:border-zinc-700">Current evidence is unavailable.</p>
                    @endforelse
                </div>

                <div
                    x-show="activeReviewTab === 'decision'"
                    x-cloak
                    role="tabpanel"
                    id="updating-review-panel-decision"
                    aria-labelledby="updating-review-tab-decision"
                    class="mt-5 space-y-4"
                >
                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/20 dark:text-amber-200">
                        Confirm the submitted snapshot and current evidence before taking an action.
                    </div>
                    @error('application')
                        <p role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                    @error('reviewingItemId')
                        <p role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="showReviewModal = false; activeReviewTab = 'summary'; $wire.closeReview()" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Return to queue</button>
                        @if (auth()->user()->can('scholarship.applications.review'))
                            <button type="button" wire:click="prepareRejection" wire:loading.attr="disabled" wire:target="prepareRejection" class="rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 disabled:opacity-50 dark:border-rose-800 dark:text-rose-300 dark:hover:bg-rose-950/30">Reject</button>
                        @endif
                        @if (auth()->user()->can('scholarship.applications.approve'))
                            <button type="button" x-on:click.prevent="if (window.confirm('Approve this Updating application?')) $wire.approve()" wire:loading.attr="disabled" wire:target="approve" class="inline-flex items-center justify-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50"><span wire:loading wire:target="approve" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span><span wire:loading.remove wire:target="approve">Approve</span><span wire:loading wire:target="approve">Approving…</span></button>
                        @endif
                    </div>

                    @if ($action === 'reject')
                        <div class="space-y-2 rounded-lg border border-rose-200 bg-rose-50/70 p-4 dark:border-rose-900/60 dark:bg-rose-950/20">
                            <label for="updatingRejectionReason" class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Reason for rejection</label>
                            <textarea id="updatingRejectionReason" wire:model="rejectionReason" rows="3" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/30 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></textarea>
                            @error('rejectionReason')<p role="alert" class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            <button type="button" wire:click="reject" wire:loading.attr="disabled" wire:target="reject" class="inline-flex items-center justify-center gap-2 rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500 disabled:opacity-50"><span wire:loading wire:target="reject" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span><span wire:loading.remove wire:target="reject">Confirm rejection</span><span wire:loading wire:target="reject">Rejecting…</span></button>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
