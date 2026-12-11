<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
        approvalAction: $wire.entangle('approvalAction'),
    }"
    class="{{ $embedded ? 'space-y-4' : 'admin-page' }}"
>
    @unless ($embedded)
    {{-- Page Header --}}
    <div class="admin-header">
        <div>
            <flux:heading>Renewal Request Records</flux:heading>
            <flux:subheading>Review and process student renewal applications.</flux:subheading>
        </div>
    </div>

    <flux:separator class="mb-2" />
    @endunless

    <section class="admin-card admin-card-pad border-white/10">
        <div class="admin-filters-label">Filters</div>
        <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
            <div class="grid flex-1 gap-3 md:grid-cols-3">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    label="Search applications by student name or ID"
                    placeholder="Search student name or code..."
                    size="sm"
                    class="w-full"
                />
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    :options="[
                        'all' => 'All Statuses',
                        'submitted' => 'Submitted',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]"
                />
                <x-filter-dropdown
                    model="termFilter"
                    :value="$termFilter"
                    :options="$termOptions"
                />
            </div>

            <flux:button type="button" wire:click="clearFilters" size="sm" variant="outline" icon="x-mark">Clear Filters</flux:button>
        </div>
    </section>

    <div class="admin-card admin-table-panel">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table id="renewal-requests-table" class="min-w-[850px] sm:min-w-0">
                <flux:table.columns>
                    <flux:table.column>Student Name</flux:table.column>
                    <flux:table.column>Student Code</flux:table.column>
                    <flux:table.column>Academic Term</flux:table.column>
                    <flux:table.column>Date Submitted</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($requests as $request)
                        @php
                            $statusColors = [
                                'submitted' => 'amber',
                                'approved' => 'emerald',
                                'rejected' => 'rose',
                                'draft' => 'zinc',
                            ];
                            $statusColor = $statusColors[$request->status] ?? 'zinc';
                        @endphp
                        <flux:table.row wire:key="renewal-request-row-{{ $request->id }}" data-key="{{ $request->id }}">
                            <flux:table.cell data-col="student" class="min-w-0">
                                <span class="block min-w-0 truncate font-medium">{{ $request->user?->name ?? '-' }}</span>
                            </flux:table.cell>
                            <flux:table.cell data-col="student_code">
                                {{ $request->user?->user_code ?? '-' }}
                            </flux:table.cell>
                            <flux:table.cell data-col="term">
                                {{ $request->academicTerm?->label ?? '-' }}
                            </flux:table.cell>
                            <flux:table.cell data-col="submitted" class="whitespace-nowrap">
                                {{ $request->created_at?->format('M d, Y h:i A') ?? '-' }}
                            </flux:table.cell>
                            <flux:table.cell data-col="status">
                                <flux:badge class="grc-tag" size="sm" :color="$statusColor">{{ $request->statusLabel() }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item
                                            wire:click="openReviewModal({{ $request->id }})"
                                            x-on:click="showReviewModal = true"
                                            icon="eye"
                                        >{{ $request->status === 'submitted' ? 'Review' : 'View' }}</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="arrow-path" title="No renewal requests found for the selected filters." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$requests" />
    </div>

    {{-- Review Modal --}}
    <flux:modal name="renewal-request-review" wire:model="showReviewModal" :closable="false" class="grc-modal-shell w-full max-w-[95vw] sm:max-w-3xl">
        @if ($reviewingRequestId)
            @php
                $reviewRequest = \App\Models\RenewalRequest::query()
                    ->with(['user', 'academicTerm'])
                    ->find($reviewingRequestId);
            @endphp

            @if ($reviewRequest)
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">Review Renewal Request</flux:heading>
                        <flux:subheading>
                            Review student compliance and approve or reject this renewal application.
                        </flux:subheading>
                    </div>

                    <div class="grid gap-6 md:grid-cols-2">
                        {{-- Left Column: Student Info + Compliance Checklist --}}
                        <div class="space-y-4">
                            {{-- Student Info --}}
                            <x-detail-card title="Student Information" icon="user" accent="sky">
                                <x-detail-row label="Name" :value="$reviewRequest->user?->name ?? '—'" long />
                                <x-detail-row label="Student Code" :value="$reviewRequest->user?->user_code ?? '—'" />
                                <x-detail-row label="Term" :value="$reviewRequest->academicTerm?->label ?? '—'" long />
                                <x-detail-row label="Submitted" :value="$reviewRequest->created_at?->format('M d, Y h:i A') ?? '—'" long />
                                @if ($reviewRequest->selected_renewal_date)
                                    <x-detail-row label="Preferred Renewal Date" :value="$reviewRequest->selected_renewal_date->format('M d, Y')" />
                                @endif
                            </x-detail-card>

                            {{-- Compliance Checklist --}}
                            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                                <h4 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Compliance Checklist</h4>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Renewal eligibility requirements</p>
                                <ul class="mt-3 space-y-2">
                                    @forelse ($studentComplianceChecklist as $item)
                                        @php
                                            $checkColor = $item['isComplete'] ? 'text-emerald-500' : 'text-rose-500';
                                            $checkIcon = $item['isComplete']
                                                ? '<path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />'
                                                : '<path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />';
                                        @endphp
                                        <li class="flex items-center gap-2 text-sm">
                                            <svg class="h-4 w-4 shrink-0 {{ $checkColor }}" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                {!! $checkIcon !!}
                                            </svg>
                                            <span class="text-zinc-700 dark:text-zinc-200">{{ $item['label'] }}</span>
                                        </li>
                                    @empty
                                        <li class="text-sm text-zinc-500 dark:text-zinc-400">No compliance data available.</li>
                                    @endforelse
                                </ul>
                            </div>

                            @if ($this->canApprove())
                                <section class="rounded-xl border {{ ($reviewReadiness['is_ready'] ?? false) ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-900/60 dark:bg-emerald-950/20' : 'border-amber-200 bg-amber-50 dark:border-amber-900/60 dark:bg-amber-950/20' }} p-4" aria-labelledby="renewal-readiness-title">
                                    <h4 id="renewal-readiness-title" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ ($reviewReadiness['is_ready'] ?? false) ? 'Approval ready' : 'Approval blocked' }}</h4>
                                    @unless ($reviewReadiness['is_ready'] ?? false)
                                        <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-amber-900 dark:text-amber-200">
                                            @forelse ($reviewReadiness['blocking_reasons'] ?? [] as $reason)
                                                <li>{{ $reason }}</li>
                                            @empty
                                                <li>Current evidence does not meet every approval requirement.</li>
                                            @endforelse
                                        </ul>
                                    @endunless
                                    <ul class="mt-3 space-y-2">
                                        @foreach ($reviewRequirementDetails as $requirement)
                                            @php($precision = $requirement['unit'] === 'hours' ? 2 : 0)
                                            <li class="flex flex-wrap justify-between gap-2 text-sm">
                                                <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $requirement['label'] }}</span>
                                                <span class="text-zinc-600 dark:text-zinc-300">{{ number_format((float) $requirement['completed'], $precision) }} / {{ number_format((float) $requirement['required'], $precision) }} {{ $requirement['unit'] }} · {{ str($requirement['status'])->replace('_', ' ')->title() }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endif
                        </div>

                        {{-- Right Column: Actions --}}
                        <div class="space-y-4">
                            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                                <h4 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Action</h4>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Decide on this renewal request</p>

                                @if ($reviewRequest->status !== 'submitted')
                                    {{-- Already reviewed --}}
                                    <div class="mt-3 rounded-lg bg-zinc-50 p-3 text-sm text-zinc-600 dark:bg-zinc-800/50 dark:text-zinc-300">
                                        @if ($reviewRequest->status === 'approved')
                                            <p>This request was already <strong class="text-emerald-600 dark:text-emerald-400">approved</strong>.</p>
                                            @if ($reviewRequest->scholarshipVoucher?->code ?? $reviewRequest->voucher)
                                                <p class="mt-1">Voucher: <code class="font-mono font-semibold">{{ $reviewRequest->scholarshipVoucher?->code ?? $reviewRequest->voucher }}</code></p>
                                            @endif
                                            @if ($reviewRequest->control_number)
                                                <p class="mt-1">Control #: <code class="font-mono font-semibold">{{ $reviewRequest->control_number }}</code></p>
                                            @endif
                                        @elseif ($reviewRequest->status === 'rejected')
                                            <p>This request was <strong class="text-rose-600 dark:text-rose-400">rejected</strong>.</p>
                                            @if ($reviewRequest->notes)
                                                <p class="mt-2 text-xs italic">{{ $reviewRequest->notes }}</p>
                                            @endif
                                        @endif
                                        <p class="mt-1 text-xs text-zinc-400">Reviewed {{ $reviewRequest->reviewed_at?->diffForHumans() ?? '' }}</p>
                                    </div>
                                @else
                                    {{-- Pending review --}}
                                    <div class="mt-3 space-y-3">
                                        {{-- Approve Button --}}
                                        @if ($this->canApprove())
                                            <flux:button
                                                type="button"
                                                variant="primary"
                                                class="w-full justify-center"
                                                :disabled="! ($reviewReadiness['is_ready'] ?? false)"
                                                x-on:click="approvalAction = (approvalAction === 'approve' ? '' : 'approve')"
                                            >Approve</flux:button>
                                        @endif

                                        {{-- Voucher issuance --}}
                                        <div x-show="approvalAction === 'approve'" x-cloak class="space-y-3">
                                            <p class="rounded-lg bg-sky-50 px-3 py-2 text-sm text-sky-700 dark:bg-sky-950/30 dark:text-sky-300">
                                                Approval issues one unique voucher automatically. No voucher number is entered manually.
                                            </p>
                                            <flux:button
                                                type="button"
                                                variant="primary"
                                                class="w-full justify-center"
                                                wire:click="approveRequest"
                                                wire:loading.attr="disabled"
                                            >Confirm Approval</flux:button>
                                        </div>

                                        {{-- Reject Button --}}
                                        <flux:button
                                            type="button"
                                            variant="outline"
                                            class="w-full justify-center"
                                            x-on:click="approvalAction = (approvalAction === 'reject' ? '' : 'reject')"
                                        >Reject</flux:button>

                                        {{-- Reject Fields --}}
                                        <div x-show="approvalAction === 'reject'" x-cloak class="space-y-3">
                                            <div>
                                                <flux:field>
                                                    <flux:label>Reason for Rejection</flux:label>
                                                    <flux:textarea wire:model.defer="notes" rows="3" maxlength="1000" placeholder="Explain why the request is being rejected..." />
                                                    <flux:error name="notes" />
                                                </flux:field>
                                            </div>
                                            <flux:button
                                                type="button"
                                                variant="danger"
                                                class="w-full justify-center"
                                                wire:click="rejectRequest"
                                                wire:loading.attr="disabled"
                                            >Confirm Rejection</flux:button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                                <flux:button variant="filled" type="button" wire:click="closeReviewModal" x-on:click="showReviewModal = false">
                                Close
                            </flux:button>
                        </flux:modal.close>
                    </div>
                </div>
            @endif
        @endif
    </flux:modal>
</div>
