<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
    }"
    class="space-y-6"
>
    <style>
        .review-filters {
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
        }

        .review-filter-search,
        .review-filter-status {
            width: 100% !important;
            height: 40px !important;
        }

        @media (min-width: 768px) {
            .review-filters {
                flex-direction: row !important;
                align-items: center !important;
            }

            .review-filter-search {
                flex: 1 1 auto !important;
                min-width: 280px !important;
            }

            .review-filter-status {
                width: 200px !important;
                flex: 0 0 200px !important;
            }
        }

        .devotion-badge {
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

        .devotion-badge-approved {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .devotion-badge-pending {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        .devotion-badge-rejected {
            background: #4f1026 !important;
            color: #fb7185 !important;
        }

        .devotion-badge-not_started {
            background: #2a2a2e !important;
            color: #a1a1aa !important;
        }

        :root:not(.dark) .devotion-badge-approved {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .devotion-badge-pending {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        :root:not(.dark) .devotion-badge-rejected {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }

        :root:not(.dark) .devotion-badge-not_started {
            background: #f4f4f5 !important;
            color: #71717a !important;
        }

        .devotion-month-card {
            border-radius: 12px !important;
            border: 1px solid rgb(228 228 231 / 1) !important;
            padding: 16px !important;
        }

        :root.dark .devotion-month-card {
            border-color: rgb(63 63 70 / 1) !important;
        }

        .devotion-file-link {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: #0ea5e9 !important;
            text-decoration: none !important;
            transition: color 0.15s !important;
        }

        .devotion-file-link:hover {
            color: #38bdf8 !important;
            text-decoration: underline !important;
        }

        .devotion-rejection-box {
            margin-top: 8px !important;
            border-radius: 8px !important;
            background: rgba(239 68 68 / 0.08) !important;
            border: 1px solid rgba(239 68 68 / 0.2) !important;
            padding: 10px 12px !important;
            font-size: 13px !important;
            color: #f87171 !important;
        }
    </style>

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span>Devotion Notebooks</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Review</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Devotion Notebook Review</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    {{-- Filters --}}
    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Students</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and verify student devotion notebook submissions.</p>
        </header>

        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="review-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    class="review-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    containerClass="review-filter-status"
                    :options="[
                        'all' => 'All Status',
                        'pending' => 'Pending',
                        'approved' => 'Approved',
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
                        <th class="px-4 py-3 text-left">Department</th>
                        <th class="px-4 py-3 text-center">Month 1</th>
                        <th class="px-4 py-3 text-center">Month 2</th>
                        <th class="px-4 py-3 text-center">Month 3</th>
                        <th class="px-4 py-3 text-center">Month 4</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($students as $student)
                        <tr wire:key="student-row-{{ $student->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $student->name }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $student->user_code ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $student->department?->name ?? '-' }}
                            </td>
                            @foreach (range(1, 4) as $monthNum)
                                @php
                                    $notebook = $student->devotionNotebooks->firstWhere('month_number', $monthNum);
                                    $monthStatus = $notebook?->status ?? 'not_started';
                                @endphp
                                <td class="px-4 py-3 text-center">
                                    <span class="devotion-badge devotion-badge-{{ $monthStatus }}">
                                        {{ match($monthStatus) {
                                            'approved' => 'Approved',
                                            'rejected' => 'Rejected',
                                            'pending' => 'Pending',
                                            default => '--',
                                        } }}
                                    </span>
                                </td>
                            @endforeach
                            <td class="px-4 py-3 text-center">
                                <button
                                    type="button"
                                    wire:click="openReviewModal({{ $student->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-sky-500/10 px-3 py-1.5 text-xs font-semibold text-sky-600 transition hover:bg-sky-500/20 dark:text-sky-400 dark:hover:bg-sky-500/20"
                                >
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
                                    </svg>
                                    <span>Review</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No students found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $students->links() }}
        </div>
    </section>

    {{-- Review Modal --}}
    <div x-show="showReviewModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-3xl items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                        Review Devotion Notebooks
                    </h3>
                    <button
                        type="button"
                        class="text-2xl leading-none text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100"
                        x-on:click="showReviewModal = false"
                        wire:click="closeReviewModal"
                    >
                        &times;
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="space-y-4 px-5 py-4 sm:px-6">
                    @if ($studentMonths === [])
                        <p class="py-4 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            No devotion notebook data available.
                        </p>
                    @else
                        @foreach ($studentMonths as $monthData)
                            @php
                                $submission = $monthData['submission'];
                                $status = $monthData['status'];
                                $notebookId = $submission?->id;
                            @endphp
                            <div class="devotion-month-card">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                            Month {{ $monthData['month'] }}
                                        </span>
                                        <span class="devotion-badge devotion-badge-{{ $status }}">
                                            {{ match($status) {
                                                'approved' => 'Approved',
                                                'rejected' => 'Rejected',
                                                'pending' => 'Pending',
                                                'not_started' => 'Not Started',
                                                default => ucfirst($status),
                                            } }}
                                        </span>
                                    </div>
                                </div>

                                {{-- File download link --}}
                                @if ($submission && $submission->file_path)
                                    <div class="mt-3">
                                        <a
                                            href="{{ Storage::url($submission->file_path) }}"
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
                                    <div class="mt-4 flex items-center gap-2">
                                        @if ($action === 'reject' && $reviewingNotebookId === $submission->id)
                                            {{-- Rejection form --}}
                                            <div class="w-full space-y-2">
                                                <textarea
                                                    wire:model="rejectionReason"
                                                    placeholder="Enter rejection reason..."
                                                    rows="2"
                                                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                                ></textarea>
                                                @error('rejectionReason')
                                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                                @enderror
                                                <div class="flex items-center gap-2">
                                                    <button
                                                        type="button"
                                                        wire:click="rejectMonth({{ $submission->id }})"
                                                        class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-rose-500"
                                                    >
                                                        Confirm Reject
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="cancelRejection"
                                                        class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                                    >
                                                        Cancel
                                                    </button>
                                                </div>
                                            </div>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="approveMonth({{ $submission->id }})"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500"
                                            >
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                                </svg>
                                                <span>Approve</span>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="prepareRejection({{ $submission->id }}, {{ $monthData['month'] }})"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-700 dark:text-rose-400 dark:hover:bg-rose-900/20"
                                            >
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                                </svg>
                                                <span>Reject</span>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end border-t border-zinc-200 px-5 py-4 dark:border-zinc-700 sm:px-6">
                    <button
                        type="button"
                        class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200"
                        x-on:click="showReviewModal = false"
                        wire:click="closeReviewModal"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
