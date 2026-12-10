<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
    }"
    class="admin-page min-w-0"
>
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Scholarship Operations</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Devotion</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="book-open" class="size-5" />
            </div>
            <flux:heading size="xl">Devotion</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Review and verify monthly devotion notebook submissions for {{ $currentTerm?->label ?? 'the active term' }}.</flux:text>
    </div>

    <div class="admin-header">
        <div>
            <flux:heading>Devotion Notebook Queue</flux:heading>
            <flux:subheading>{{ $currentTerm?->label ?? 'No active term' }} · Verify submitted devotion months or manage monthly requirements.</flux:subheading>
        </div>
        @can('devotion.notebooks.review')
            <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-full sm:flex-wrap sm:items-center sm:justify-end min-[1700px]:w-auto">
                <flux:button type="button" wire:click="openMonthlyRequirements" size="sm" variant="primary" icon="calendar-days">Monthly Requirements</flux:button>
            </div>
        @endcan
    </div>

    <flux:separator class="mb-6" />

    <section class="grid gap-4 md:grid-cols-2 lg:grid-cols-3" aria-label="Devotion queue summary">
        @foreach ([
            ['label' => 'Total in queue', 'value' => $queueStats['total'], 'icon' => 'book-open', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Pending (page)', 'value' => $items->getCollection()->where('status', 'pending')->count(), 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
            ['label' => 'Approved (page)', 'value' => $items->getCollection()->where('status', 'approved')->count(), 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
        ] as $stat)
            <section class="admin-stat" wire:key="devotion-stat-{{ $loop->index }}">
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

    @if (auth()->user()?->hasRole('cell_group_leader'))
        <section data-role-context="cell-leader-devotion" class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between">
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
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <label class="sr-only" for="devotion-search">Search devotion applications by scholar name or ID</label>
            <input
                id="devotion-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search student name, code, or email"
                aria-label="Search devotion applications by scholar name or ID"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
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
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="w-full overflow-x-auto scrollbar-hide">
            <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column>Student Name</flux:table.column>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column align="center">Month</flux:table.column>
                    <flux:table.column class="w-28 text-right">Actions</flux:table.column>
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
                                    <flux:badge size="sm" color="amber">Month {{ $item->month_number }}</flux:badge>
                                @else
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">—</span>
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
    <flux:modal :closable="false" wire:model.self="showMonthlyRequirementsModal" class="w-[95vw] max-w-7xl">
        @if ($showMonthlyRequirementsModal)
            <div class="max-h-[82vh] overflow-y-auto">
                <div class="mb-4 flex justify-end">
                    <flux:button type="button" size="sm" variant="ghost" wire:click="closeMonthlyRequirements">Close</flux:button>
                </div>
                <livewire:admin-devotion-notebooks :key="'devotion-monthly-requirements-inline'" />
            </div>
        @endif
    </flux:modal>

    <flux:modal name="devotion-notebook-review" :show="$showReviewModal" :closable="false" focusable class="grc-modal-shell grc-user-info-modal w-full">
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
                <x-detail-card title="Student" icon="user" accent="sky">
                    <x-detail-row label="Name" :value="$reviewingItem->user?->name ?? '—'" long />
                    <x-detail-row label="Student ID" :value="$reviewingItem->user?->user_code ?? '—'" />
                    <x-detail-row label="Department" :value="$reviewingItem->user?->department?->name ?? '—'" long />
                </x-detail-card>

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
                        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700/80 dark:bg-zinc-900">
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

                                            <span>Approve</span>
                                        </flux:button>
                                        <flux:button
                                            size="xs"
                                            variant="danger"
                                            type="button"
                                            wire:click="prepareRejection"
                                        >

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
