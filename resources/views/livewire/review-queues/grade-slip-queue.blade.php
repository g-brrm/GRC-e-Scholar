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

        .gs-badge {
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
            white-space: nowrap !important;
        }

        .gs-badge-verified {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .gs-badge-pending {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        .gs-badge-rejected {
            background: #4f1026 !important;
            color: #fb7185 !important;
        }

        :root:not(.dark) .gs-badge-verified {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .gs-badge-pending {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        :root:not(.dark) .gs-badge-rejected {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }

        .gs-file-link {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: #0ea5e9 !important;
            text-decoration: none !important;
            transition: color 0.15s !important;
        }

        .gs-file-link:hover {
            color: #38bdf8 !important;
            text-decoration: underline !important;
        }
    </style>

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
        <span class="text-zinc-900 dark:text-zinc-100">Grade Slip Review</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Grade Slip Review</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    {{-- Main Section --}}
    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Pending Verifications</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and verify grade slip submissions.</p>
        </header>

        {{-- Filters --}}
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="faq-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    class="faq-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    containerClass="review-filter-status"
                    :options="[
                        'all' => 'All',
                        'pending' => 'Pending',
                        'verified' => 'Verified',
                        'rejected' => 'Rejected',
                    ]"
                />
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Student Name</th>
                        <th class="px-4 py-3 text-left">Code</th>
                        <th class="px-4 py-3 text-center">GWA</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($items as $item)
                        @php
                            $gwa = $item->gwa;
                            $gwaPass = !is_null($gwa) && $gwa <= 2.50;
                        @endphp
                        <tr wire:key="gsq-row-{{ $item->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $item->user?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $item->user?->user_code ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if (!is_null($gwa))
                                    <span class="font-semibold {{ $gwaPass ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ number_format($gwa, 2) }}
                                    </span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="gs-badge gs-badge-{{ $item->status }}">
                                    {{ ucfirst($item->status) }}
                                </span>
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
                                    <span>Review</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <svg class="mx-auto size-12 text-zinc-300 dark:text-zinc-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859M12 3v8.25m0 0-3-3m3 3 3-3" />
                                </svg>
                                <p class="mt-3 text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                    All grade slip submissions are reviewed.
                                </p>
                                <p class="mt-1 text-xs text-zinc-400 dark:text-zinc-500">
                                    No pending submissions to verify at this time.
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
    <flux:modal name="grade-slip-review" :show="$showReviewModal" focusable class="max-w-4xl">
        @if ($reviewingItem)
            @php
                $filePath = $reviewingItem->file_path;
                $isPdf = $filePath && preg_match('/\.pdf$/i', $filePath);
                $isImage = $filePath && preg_match('/\.(png|jpe?g|gif|webp|bmp)$/i', $filePath);
                $fileName = $filePath ? basename($filePath) : null;
                $alreadyReviewed = !is_null($reviewingItem->verified_at);
                $gwa = $reviewingItem->gwa;
                $gwaPass = !is_null($gwa) && $gwa <= 2.50;
            @endphp

            <div class="space-y-5">
                {{-- Modal Header --}}
                <div>
                    <flux:heading size="lg">Review Grade Slip</flux:heading>
                    <flux:subheading>
                        Review and verify this student's grade slip submission.
                    </flux:subheading>
                </div>

                {{-- 2-Column Grid --}}
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    {{-- Left: File Preview --}}
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                            Submitted File
                        </p>

                        @if ($filePath)
                            @if ($isPdf)
                                <div class="flex flex-col items-center justify-center gap-3 py-6">
                                    <svg class="size-14 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 10v6m0 0-3-3m3 3 3-3m2 8H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                                    </svg>
                                    <a
                                        href="{{ Storage::url($filePath) }}"
                                        target="_blank"
                                        class="gs-file-link"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0-3-3m3 3 3-3m2 8H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                                        </svg>
                                        <span>Download PDF</span>
                                    </a>
                                </div>
                            @elseif ($isImage)
                                <a
                                    href="{{ Storage::url($filePath) }}"
                                    target="_blank"
                                    class="block"
                                >
                                    <img
                                        src="{{ Storage::url($filePath) }}"
                                        alt="Grade slip"
                                        class="max-h-64 w-full rounded-lg object-contain"
                                    >
                                </a>
                            @else
                                <div class="flex flex-col items-center justify-center gap-3 py-6">
                                    <svg class="size-14 text-zinc-400 dark:text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 10v6m0 0-3-3m3 3 3-3m2 8H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                                    </svg>
                                    <a
                                        href="{{ Storage::url($filePath) }}"
                                        target="_blank"
                                        class="gs-file-link"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0-3-3m3 3 3-3m2 8H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                                        </svg>
                                        <span>{{ $fileName }}</span>
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="flex flex-col items-center justify-center gap-2 py-8 text-zinc-400 dark:text-zinc-500">
                                <svg class="size-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                                </svg>
                                <span class="text-sm">No file attached</span>
                            </div>
                        @endif
                    </div>

                    {{-- Right: Details & Actions --}}
                    <div class="space-y-4">
                        {{-- Student Info --}}
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Student</p>
                            <p class="mt-1 text-base font-bold text-zinc-900 dark:text-zinc-100">
                                {{ $reviewingItem->user?->name ?? '—' }}
                            </p>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                {{ $reviewingItem->user?->user_code ?? '' }}
                                @if ($reviewingItem->user?->department)
                                    &middot; {{ $reviewingItem->user->department->name }}
                                @endif
                            </p>
                        </div>

                        {{-- GWA Display --}}
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Grade Weighted Average</p>
                            @if (!is_null($gwa))
                                <p class="mt-1 flex items-center gap-2 text-2xl font-bold {{ $gwaPass ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ number_format($gwa, 2) }}
                                    @if ($gwaPass)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                            Pass
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-500/10 px-2.5 py-0.5 text-xs font-semibold text-rose-600 dark:text-rose-400">
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                            Fail
                                        </span>
                                    @endif
                                </p>
                            @else
                                <p class="mt-1 text-sm text-zinc-400 dark:text-zinc-500">Not provided</p>
                            @endif
                        </div>

                        {{-- Term & Submission Date --}}
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <div class="space-y-2">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Term</p>
                                    <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                        {{ $reviewingItem->academicTerm?->label ?? '—' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Submitted</p>
                                    <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                        {{ $reviewingItem->submission_date?->format('F d, Y') ?? ($reviewingItem->created_at?->format('F d, Y') ?? '—') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Status Badge --}}
                        <div>
                            <span class="gs-badge gs-badge-{{ $reviewingItem->status }}">
                                {{ ucfirst($reviewingItem->status) }}
                            </span>
                        </div>

                        {{-- Reviewed Info (read-only) --}}
                        @if ($alreadyReviewed)
                            <div class="flex items-center gap-2 rounded-lg bg-emerald-500/10 px-4 py-3 text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>
                                    Reviewed on {{ $reviewingItem->verified_at?->format('M d, Y h:i A') }}
                                </span>
                            </div>
                            @if ($reviewingItem->notes)
                                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
                                    <p class="text-xs font-semibold uppercase tracking-wide">Notes</p>
                                    <p class="mt-1">{{ $reviewingItem->notes }}</p>
                                </div>
                            @endif
                        @else
                            {{-- Reject reason textarea (x-show) --}}
                            <div
                                x-show="$wire.action === 'reject'"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="space-y-2"
                            >
                                <label for="gsqRejectionReason" class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                                    Rejection Reason <span class="text-rose-500">*</span>
                                </label>
                                <textarea
                                    id="gsqRejectionReason"
                                    wire:model="rejectionReason"
                                    placeholder="Enter the reason for rejection..."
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
                                    <span>Verify</span>
                                </button>

                                <button
                                    type="button"
                                    wire:click="prepareRejection"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-700 dark:text-rose-400 dark:hover:bg-rose-900/20"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                    <span>Reject</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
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
