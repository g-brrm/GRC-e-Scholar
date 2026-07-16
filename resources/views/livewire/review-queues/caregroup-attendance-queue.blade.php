<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
    }"
    class="space-y-6"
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

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span>Scholarship Compliance</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Caregroup Attendance</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Caregroup Attendance</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    {{-- Main Section --}}
    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Pending Verifications</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and verify student caregroup attendance records.</p>
        </header>

        {{-- Search --}}
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="faq-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    class="faq-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Student Name</th>
                        <th class="px-4 py-3 text-left">Code</th>
                        <th class="px-4 py-3 text-left">Department</th>
                        <th class="px-4 py-3 text-left">Meeting Date</th>
                        <th class="px-4 py-3 text-center">Attended</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($items as $item)
                        <tr wire:key="cgaq-row-{{ $item->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->student?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $item->student?->user_code ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $item->student?->department?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $item->date?->format('M d, Y') ?? $item->created_at?->format('M d, Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($item->attended)
                                    <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-rose-500 dark:text-rose-400">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button
                                    type="button"
                                    wire:click="openReview({{ $item->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/10 px-3 py-1.5 text-xs font-semibold text-emerald-600 transition hover:bg-emerald-500/20 dark:text-emerald-400 dark:hover:bg-emerald-500/20"
                                >
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Verify</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <svg class="mx-auto size-12 text-zinc-300 dark:text-zinc-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859M12 3v8.25m0 0-3-3m3 3 3-3" />
                                </svg>
                                <p class="mt-3 text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                    All caregroup attendance records are verified.
                                </p>
                                <p class="mt-1 text-xs text-zinc-400 dark:text-zinc-500">
                                    All submitted records have been reviewed.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $items->links() }}
        </div>
    </section>

    {{-- Review Modal --}}
    <flux:modal name="caregroup-attendance-review" :show="$showReviewModal" focusable class="max-w-lg">
        @if ($reviewingItem)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Review Attendance</flux:heading>
                    <flux:subheading>
                        Verify this student's caregroup attendance record.
                    </flux:subheading>
                </div>

                {{-- Student Info --}}
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Student</p>
                    <p class="mt-1 text-base font-bold text-zinc-900 dark:text-zinc-100">
                        {{ $reviewingItem->student?->name ?? '—' }}
                    </p>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        {{ $reviewingItem->student?->user_code ?? '' }}
                        @if ($reviewingItem->student?->department)
                            &middot; {{ $reviewingItem->student->department->name }}
                        @endif
                    </p>
                </div>

                {{-- Meeting Details --}}
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Meeting</p>
                    <p class="mt-1 text-base font-bold text-zinc-900 dark:text-zinc-100">
                        {{ $reviewingItem->date?->format('F d, Y') ?? '—' }}
                    </p>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        @if ($reviewingItem->attended)
                            <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Attended</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-rose-500 dark:text-rose-400">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                <span>Did not attend</span>
                            </span>
                        @endif
                    </p>
                </div>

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
                        <label for="cgaqRejectionReason" class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            Rejection Reason
                        </label>
                        <textarea
                            id="cgaqRejectionReason"
                            wire:model="rejectionReason"
                            placeholder="Enter the reason for skipping this record..."
                            rows="3"
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        ></textarea>
                        @error('rejectionReason')
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="button"
                            wire:click="approve"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Mark as Verified</span>
                        </button>

                        {{-- Skip / Reject --}}
                        <button
                            type="button"
                            wire:click="reject"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-800"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                            <span>Skip</span>
                        </button>
                    </div>
                @endif
            </div>

            <div class="mt-6 flex justify-end">
                <flux:modal.close>
                    <flux:button variant="filled" type="button" wire:click="closeReviewModal">
                        Close
                    </flux:button>
                </flux:modal.close>
            </div>
        @endif
    </flux:modal>
</div>
