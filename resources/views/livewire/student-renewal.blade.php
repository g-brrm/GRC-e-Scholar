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
        @if ($renewalScheduleWindow)
            @php
                $scheduleIsUpcoming = $renewalScheduleWindow->is_active && $renewalScheduleWindow->opens_at->isFuture();
                $scheduleIsOpen = $renewalScheduleWindow->is_active && $renewalScheduleWindow->opens_at->isPast() && $renewalScheduleWindow->closes_at->isFuture();
            @endphp
            <flux:card class="border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Renewal Schedule</h2>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                            {{ $renewalScheduleWindow->opens_at->setTimezone('Asia/Manila')->format('M d, Y h:i A') }} – {{ $renewalScheduleWindow->closes_at->setTimezone('Asia/Manila')->format('M d, Y h:i A') }}
                        </p>
                    </div>
                    <flux:badge color="{{ $scheduleIsOpen ? 'emerald' : ($scheduleIsUpcoming ? 'blue' : 'zinc') }}" size="sm">
                        {{ $scheduleIsOpen ? 'Open' : ($scheduleIsUpcoming ? 'Upcoming' : 'Closed') }}
                    </flux:badge>
                </div>
            </flux:card>
        @else
            <flux:card class="p-5">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">No Renewal Schedule Posted</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">The Scholarship Office has not published a renewal period for this term yet.</p>
            </flux:card>
        @endif

        @if ($existingRequest?->status === 'reversed')
            @php
                $reversal = $existingRequest->overrideDecisions->sortByDesc('id')->firstWhere('decision_type', 'renewal_approval_reversed');
            @endphp
            <flux:card class="border-rose-500/30 bg-rose-500/5 p-6 dark:border-rose-400/20 dark:bg-rose-400/5">
                <div class="flex items-start gap-3">
                    <flux:icon.exclamation-triangle class="size-6 shrink-0 text-rose-600 dark:text-rose-400" />
                    <div>
                        <h3 class="text-base font-bold text-rose-800 dark:text-rose-200">Renewal Approval Reversed</h3>
                        <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $reversal?->reason ?? 'The Scholarship Office reversed this renewal.' }}</p>
                    </div>
                </div>
            </flux:card>
        @elseif ($existingRequest?->isApproved())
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
                    <div class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Application Window</div>
                    <div class="mt-1 text-sm font-semibold text-zinc-900 dark:text-white">
                        @if ($existingRequest->renewalWindow)
                            {{ $existingRequest->renewalWindow->opens_at->setTimezone('Asia/Manila')->format('M d, Y') }} – {{ $existingRequest->renewalWindow->closes_at->setTimezone('Asia/Manila')->format('M d, Y') }}
                        @else
                            N/A
                        @endif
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
            @php
                $canManageDocuments = $existingRequest->status === 'draft';
            @endphp
            <flux:card @class([
                'p-6',
                'border-rose-500/30 bg-rose-500/5 dark:border-rose-400/20 dark:bg-rose-400/5' => $existingRequest->status === 'rejected',
                'border-blue-500/30 bg-blue-500/5 dark:border-blue-400/20 dark:bg-blue-400/5' => $existingRequest->status !== 'rejected',
            ])>
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        @if ($existingRequest->status === 'rejected')
                            <flux:icon.exclamation-triangle class="size-6 text-rose-600 dark:text-rose-400" />
                        @else
                            <flux:icon.document-text class="size-6 text-blue-600 dark:text-blue-400" />
                        @endif
                        <div>
                            <h3 @class([
                                'text-base font-bold',
                                'text-rose-800 dark:text-rose-200' => $existingRequest->status === 'rejected',
                                'text-blue-800 dark:text-blue-200' => $existingRequest->status !== 'rejected',
                            ])>
                                @if ($existingRequest->status === 'draft')
                                    Renewal Application Draft
                                @elseif ($existingRequest->status === 'rejected')
                                    Renewal Request Rejected
                                @else
                                    Renewal Request Submitted
                                @endif
                            </h3>
                            <p @class([
                                'mt-1 text-sm',
                                'text-rose-700 dark:text-rose-300' => $existingRequest->status === 'rejected',
                                'text-blue-700 dark:text-blue-300' => $existingRequest->status !== 'rejected',
                            ])>
                                @if ($existingRequest->status === 'draft')
                                    Next step: upload any missing documents below, then click Submit for review.
                                @elseif ($existingRequest->status === 'rejected')
                                    This request was rejected. Coordinate with the Scholarship Office for reopening.
                                @elseif ($existingRequest->renewalDocuments->contains('status', 'rejected'))
                                    Action required: replace the rejected document highlighted below.
                                @else
                                    Your request is currently {{ strtolower($existingRequest->statusLabel()) }}.
                                @endif
                                @if ($existingRequest->reviewed_at)
                                    Last reviewed {{ \Carbon\Carbon::parse($existingRequest->reviewed_at)->format('M d, Y') }}.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </flux:card>

            @if (! empty($renewalProgress))
                @php
                    $renewalSteps = [
                        'submitted' => 'Submitted',
                        'documents_verified' => 'Documents Verified',
                        'approved' => 'Approved',
                        'voucher_issued' => 'Voucher Issued',
                    ];
                @endphp
                <flux:card class="p-4">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Status tracker</h4>
                    <ol class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($renewalSteps as $stepKey => $stepLabel)
                            <li class="flex items-center gap-2 text-sm">
                                <span @class([
                                    'inline-flex size-5 shrink-0 items-center justify-center rounded-full border text-xs',
                                    'border-emerald-600 bg-emerald-600 text-white' => $renewalProgress[$stepKey] ?? false,
                                    'border-zinc-300 text-zinc-500 dark:border-zinc-600 dark:text-zinc-400' => ! ($renewalProgress[$stepKey] ?? false),
                                ])>
                                    @if ($renewalProgress[$stepKey] ?? false)
                                        <flux:icon.check class="size-3" />
                                    @else
                                        {{ $loop->iteration }}
                                    @endif
                                </span>
                                <span @class([
                                    'text-xs font-medium',
                                    'text-zinc-900 dark:text-zinc-100' => $renewalProgress[$stepKey] ?? false,
                                    'text-zinc-500 dark:text-zinc-400' => ! ($renewalProgress[$stepKey] ?? false),
                                ])>{{ $stepLabel }}</span>
                            </li>
                        @endforeach
                    </ol>
                </flux:card>
            @endif
            <flux:card class="mt-4 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Renewal documents</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Review the attached Old COR and Gradeslip. Previously verified files are reused when available.</p>
                    </div>
                    @if ($existingRequest->status === 'draft')
                        <flux:button variant="primary" wire:click="submitRenewal" wire:loading.attr="disabled" wire:target="submitRenewal" icon="paper-airplane">
                            <span wire:loading.remove wire:target="submitRenewal">Submit for review</span>
                            <span wire:loading wire:target="submitRenewal">Submitting…</span>
                        </flux:button>
                    @endif
                </div>

                @if ($existingRequest->status === 'rejected' && $existingRequest->notes)
                    <div class="mt-4 rounded-lg border border-rose-500/20 bg-rose-500/5 p-3 text-sm text-rose-700 dark:text-rose-300">
                        <span class="font-semibold">Reason:</span> {{ $existingRequest->notes }}
                    </div>
                @endif

                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ([
                        'old_cor' => ['label' => 'Old COR', 'property' => 'oldCorFile'],
                        'gradeslip' => ['label' => 'Gradeslip', 'property' => 'gradeslipFile'],
                    ] as $type => $document)
                        @php
                            $uploadedDocument = $existingRequest->renewalDocuments->firstWhere('type', $type);
                            $isReusedGradeSlip = $type === 'gradeslip' && $uploadedDocument === null && $reusedVerifiedGradeSlip !== null;
                            $isVerifiedDoc = $uploadedDocument?->status === 'verified' || $isReusedGradeSlip;
                            $isRejectedDoc = $uploadedDocument?->status === 'rejected';
                            $canUploadDocument = $canManageDocuments && ($uploadedDocument === null || $isRejectedDoc);
                        @endphp
                        <div @class([
                            'rounded-xl border p-4',
                            'border-emerald-500/40 bg-emerald-500/5 dark:border-emerald-500/30' => $isVerifiedDoc,
                            'border-rose-500/40 bg-rose-500/5 dark:border-rose-500/30' => $isRejectedDoc,
                            'border-zinc-200 dark:border-zinc-700' => ! $isVerifiedDoc && ! $isRejectedDoc,
                        ])>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $document['label'] }}</span>
                                <span @class([
                                    'text-xs font-semibold uppercase tracking-wide',
                                    'text-emerald-600 dark:text-emerald-400' => $isVerifiedDoc,
                                    'text-rose-600 dark:text-rose-400' => $isRejectedDoc,
                                    'text-amber-600 dark:text-amber-400' => $uploadedDocument?->status === 'pending',
                                    'text-zinc-500 dark:text-zinc-400' => $uploadedDocument === null && ! $isReusedGradeSlip,
                                ])>
                                    @if ($isReusedGradeSlip)
                                        Verified (Reused)
                                    @elseif ($uploadedDocument)
                                        {{ str($uploadedDocument->status)->replace('_', ' ')->title() }}
                                    @else
                                        Missing
                                    @endif
                                </span>
                            </div>

                            @if ($isVerifiedDoc)
                                <p class="mt-3 text-xs text-emerald-700 dark:text-emerald-300">
                                    @if ($isReusedGradeSlip)
                                        Your verified Grade Slip (GWA {{ number_format((float) $reusedVerifiedGradeSlip->gwa, 2) }}) is reused automatically — no re-upload needed.
                                    @else
                                        Verified ({{ $uploadedDocument->original_name }}). No further upload needed.
                                    @endif
                                </p>
                            @elseif ($canUploadDocument)
                                <input type="file" wire:model="{{ $document['property'] }}" accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-3 block w-full text-sm text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-xs file:font-semibold dark:text-zinc-300 dark:file:bg-zinc-800">
                                @error($document['property']) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                <flux:button class="mt-3" size="sm" :variant="$isRejectedDoc ? 'primary' : 'outline'" wire:click="uploadDocument('{{ $type }}')" wire:loading.attr="disabled" wire:target="uploadDocument,{{ $document['property'] }}">
                                    <span wire:loading.remove wire:target="uploadDocument('{{ $type }}')">{{ $isRejectedDoc ? 'Replace & Resubmit '.$document['label'] : 'Upload '.$document['label'] }}</span>
                                    <span wire:loading wire:target="uploadDocument('{{ $type }}')">Uploading…</span>
                                </flux:button>
                            @elseif ($uploadedDocument)
                                <p class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $uploadedDocument->original_name }}
                                    @if ($uploadedDocument->status === 'pending') · Awaiting document review. @endif
                                </p>
                            @endif

                            @if ($isRejectedDoc && $uploadedDocument->review_notes)
                                <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $uploadedDocument->review_notes }}</p>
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
            <flux:card class="border-teal-500/30 bg-teal-500/5 p-6 dark:border-teal-400/20 dark:bg-teal-400/5">
                <div class="flex items-center gap-3">
                    <flux:icon.sparkles class="size-6 text-teal-600 dark:text-teal-400" />
                    <div>
                        <h3 class="text-base font-bold text-teal-800 dark:text-teal-200">Renewal applications are open</h3>
                        <p class="mt-1 text-sm text-teal-600 dark:text-teal-300">Start your application now, then upload the required documents and complete the checklist before submitting it for review.</p>
                    </div>
                </div>
                <div class="mt-4">
                    <flux:button variant="primary" wire:click="startRenewal" icon="paper-airplane" wire:loading.attr="disabled" wire:target="startRenewal">
                        Apply for Renewal
                    </flux:button>
                </div>
                @error('renewalWindow')
                    <p class="mt-3 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
                @error('eligibility') <p class="mt-3 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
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
