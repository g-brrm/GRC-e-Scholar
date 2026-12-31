<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
        showMonthlyRequirementsModal: $wire.entangle('showMonthlyRequirementsModal'),
    }"
    x-init="$watch('showReviewModal', (open) => {
        if (!open) return;
        document.querySelectorAll('ui-menu[data-flux-menu]').forEach((menu) => {
            try { menu.hidePopover?.(); } catch (_) {}
            menu.removeAttribute('data-open');
        });
    })"
    x-on:keydown.window="
        if ($event.key === 'Escape' && showMonthlyRequirementsModal) { $wire.closeMonthlyRequirements(); return; }
        if (!showReviewModal) return;
        const tag = ($event.target.tagName || '').toLowerCase();
        if (['input', 'textarea', 'select'].includes(tag) || $event.target.isContentEditable) return;
        if ($event.key === 'a' || $event.key === 'A') { $event.preventDefault(); $wire.approveAndNext(); }
        else if ($event.key === 'r' || $event.key === 'R') { $event.preventDefault(); $wire.prepareRejection(); }
        else if ($event.key === 'Escape') { $wire.closeReview(); }
    "
    class="admin-page min-w-0"
>
    @php
        $isCellLeader = auth()->user()?->hasRole('cell_group_leader');
        $mobilePendingCount = $items->getCollection()->where('status', 'pending')->count();
        $mobileApprovedCount = $items->getCollection()->where('status', 'approved')->count();
    @endphp

    @if ($isCellLeader)
        <div class="space-y-3 lg:hidden" data-mobile-devotion-queue>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search student"
                aria-label="Search devotion submissions"
                class="min-h-10 w-full rounded-xl border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
            >

            <div class="grid grid-cols-3 gap-1 rounded-xl border border-zinc-200 bg-white p-1 text-center text-xs dark:border-zinc-800 dark:bg-zinc-900">
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'pending')"
                    class="rounded-lg py-1.5 font-medium transition {{ $statusFilter === 'pending' ? 'bg-[#AB0A0A] font-semibold text-white' : 'text-zinc-500 dark:text-zinc-400' }}"
                >
                    Pending ({{ $mobilePendingCount }})
                </button>
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'approved')"
                    class="rounded-lg py-1.5 font-medium transition {{ $statusFilter === 'approved' ? 'bg-[#AB0A0A] font-semibold text-white' : 'text-zinc-500 dark:text-zinc-400' }}"
                >
                    Approved ({{ $mobileApprovedCount }})
                </button>
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'all')"
                    class="rounded-lg py-1.5 font-medium transition {{ $statusFilter === 'all' ? 'bg-[#AB0A0A] font-semibold text-white' : 'text-zinc-500 dark:text-zinc-400' }}"
                >
                    All ({{ $queueStats['total'] }})
                </button>
            </div>

            <section class="admin-card overflow-hidden">
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($items as $item)
                        @php
                            $mActionColor = match ($item->status) {
                                'approved' => 'text-emerald-600 dark:text-emerald-400',
                                'rejected' => 'text-rose-600 dark:text-rose-400',
                                'pending' => 'text-amber-600 dark:text-amber-400',
                                default => 'text-zinc-500 dark:text-zinc-400',
                            };
                            $mActionLabel = $item->status === 'pending' ? 'Review' : ucfirst((string) $item->status);
                        @endphp
                        <button
                            type="button"
                            wire:key="mobile-dnq-row-{{ $item->id }}"
                            wire:click="openReview({{ $item->id }})"
                            class="mobile-list-row flex w-full items-center justify-between gap-3 px-4 py-3.5 text-left"
                        >
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $item->user?->name ?? '—' }}</div>
                                <div class="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">
                                    Month {{ $item->month_number }}@if ($item->submission_date) · {{ $item->submission_date->format('M d') }}@endif
                                </div>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 text-xs font-medium {{ $mActionColor }}">
                                <span>{{ $mActionLabel }}</span>
                                <flux:icon name="chevron-right" class="size-4 text-zinc-400" />
                            </span>
                        </button>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            All devotion notebook submissions are reviewed.
                        </div>
                    @endforelse
                </div>
                <x-attendance-pagination
                    :paginator="$items"
                    class="border-t border-zinc-200 px-3.5 py-3 dark:border-zinc-800"
                />
            </section>

            @can('devotion.notebooks.review')
                <button
                    type="button"
                    wire:click="openMonthlyRequirements"
                    class="w-full rounded-xl border border-zinc-200 bg-white py-2.5 text-xs font-medium text-zinc-600 transition active:scale-[0.99] dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
                >
                    Monthly Requirements
                </button>
            @endcan
        </div>
    @endif

    <div class="{{ $isCellLeader ? 'hidden lg:block' : '' }}">
    <x-admin-module-header
        title="Devotion"
        icon="book-open"
        :description="'Review and verify monthly devotion notebook submissions for '.($currentTerm?->label ?? 'the active term').'.'"
        management-title="Devotion Notebook Queue"
        :management-description="($currentTerm?->label ?? 'No active term').' · Verify submitted devotion months or manage monthly requirements.'"
    >
        @can('devotion.notebooks.review')
            <x-slot:actions>
                <flux:button type="button" wire:click="openMonthlyRequirements" size="sm" variant="primary" icon="calendar-days">Monthly Requirements</flux:button>
            </x-slot:actions>
        @endcan
    </x-admin-module-header>

    <x-admin-stat-strip
        label="Devotion queue summary"
        key-prefix="devotion-stat"
        :stats="[
            ['label' => 'Total in queue', 'value' => $queueStats['total'], 'icon' => 'book-open', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Pending (page)', 'value' => $items->getCollection()->where('status', 'pending')->count(), 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
            ['label' => 'Approved (page)', 'value' => $items->getCollection()->where('status', 'approved')->count(), 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
        ]"
    />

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

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Devotion filters">
        <div class="admin-filters-label">Filters</div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="sr-only" for="devotion-search">Search devotion applications by scholar name or ID</label>
            <input
                id="devotion-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search student name, code, or email"
                aria-label="Search devotion applications by scholar name or ID"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
            >
            <select
                wire:model.live="statusFilter"
                aria-label="Filter devotion applications by status"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="all">All statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
            <label class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200">
                <input type="checkbox" wire:model.live="overdueOnly" class="size-4 rounded border-zinc-300 text-rose-600 focus:ring-rose-500 dark:border-zinc-700 dark:bg-zinc-950">
                <span>Overdue (3d+)</span>
            </label>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select pending devotion submissions on this page">
                    Select pending on page
                </label>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedItemIds) }} selected</span>
                @if ($selectPage && count($selectedItemIds) > 0 && $bulkSelectionMode !== 'filtered')
                    <flux:button type="button" size="xs" variant="ghost" wire:click="selectAllFiltered" wire:loading.attr="disabled" wire:target="selectAllFiltered">Select all matching</flux:button>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-bulk-action-menu
                    :selected-count="count($selectedItemIds)"
                    selected-label="devotion submissions"
                    deselect-action="clearBulkSelection"
                    single-selection-message="Select at least one more devotion submission to open bulk actions."
                >
                    <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="openBulkApproveModal">Approve selected</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="check-badge" class="w-full cursor-pointer" wire:click="prepareApproveAllReady" wire:loading.attr="disabled" wire:target="prepareApproveAllReady" data-manual-bulk-approval>Approve pending (matching filters)</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="x-circle" class="w-full cursor-pointer text-rose-600" wire:click="confirmBulkReject">Reject selected</flux:menu.item>
                </x-bulk-action-menu>
            </div>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="w-full overflow-x-auto scrollbar-hide">
            <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column class="w-10"></flux:table.column>
                    <flux:table.column>Student Name</flux:table.column>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column align="center">Month</flux:table.column>
                    <flux:table.column class="w-28 text-right">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($items as $item)
                        <flux:table.row wire:key="dnq-row-{{ $item->id }}">
                            <flux:table.cell>
                                <input
                                    type="checkbox"
                                    value="{{ $item->id }}"
                                    wire:model.live="selectedItemIds"
                                    @disabled($item->status !== 'pending')
                                    aria-label="Select {{ $item->user?->name ?? 'devotion submission' }}"
                                    class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                >
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->user?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->user_code ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge class="grc-tag" size="sm" :color="match ($item->status) {
                                    'approved' => 'emerald',
                                    'rejected' => 'rose',
                                    'pending' => 'amber',
                                    default => 'zinc',
                                }">
                                    {{ match ($item->status) {
                                        'approved' => 'Approved',
                                        'rejected' => 'Rejected',
                                        'pending' => 'Pending',
                                        default => ucfirst((string) $item->status),
                                    } }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="center">
                                @if ($item->status === 'pending')
                                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                        <flux:badge size="sm" color="amber">Month {{ $item->month_number }}</flux:badge>
                                        <x-review.days-waiting-badge :since="$item->submission_date ?? $item->created_at" />
                                    </div>
                                @else
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" icon="eye">Review</flux:menu.item>
                                        @if ($this->canApprove() && $item->status === 'pending')
                                            <flux:menu.item wire:click="quickApprove({{ $item->id }})" wire:loading.attr="disabled" wire:target="quickApprove" icon="check-circle">Quick Approve</flux:menu.item>
                                        @endif
                                        @if ($item->file_path)
                                            <flux:menu.item :href="route('scholarship.documents.file', ['type' => 'devotion-notebook', 'document' => $item->id])" target="_blank" icon="arrow-down-tray">Download File</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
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
    </div>

    {{-- Review Modal --}}
    <flux:modal :closable="false" wire:model.self="showMonthlyRequirementsModal" class="grc-modal-shell w-[95vw] max-w-7xl">
        @if ($showMonthlyRequirementsModal)
            <div class="max-h-[82vh] overflow-y-auto">
                <div class="mb-4 flex justify-end">
                    <flux:button type="button" size="sm" variant="ghost" wire:click="closeMonthlyRequirements">Close</flux:button>
                </div>
                <livewire:admin-devotion-notebooks :key="'devotion-monthly-requirements-inline'" />
            </div>
        @endif
    </flux:modal>

    <flux:modal name="devotion-notebook-review" wire:model="showReviewModal" :closable="false" focusable class="grc-modal-shell grc-devotion-review-modal w-full">
        @if ($reviewingItem)
            <div class="flex min-h-0 flex-col">
                {{-- Modal Header --}}
                <div class="shrink-0 border-b border-zinc-200 pb-4 dark:border-zinc-700">
                    <flux:heading size="lg">Review Devotion Notebook — {{ $reviewingItem->user?->name ?? '—' }}</flux:heading>
                    <flux:subheading>
                        Review and verify monthly devotion notebook submissions.
                    </flux:subheading>
                </div>

                <div class="pt-4">
                    <div class="space-y-4">
                        {{-- Student Info --}}
                        <div class="grid gap-3 rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-3 dark:border-zinc-700 dark:bg-zinc-900 sm:grid-cols-3">
                            <div class="min-w-0">
                                <p class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Name</p>
                                <p class="mt-0.5 break-words text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $reviewingItem->user?->name ?? '—' }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Student ID</p>
                                <p class="mt-0.5 truncate text-sm font-medium tabular-nums text-zinc-900 dark:text-zinc-100">{{ $reviewingItem->user?->user_code ?? '—' }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Status</p>
                                <flux:badge class="grc-tag mt-1" size="sm" :color="match ($reviewingItem->status) {
                                    'approved' => 'emerald',
                                    'rejected' => 'rose',
                                    'pending' => 'amber',
                                    default => 'zinc',
                                }">
                                    {{ match ($reviewingItem->status) {
                                        'approved' => 'Approved',
                                        'rejected' => 'Rejected',
                                        'pending' => 'Pending',
                                        default => ucfirst((string) $reviewingItem->status),
                                    } }}
                                </flux:badge>
                            </div>
                        </div>

                        {{-- Month Cards --}}
                        @if (empty($studentMonths))
                            <p class="py-4 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No devotion notebook data available.
                            </p>
                        @else
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($studentMonths as $monthData)
                                @php
                                    $submission = $monthData['submission'];
                                    $status = $monthData['status'];
                                @endphp
                                <div
                                    x-data="{ showOverrideForm: false, overrideReason: '' }"
                                    class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900"
                                >
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                                Month {{ $monthData['month'] }}
                                            </span>
                                            <flux:badge class="grc-tag" size="sm" :color="match($status) {
                                                'approved' => 'emerald',
                                                'rejected' => 'rose',
                                                'pending' => 'amber',
                                                default => 'zinc',
                                            }">
                                                {{ match($status) {
                                                    'approved' => 'Approved',
                                                    'rejected' => 'Rejected',
                                                    'pending' => 'Pending',
                                                    'not_started' => 'Not Started',
                                                    default => ucfirst($status),
                                                } }}
                                            </flux:badge>
                                        </div>
                                    </div>

                                    @php
                                        $subFilePath = (string) ($submission?->file_path ?? '');
                                        $subAvailable = $submission ? $this->fileAvailable($subFilePath) : false;
                                        $subUrl = $submission && $subFilePath !== ''
                                            ? route('scholarship.documents.file', ['type' => 'devotion-notebook', 'document' => $submission->id])
                                            : '';
                                    @endphp

                                    {{-- File access --}}
                                    @if ($submission)
                                        <div class="mt-2 flex items-center justify-between gap-2 rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-2 dark:border-zinc-800 dark:bg-zinc-950">
                                            <span class="min-w-0 truncate text-xs text-zinc-600 dark:text-zinc-400">
                                                @if ($subFilePath === '')
                                                    No file attached
                                                @elseif ($subAvailable)
                                                    File attached
                                                @else
                                                    File unavailable
                                                @endif
                                            </span>
                                            @if ($subAvailable && $subUrl !== '')
                                                <a
                                                    href="{{ $subUrl }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="shrink-0 rounded-md px-2 py-1 text-[0.6875rem] font-semibold text-sky-700 transition hover:bg-sky-500/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:text-sky-300"
                                                >
                                                    View file
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">No submission yet.</p>
                                    @endif

                                    @if ($status === 'pending' && $submission && ! $subAvailable)
                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            <flux:button
                                                type="button"
                                                size="xs"
                                                variant="filled"
                                                icon="arrow-up-tray"
                                                wire:click="requestSubmissionReupload({{ $submission->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="requestSubmissionReupload"
                                            >
                                                Request re-upload
                                            </flux:button>
                                            @if (auth()->user()?->canOverrideScholarshipDecisions() ?? false)
                                                <flux:button
                                                    type="button"
                                                    size="xs"
                                                    variant="outline"
                                                    icon="shield-exclamation"
                                                    x-on:click="showOverrideForm = !showOverrideForm"
                                                >
                                                    Approve anyway
                                                </flux:button>
                                            @endif
                                        </div>

                                        @if (auth()->user()?->canOverrideScholarshipDecisions() ?? false)
                                            <div
                                                x-show="showOverrideForm"
                                                x-cloak
                                                class="mt-2 space-y-2 rounded-md border border-purple-200 bg-purple-50/70 p-2.5 dark:border-purple-900/60 dark:bg-purple-950/30"
                                            >
                                                <label class="block text-xs font-semibold text-purple-900 dark:text-purple-200">
                                                    Override reason <span class="text-rose-500">*</span>
                                                </label>
                                                <textarea
                                                    x-model="overrideReason"
                                                    rows="2"
                                                    maxlength="1000"
                                                    placeholder="Explain why this missing file can be approved..."
                                                    class="w-full rounded-md border border-purple-300 bg-white px-2.5 py-1.5 text-xs text-zinc-900 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/30 dark:border-purple-800 dark:bg-zinc-950 dark:text-zinc-100"
                                                ></textarea>
                                                @error('overrideReason')
                                                    <p role="alert" class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                                @enderror
                                                <div class="flex items-center justify-end gap-2">
                                                    <flux:button
                                                        type="button"
                                                        size="xs"
                                                        variant="ghost"
                                                        x-on:click="showOverrideForm = false; overrideReason = ''"
                                                    >
                                                        Cancel
                                                    </flux:button>
                                                    <flux:button
                                                        type="button"
                                                        size="xs"
                                                        variant="primary"
                                                        x-on:click="$wire.call('overrideApproveSubmission', {{ $submission->id }}, overrideReason)"
                                                        wire:loading.attr="disabled"
                                                        wire:target="overrideApproveSubmission"
                                                    >
                                                        Confirm override
                                                    </flux:button>
                                                </div>
                                            </div>
                                        @endif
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
                                            <div class="mt-3 w-full space-y-2">
                                                <x-review.reject-reason-presets
                                                    :presets="\App\Support\ReviewPresets::forWorkflow('devotion')"
                                                    model="rejectionReason"
                                                    label="Rejection Reason"
                                                    maxlength="1000"
                                                    required
                                                />
                                                <div class="flex items-center gap-2">
                                                    <flux:button
                                                        size="xs"
                                                        variant="danger"
                                                        type="button"
                                                        wire:click="reject"
                                                        wire:loading.attr="disabled"
                                                        wire:target="reject"
                                                    >
                                                        <span wire:loading.remove wire:target="reject">Confirm</span>
                                                        <span wire:loading wire:target="reject">Rejecting…</span>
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
                                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                                <flux:button
                                                    size="xs"
                                                    variant="primary"
                                                    type="button"
                                                    wire:click="approveSubmission({{ $submission->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="approveSubmission"
                                                >

                                                    <span>Approve</span>
                                                </flux:button>
                                                <flux:button
                                                    size="xs"
                                                    variant="danger"
                                                    type="button"
                                                    wire:click="prepareRejectionForSubmission({{ $submission->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="prepareRejectionForSubmission"
                                                >

                                                    <span>Reject</span>
                                                </flux:button>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center justify-end gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    @if ($reviewingItem->status === 'pending')
                        <flux:button variant="primary" size="sm" type="button" icon="forward" wire:click="approveAndNext" wire:loading.attr="disabled" wire:target="approveAndNext">
                            <span wire:loading.remove wire:target="approveAndNext">Approve &amp; Next</span>
                            <span wire:loading wire:target="approveAndNext">Approving…</span>
                        </flux:button>
                    @endif
                    <flux:modal.close>
                        <flux:button variant="filled" type="button" wire:click="closeReview">
                            Close
                        </flux:button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>

    <x-review.approve-all-ready-modal
        :show="$showApproveAllReadyModal"
        :count="$approveAllReadyCount"
        entity-label="pending devotion submissions"
        action-label="Approve"
        confirm-action="approveAllReady"
        cancel-action="cancelApproveAllReady"
    />

    <x-confirm-modal
        :show="$showBulkApproveModal"
        title="Approve Selected Submissions"
        confirm-label="Approve Selected"
        confirm-action="confirmBulkApprove"
        cancel-action="cancelBulkApprove"
        variant="primary"
    >
        Approve <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedItemIds) }}</strong> selected pending devotion notebook submission(s)?
    </x-confirm-modal>

    <div x-show="$wire.showBulkRejectModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Reject selected devotion submissions">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reject Selected Devotion Submissions</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Provide a rejection reason that will be recorded on all selected pending submissions.</p>
            <form wire:submit="proceedBulkReject" class="mt-4 space-y-4">
                <x-review.reject-reason-presets
                    :presets="\App\Support\ReviewPresets::forWorkflow('devotion')"
                    model="bulkRejectionReason"
                    label="Rejection reason"
                    maxlength="500"
                    required
                />
                <div class="flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="cancelBulkReject">Cancel</flux:button>
                    <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="proceedBulkReject">
                        <span wire:loading.remove wire:target="proceedBulkReject">Reject Selected</span>
                        <span wire:loading wire:target="proceedBulkReject">Rejecting…</span>
                    </flux:button>
                </div>
            </form>
        </div>
    </div>
</div>
