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
        .grade-slip-filters {
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
        }

        .grade-slip-filter-search,
        .grade-slip-filter-status {
            width: 100% !important;
            height: 40px !important;
        }

        @media (min-width: 768px) {
            .grade-slip-filters {
                flex-direction: row !important;
                align-items: center !important;
            }

            .grade-slip-filter-search {
                flex: 1 1 auto !important;
                min-width: 280px !important;
            }

            .grade-slip-filter-status {
                width: 200px !important;
                flex: 0 0 200px !important;
            }
        }

        .grade-slip-badge {
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
        }

        .grade-slip-badge-pending {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        .grade-slip-badge-verified {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .grade-slip-badge-rejected {
            background: #4f1026 !important;
            color: #fb7185 !important;
        }

        :root:not(.dark) .grade-slip-badge-pending {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        :root:not(.dark) .grade-slip-badge-verified {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .grade-slip-badge-rejected {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }

        .grade-slip-gwa-pass {
            font-weight: 700 !important;
            color: #4ade80 !important;
        }

        .grade-slip-gwa-fail {
            font-weight: 700 !important;
            color: #fb7185 !important;
        }

        :root:not(.dark) .grade-slip-gwa-pass {
            color: #16a34a !important;
        }

        :root:not(.dark) .grade-slip-gwa-fail {
            color: #dc2626 !important;
        }

        .grade-slip-file-link {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: #0ea5e9 !important;
            text-decoration: none !important;
            transition: color 0.15s !important;
        }

        .grade-slip-file-link:hover {
            color: #38bdf8 !important;
            text-decoration: underline !important;
        }

        .grade-slip-preview-frame {
            width: 100% !important;
            height: 320px !important;
            border-radius: 12px !important;
            border: 1px solid rgb(228 228 231 / 1) !important;
            background: #fafafa !important;
            object-fit: contain !important;
        }

        :root.dark .grade-slip-preview-frame {
            border-color: rgb(63 63 70 / 1) !important;
            background: #18181b !important;
        }
    </style>

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span>Grade Slips</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Review</span>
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
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Grade Slip Submissions</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Review and verify student grade slip submissions.</p>
        </header>

        {{-- Filters --}}
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="grade-slip-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    class="grade-slip-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    containerClass="grade-slip-filter-status"
                    :options="[
                        'all' => 'All Status',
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
                        <th class="px-4 py-3 text-left">GWA</th>
                        <th class="px-4 py-3 text-left">File</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Submitted</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($submissions as $submission)
                        @php
                            $gwa = $submission->gwa;
                            $gwaPass = $gwa !== null && $gwa <= 2.50;
                            $gwaFail = $gwa !== null && $gwa > 2.50;
                        @endphp
                        <tr wire:key="grade-slip-row-{{ $submission->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $submission->user?->name ?? 'Deleted User' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $submission->user?->user_code ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($gwa !== null)
                                    <span class="{{ $gwaPass ? 'grade-slip-gwa-pass' : 'grade-slip-gwa-fail' }}">
                                        {{ number_format($gwa, 2) }}
                                    </span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-600">--</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($submission->file_path)
                                    <a
                                        href="{{ Storage::url($submission->file_path) }}"
                                        target="_blank"
                                        class="grade-slip-file-link"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0-3-3m3 3 3-3m2 8H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                                        </svg>
                                        <span>View File</span>
                                    </a>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-600">--</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="grade-slip-badge grade-slip-badge-{{ $submission->status }}">
                                    {{ ucfirst($submission->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $submission->submission_date?->format('M d, Y') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($submission->status === 'pending')
                                    <button
                                        type="button"
                                        wire:click="openReviewModal({{ $submission->id }})"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-sky-500/10 px-3 py-1.5 text-xs font-semibold text-sky-600 transition hover:bg-sky-500/20 dark:text-sky-400 dark:hover:bg-sky-500/20"
                                    >
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
                                        </svg>
                                        <span>Review</span>
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="openReviewModal({{ $submission->id }})"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-800"
                                    >
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <span>View</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No grade slip submissions found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $submissions->links() }}
        </div>
    </section>

    {{-- Review Modal --}}
    <div x-show="showReviewModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-4xl items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                        Review Grade Slip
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
                @php
                    $submission = $reviewingSubmission;
                @endphp

                <div class="grid gap-6 px-5 py-4 sm:px-6 md:grid-cols-2">
                    {{-- Left: File Preview --}}
                    <div class="space-y-3">
                        <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">File Preview</p>

                        @if ($submission && $submission->file_path)
                            @php
                                $fileUrl = Storage::url($submission->file_path);
                                $extension = strtolower(pathinfo($submission->file_path, PATHINFO_EXTENSION));
                                $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
                                $isPdf = $extension === 'pdf';
                            @endphp

                            @if ($isImage)
                                <img
                                    src="{{ $fileUrl }}"
                                    alt="Grade slip preview"
                                    class="grade-slip-preview-frame"
                                    loading="lazy"
                                >
                            @elseif ($isPdf)
                                <iframe
                                    src="{{ $fileUrl }}"
                                    class="grade-slip-preview-frame"
                                    loading="lazy"
                                ></iframe>
                            @else
                                <div class="flex items-center justify-center rounded-2xl border border-zinc-200 bg-zinc-50 px-4 py-12 dark:border-zinc-700 dark:bg-zinc-800/50">
                                    <a
                                        href="{{ $fileUrl }}"
                                        target="_blank"
                                        class="grade-slip-file-link text-base"
                                    >
                                        <svg class="size-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0-3-3m3 3 3-3m2 8H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                                        </svg>
                                        <span>Download File</span>
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="flex items-center justify-center rounded-2xl border border-zinc-200 bg-zinc-50 px-4 py-12 dark:border-zinc-700 dark:bg-zinc-800/50">
                                <p class="text-sm text-zinc-400 dark:text-zinc-500">No file attached.</p>
                            </div>
                        @endif
                    </div>

                    {{-- Right: GWA + Notes + Actions --}}
                    <div class="space-y-5">
                        {{-- Student Info --}}
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Student</p>
                            <p class="mt-1 text-base font-bold text-zinc-900 dark:text-zinc-100">
                                {{ $submission?->user?->name ?? '—' }}
                            </p>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                {{ $submission?->user?->user_code ?? '' }}
                            </p>
                        </div>

                        {{-- GWA Display --}}
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">GWA</p>
                            <div class="mt-1 flex items-center gap-3">
                                @php
                                    $gwa = $submission?->gwa;
                                    $isPassing = $gwa !== null && $gwa <= 2.50;
                                @endphp
                                @if ($gwa !== null)
                                    <span class="text-2xl font-extrabold {{ $isPassing ? 'grade-slip-gwa-pass' : 'grade-slip-gwa-fail' }}">
                                        {{ number_format($gwa, 2) }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold {{ $isPassing ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400' }}">
                                        @if ($isPassing)
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                            <span>Passing</span>
                                        @else
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                            <span>Failing</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="text-2xl font-extrabold text-zinc-400 dark:text-zinc-600">--</span>
                                @endif
                            </div>
                        </div>

                        {{-- Academic Term --}}
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Academic Term</p>
                            <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $submission?->academicTerm?->label ?? '—' }}
                            </p>
                        </div>

                        {{-- Submission Date --}}
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Submitted On</p>
                            <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $submission?->submission_date?->format('F d, Y') ?? '—' }}
                            </p>
                        </div>

                        {{-- Current Status --}}
                        @if ($submission)
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Current Status</p>
                                <div class="mt-1">
                                    <span class="grade-slip-badge grade-slip-badge-{{ $submission->status }}">
                                        {{ ucfirst($submission->status) }}
                                    </span>
                                </div>
                            </div>
                        @endif

                        {{-- Existing notes / rejection reason --}}
                        @if ($submission && $submission->notes && $submission->status !== 'pending')
                            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                    {{ $submission->status === 'rejected' ? 'Rejection Reason' : 'Notes' }}
                                </p>
                                <p class="mt-1 text-sm text-zinc-800 dark:text-zinc-200">
                                    {{ $submission->notes }}
                                </p>
                            </div>
                        @endif

                        {{-- Notes / Rejection Reason Field (only for pending) --}}
                        @if ($submission && $submission->status === 'pending')
                            <div>
                                <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                                    Notes <span class="text-xs font-normal text-zinc-400">(required for rejection)</span>
                                </label>
                                <textarea
                                    wire:model="notes"
                                    placeholder="Enter verification notes or rejection reason..."
                                    rows="3"
                                    class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                ></textarea>
                                @error('notes')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Action Buttons --}}
                            <div class="flex items-center gap-2 pt-2">
                                <button
                                    type="button"
                                    wire:click="verifySubmission"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Verify</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="rejectSubmission"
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
