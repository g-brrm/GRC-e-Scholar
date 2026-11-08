<div class="admin-page">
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

    <div class="mt-6 space-y-6">
        @if ($existingRequest?->isApproved())
            {{-- Approved --}}
            <flux:card class="border-emerald-500/30 bg-emerald-500/5 p-6 dark:border-emerald-400/20 dark:bg-emerald-400/5">
                <div class="flex items-center gap-3">
                    <flux:icon.check-circle class="size-6 text-emerald-600 dark:text-emerald-400" />
                    <div>
                        <h3 class="text-base font-bold text-emerald-800 dark:text-emerald-200">Renewal Approved</h3>
                        <p class="mt-1 text-sm text-emerald-600 dark:text-emerald-300">
                            Your renewal request has been approved.
                        </p>
                    </div>
                </div>
            </flux:card>

            {{-- Detail grid --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <flux:card class="p-4">
                    <div class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Selected Renewal Date</div>
                    <div class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">
                        {{ $existingRequest->selected_renewal_date?->format('M d, Y') ?? 'N/A' }}
                    </div>
                </flux:card>
                <flux:card class="p-4">
                    <div class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Voucher</div>
                    <div class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">
                        {{ $existingRequest->scholarshipVoucher?->code ?? $existingRequest->voucher ?? 'N/A' }}
                    </div>
                </flux:card>
                <flux:card class="p-4">
                    <div class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Control Number</div>
                    <div class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">
                        {{ $existingRequest->control_number ?? 'N/A' }}
                    </div>
                </flux:card>
            </div>
        @elseif ($existingRequest)
            {{-- Submitted (not yet approved) --}}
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
            <flux:card class="mt-4 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Renewal documents</h3>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Upload Old COR and Gradeslip files. Staff verification is required before approval.</p>
                    </div>
                    @if ($existingRequest->status === 'draft')
                        <flux:button variant="primary" wire:click="submitRenewal" icon="paper-airplane">Submit for review</flux:button>
                    @endif
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ([
                        'old_cor' => ['label' => 'Old COR', 'property' => 'oldCorFile'],
                        'gradeslip' => ['label' => 'Gradeslip', 'property' => 'gradeslipFile'],
                    ] as $type => $document)
                        @php($uploadedDocument = $existingRequest->renewalDocuments->firstWhere('type', $type))
                        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $document['label'] }}</span>
                                <span class="text-xs font-semibold uppercase tracking-wide {{ $uploadedDocument?->status === 'verified' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $uploadedDocument?->status ?? 'Missing' }}</span>
                            </div>
                            <input type="file" wire:model="{{ $document['property'] }}" accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-3 block w-full text-sm text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-xs file:font-semibold dark:text-zinc-300 dark:file:bg-zinc-800">
                            @error($document['property']) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            @if (in_array($existingRequest->status, ['draft', 'submitted', 'pending_review'], true))
                                <flux:button class="mt-3" size="sm" variant="outline" wire:click="uploadDocument('{{ $type }}')" wire:loading.attr="disabled">Upload {{ $document['label'] }}</flux:button>
                            @endif
                        </div>
                    @endforeach
                </div>
                @error('document') <p class="mt-3 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </flux:card>
            @if (! $isAllComplete)
                <div class="mt-4 space-y-3">
                    <h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Remaining requirements</h4>
                    @foreach ($checklist as $item)
                        <div class="flex items-center justify-between rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                            <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $item['label'] }}</span>
                            <span class="text-xs font-semibold {{ $item['isComplete'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $item['isComplete'] ? 'Complete' : 'Not yet' }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        @elseif ($hasActiveRenewalWindow)
            {{-- Eligible --}}
            <flux:card class="border-teal-500/30 bg-teal-500/5 p-6 dark:border-teal-400/20 dark:bg-teal-400/5">
                <div class="flex items-center gap-3">
                    <flux:icon.sparkles class="size-6 text-teal-600 dark:text-teal-400" />
                    <div>
                        <h3 class="text-base font-bold text-teal-800 dark:text-teal-200">Start your Renewal application</h3>
                        <p class="mt-1 text-sm text-teal-600 dark:text-teal-300">
                            @if ($isAllComplete)
                                All requirements have been satisfied. Select your preferred renewal date below.
                            @else
                                Start a draft now, upload your Old COR and Gradeslip, then submit once the requirements are complete.
                            @endif
                        </p>
                    </div>
                </div>
                <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end">
                    <div class="w-full sm:w-64">
                        <flux:input
                            type="date"
                            required
                            wire:model="selectedRenewalDate"
                            label="Preferred Renewal Date"
                            min="{{ $minDate }}"
                        />
                    </div>
                    <flux:button variant="primary" wire:click="startRenewal" icon="paper-airplane">
                        Start Renewal Application
                    </flux:button>
                </div>
                @error('renewalWindow')
                    <p class="mt-3 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
                @if (! $isAllComplete)
                    <p class="mt-4 text-sm text-teal-700 dark:text-teal-300">Missing requirements remain visible below and are not auto-approved.</p>
                @endif
            </flux:card>
        @elseif ($isAllComplete)
            <flux:card class="border-amber-500/30 bg-amber-500/5 p-6 dark:border-amber-400/20 dark:bg-amber-400/5">
                <div class="flex items-center gap-3">
                    <flux:icon.clock class="size-6 text-amber-600 dark:text-amber-400" />
                    <div>
                        <h3 class="text-base font-bold text-amber-800 dark:text-amber-200">Renewal Window Closed</h3>
                        <p class="mt-1 text-sm text-amber-600 dark:text-amber-300">
                            Your requirements are complete, but renewal applications are not currently open.
                        </p>
                        @error('renewalWindow')
                            <p class="mt-3 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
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
                            You have not yet satisfied all renewal requirements. Complete all items below to proceed.
                        </p>
                    </div>
                </div>
            </flux:card>

            {{-- Compliance checklist --}}
            <div class="space-y-3">
                <h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Compliance Checklist</h4>
                @foreach ($checklist as $item)
                    <flux:card class="flex items-center gap-4 p-4">
                        <div class="flex-shrink-0">
                            @if ($item['isComplete'])
                                <flux:icon.check-circle class="size-5 text-emerald-500" />
                            @else
                                <flux:icon.x-circle class="size-5 text-red-500" />
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $item['label'] }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            @if ($item['isComplete'])
                                <span class="grc-tag inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">Complete</span>
                            @else
                                <span class="grc-tag inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">Not Yet</span>
                            @endif
                        </div>
                        <div class="flex-shrink-0">
                            <flux:button variant="ghost" size="sm" icon="arrow-right" href="{{ route($item['route']) }}" wire:navigate>
                                Go
                            </flux:button>
                        </div>
                    </flux:card>
                @endforeach
            </div>
        @endif
    </div>
</div>
