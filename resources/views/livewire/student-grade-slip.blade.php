@php use App\Enums\StudentStatus; @endphp

<div class="admin-page">
    @if (! $embedded)
        {{-- Breadcrumb --}}
        <div class="hidden items-center gap-2 text-sm text-zinc-400 lg:flex">
            <span>Student</span>
            <flux:icon.chevron-right class="size-4" />
            <span class="text-zinc-900 dark:text-zinc-100">Grade Slip</span>
        </div>

        <div class="lg:mt-4">
            <h2 class="text-xl font-bold tracking-tight text-zinc-900 dark:text-white lg:text-2xl">Grade Slip</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
        </div>

        {{-- Section A: Status Summary Card --}}
        <div class="mt-6">
            <flux:card class="p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <flux:icon.academic-cap class="size-6 text-zinc-500 dark:text-zinc-400" />
                        <div>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Grade Slip Submission</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Submit your grade slip for verification</p>
                        </div>
                    </div>
                    <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($status)->badgeColor()" size="sm">
                        {{ StudentStatus::fromOrDefault($status)->label() }}
                    </flux:badge>
                </div>

                {{-- Status description --}}
                <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-300">{{ $description }}</p>

                {{-- Current GWA when verified --}}
                @if ($status === 'complete' && $existingSubmission && $existingSubmission->gwa)
                    <div class="mt-4 flex items-baseline gap-2">
                        <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Current GWA:</span>
                        <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ number_format($existingSubmission->gwa, 2) }}</span>
                    </div>
                @endif
            </flux:card>
        </div>
    @else
        <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Grade Slip Submission</h3>
    @endif

    {{-- Section B: Submission Details Card --}}
    @if ($status !== 'not_started' && $existingSubmission)
        <div @class(['mt-6' => ! $embedded, 'mt-3' => $embedded])>
            <flux:card @class(['p-6' => ! $embedded, 'p-4' => $embedded])>
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Submission Details</h3>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">General Weighted Average</p>
                        <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                            {{ $existingSubmission->gwa ? number_format($existingSubmission->gwa, 2) : '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Submission Date</p>
                        <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                            {{ $existingSubmission->submission_date?->format('M d, Y') ?? '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Status</p>
                        <p class="mt-1">
                            <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($status)->badgeColor()" size="sm">
                                {{ StudentStatus::fromOrDefault($status)->label() }}
                            </flux:badge>
                        </p>
                    </div>
                </div>

                @if ($existingSubmission->file_path || $existingSubmission->studentDocument)
                    <div class="mt-3">
                        <a href="{{ route('scholarship.documents.file', ['type' => 'grade-slip', 'document' => $existingSubmission->id]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-xs font-medium text-sky-600 hover:underline dark:text-sky-400">
                            View uploaded file ↗
                        </a>
                    </div>
                @endif

                {{-- Rejection reason --}}
                @if ($status === 'rejected')
                    <div class="mt-4 rounded-md bg-red-50 p-3 dark:bg-red-500/10">
                        <div class="flex items-start gap-2">
                            <flux:icon.exclamation-triangle class="mt-0.5 size-4 shrink-0 text-red-600 dark:text-red-400" />
                            <p class="text-sm text-red-700 dark:text-red-300">{{ $description }}</p>
                        </div>
                    </div>
                @endif
            </flux:card>
        </div>
    @endif

    {{-- Section C: Upload / Resubmit Form Card --}}
    @if ($status === 'not_started' || $existingSubmission?->status === 'rejected')
        @php($isResubmitting = $existingSubmission?->status === 'rejected')
        <div @class(['mt-6' => ! $embedded, 'mt-3' => $embedded])>
            <flux:card @class(['p-6' => ! $embedded, 'p-4' => $embedded])>
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                    {{ $isResubmitting ? 'Resubmit Grade Slip' : 'Upload Grade Slip' }}
                </h3>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                    Upload your grade slip for verification. Required GWA: {{ number_format($maximumGwa, 2) }} or better. Accepted formats: PDF, JPG, PNG (max 10 MB).
                </p>

                <form
                    wire:submit="{{ $isResubmitting ? 'reSubmitGradeSlip' : 'submitGradeSlip' }}"
                    class="mt-4 space-y-4"
                >
                    {{-- GWA input --}}
                    <flux:input
                        wire:model="gwa"
                        label="General Weighted Average (GWA)"
                        placeholder="e.g. 1.75"
                        type="number"
                        required
                        min="1.00"
                        max="5.00"
                        step="0.01"
                        inputmode="decimal"
                    />
                    @error('gwa')
                        <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror

                    {{-- File picker --}}
                    <flux:input
                        wire:model="file"
                        type="file"
                        required
                        label="Grade Slip File"
                        accept=".pdf,.jpg,.jpeg,.png"
                    />
                    @error('file')
                        <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror

                    {{-- Submit button --}}
                    <div class="flex justify-end">
                        <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="submitGradeSlip,reSubmitGradeSlip,file" icon="document-arrow-up">
                            <span wire:loading.remove wire:target="submitGradeSlip,reSubmitGradeSlip">{{ $isResubmitting ? 'Resubmit' : 'Submit' }}</span>
                            <span wire:loading wire:target="submitGradeSlip,reSubmitGradeSlip">Submitting…</span>
                        </flux:button>
                    </div>
                </form>
            </flux:card>
        </div>
    @endif
</div>
