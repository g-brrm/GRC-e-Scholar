<div>
    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Student</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Renewal</span>
    </div>

    <div class="mt-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Scholarship Renewal</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
    </div>

    <div class="mt-6">
        @if ($existingRequest)
            {{-- Already submitted --}}
            <flux:card class="border-blue-500/30 bg-blue-500/5 p-6 dark:border-blue-400/20 dark:bg-blue-400/5">
                <div class="flex items-center gap-3">
                    <flux:icon.document-text class="size-6 text-blue-600 dark:text-blue-400" />
                    <div>
                        <h3 class="text-base font-bold text-blue-800 dark:text-blue-200">Renewal Request Submitted</h3>
                        <p class="mt-1 text-sm text-blue-600 dark:text-blue-300">
                            Your renewal request is currently
                            <strong>{{ ucfirst($existingRequest->status) }}</strong>.
                            @if ($existingRequest->reviewed_at)
                                Last reviewed {{ \Carbon\Carbon::parse($existingRequest->reviewed_at)->format('M d, Y') }}.
                            @endif
                        </p>
                    </div>
                </div>
            </flux:card>
        @elseif ($isEligible)
            {{-- Eligible --}}
            <flux:card class="border-teal-500/30 bg-teal-500/5 p-6 dark:border-teal-400/20 dark:bg-teal-400/5">
                <div class="flex items-center gap-3">
                    <flux:icon.sparkles class="size-6 text-teal-600 dark:text-teal-400" />
                    <div>
                        <h3 class="text-base font-bold text-teal-800 dark:text-teal-200">You are eligible for renewal!</h3>
                        <p class="mt-1 text-sm text-teal-600 dark:text-teal-300">
                            All requirements have been satisfied. Click below to submit your renewal application.
                        </p>
                    </div>
                </div>
                <div class="mt-4">
                    <flux:button variant="primary" wire:click="submitRenewal">
                        Submit Renewal Application
                    </flux:button>
                </div>
            </flux:card>
        @else
            {{-- Not eligible --}}
            <flux:card class="border-amber-500/30 bg-amber-500/5 p-6 dark:border-amber-400/20 dark:bg-amber-400/5">
                <div class="flex items-center gap-3">
                    <flux:icon.exclamation-triangle class="size-6 text-amber-600 dark:text-amber-400" />
                    <div>
                        <h3 class="text-base font-bold text-amber-800 dark:text-amber-200">Not Yet Eligible</h3>
                        <p class="mt-1 text-sm text-amber-600 dark:text-amber-300">
                            You have not yet satisfied all renewal requirements. Please complete all compliance items on your dashboard first.
                        </p>
                    </div>
                </div>
                <div class="mt-4">
                    <flux:button variant="primary" href="{{ route('student.dashboard') }}" wire:navigate>
                        Back to Dashboard
                    </flux:button>
                </div>
            </flux:card>
        @endif
    </div>
</div>
