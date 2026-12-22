<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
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

        .faq-badge {
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
        }

        .faq-badge-verified {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .faq-badge-unverified {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        :root:not(.dark) .faq-badge-verified {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .faq-badge-unverified {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }
    </style>

    @unless ($embedded)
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
        <span class="text-zinc-900 dark:text-zinc-100">Fellowship Attendance Verification</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Fellowship Attendance Verification</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>
    @else
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTerm?->label ?? 'No active term' }}</p>
    @endunless

    @if (auth()->user()?->hasRole('pastor'))
        <section data-role-workspace="pastor" aria-labelledby="pastor-workspace-title" class="mt-4 space-y-3 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="pastor-workspace-title" class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Pastor workspace</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Verify Fellowship attendance and keep the assigned session scanner within reach.</p>
                </div>
                <span class="grc-tag grc-status-active">Pastoral verification</span>
            </div>
            <div class="grid gap-2 sm:grid-cols-2">
                <a href="{{ route('scholarship.attendance.terminal') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-zinc-900 px-3 py-2 text-sm font-semibold text-white transition hover:bg-zinc-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                    <flux:icon.qr-code class="size-4" />
                    <span>Open session scanner</span>
                </a>
                <a href="{{ route('admin.queues.renewal-approvals') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-zinc-300 px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
                    <flux:icon.arrow-path class="size-4" />
                    <span>Renewal reviews</span>
                </a>
            </div>
        </section>
    @endif

    {{-- Main Section --}}
    <section class="admin-card mt-4">
        <header class="admin-card-head">
            <h2 class="admin-card-title">Pending Verifications</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and verify student fellowship attendance records.</p>
        </header>

        {{-- Search --}}
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="faq-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    aria-label="Search fellowship attendance by scholar name or ID"
                    class="faq-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
            </div>
        </div>

        {{-- Table --}}
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="reference-table-toolbar" data-table-selection-toolbar>
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select fellowship attendance records on this page">
                    Select page
                </label>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedItemIds) }} selected</span>
                @if ($selectedItemIds !== [])
                    <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearBulkSelection">Clear Selection</flux:button>
                @endif
            </div>
            <x-bulk-action-menu
                :selected-count="count($selectedItemIds)"
                selected-label="fellowship records"
                single-selection-message="Select at least one more fellowship record to open bulk actions."
            >
                @if ($this->canApprove())
                    <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="openSimpleBulkApproveModal">Verify selected</flux:menu.item>
                @endif
            </x-bulk-action-menu>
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
                        <flux:table.column>Dept</flux:table.column>
                        <flux:table.column>Schedule</flux:table.column>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column align="center">Attended</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($items as $item)
                        <flux:table.row wire:key="faq-row-{{ $item->id }}">
                            <flux:table.cell>
                                <input type="checkbox" value="{{ $item->id }}" wire:model.live="selectedItemIds" aria-label="Select fellowship attendance for {{ $item->user?->name ?? 'student' }}" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950">
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->user?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->user_code ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->user?->department?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->fellowshipSchedule?->title ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item->fellowshipSchedule?->scheduled_date?->format('M d, Y') ?? $item->created_at?->format('M d, Y') ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell align="center">
                                @if ($item->attended)
                                    <span class="grc-tag grc-status-active">Attended</span>
                                @else
                                    <span class="grc-tag grc-status-inactive">Did not attend</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openReview({{ $item->id }})" icon="eye">Verify</flux:menu.item>
                                        @if ($this->canApprove())
                                            <flux:menu.item wire:click="quickApprove({{ $item->id }})" icon="check-circle">Quick Approve</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-0">
                                <x-attendance-empty-state
                                    icon="calendar-days"
                                    title="No pending fellowship attendances to verify."
                                    description="All submitted records have been reviewed."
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
    <flux:modal name="fellowship-attendance-review" wire:model="showReviewModal" :closable="false" focusable class="grc-modal-shell max-w-lg">
        @if ($reviewingItem)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Review Attendance</flux:heading>
                    <flux:subheading>
                        Verify this student's fellowship attendance record.
                    </flux:subheading>
                </div>

                {{-- Student Info --}}
                <x-detail-card title="Student" icon="user" accent="sky">
                    <x-detail-row label="Name" :value="$reviewingItem->user?->name ?? '—'" long />
                    <x-detail-row label="Student ID" :value="$reviewingItem->user?->user_code ?? '—'" />
                    <x-detail-row label="Department" :value="$reviewingItem->user?->department?->name ?? '—'" long />
                </x-detail-card>

                {{-- Schedule Details --}}
                <x-detail-card title="Schedule" icon="calendar-days" accent="violet">
                    <x-detail-row label="Title" :value="$reviewingItem->fellowshipSchedule?->title ?? '—'" long />
                    <x-detail-row label="Date" :value="$reviewingItem->fellowshipSchedule?->scheduled_date?->format('F d, Y') ?? '—'" />
                    <x-detail-row label="Location" :value="$reviewingItem->fellowshipSchedule?->location ?? '—'" long />
                </x-detail-card>

                {{-- Already Verified Badge --}}
                @if ($reviewingItem->verified_at)
                    <div class="flex items-center gap-2 rounded-lg bg-emerald-500/10 px-4 py-3 text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        <span>Already Verified</span>
                    </div>
                @else
                    {{-- Rejection textarea (Alpine x-show) --}}
                    <div
                        x-show="$wire.action === 'reject'"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="space-y-2"
                    >
                        <label for="faqRejectionReason" class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            Rejection Reason
                        </label>
                        <x-review.reject-reason-presets
                            :presets="\App\Support\ReviewPresets::forWorkflow('attendance')"
                            model="rejectionReason"
                        />
                        <textarea
                            id="faqRejectionReason"
                            wire:model="rejectionReason"
                            placeholder="Enter the reason for skipping this record..."
                            rows="3"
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
                                <span wire:loading.remove wire:target="reject">Confirm Skip</span>
                                <span wire:loading wire:target="reject">Saving…</span>
                            </flux:button>
                        @else
                            <flux:button
                                size="sm"
                                variant="primary"
                                type="button"
                                wire:click="approve"
                                wire:loading.attr="disabled"
                                wire:target="approve"
                            >
                                <span wire:loading.remove wire:target="approve">Mark as Verified</span>
                                <span wire:loading wire:target="approve">Verifying…</span>
                            </flux:button>

                            {{-- Skip / Reject --}}
                            <flux:button
                                size="sm"
                                variant="outline"
                                type="button"
                                wire:click="prepareRejection"
                            >
                                <span>Skip</span>
                            </flux:button>
                        @endif
                    </div>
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

    <x-confirm-modal
        :show="$showSimpleBulkApproveModal"
        title="Verify Selected Fellowship Attendance"
        confirm-label="Verify Selected"
        confirm-action="confirmSimpleBulkApprove"
        cancel-action="cancelSimpleBulkApprove"
        variant="primary"
    >
        Verify <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedItemIds) }}</strong> selected fellowship attendance record(s)?
    </x-confirm-modal>
</div>
