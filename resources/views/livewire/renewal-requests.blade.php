<div
    x-data="{
        showReviewModal: $wire.entangle('showReviewModal'),
        approvalAction: $wire.entangle('approvalAction'),
    }"
    class="space-y-6"
>
    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Renewal Requests</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Renewal Requests</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Review and process student renewal applications.</p>
        </div>
    </div>

    {{-- Table Card --}}
    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Renewal Applications</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Submitted renewal requests from students.</p>
        </header>

        {{-- Filter Search Row --}}
        <div class="grid gap-3 border-b border-zinc-200 px-5 py-3 md:grid-cols-3 lg:grid-cols-4 dark:border-zinc-800">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search student name or code..."
                class="rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
            >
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

        <div class="border-b border-zinc-200 px-5 py-2 dark:border-zinc-800">
            <button type="button" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800" wire:click="clearFilters">Clear Filters</button>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Student Name</th>
                        <th class="px-4 py-3 text-left">Student Code</th>
                        <th class="px-4 py-3 text-left">Academic Term</th>
                        <th class="px-4 py-3 text-left">Date Submitted</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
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
                        <tr wire:key="renewal-request-row-{{ $request->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $request->user?->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $request->user?->user_code ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $request->academicTerm?->label ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $request->created_at?->format('M d, Y h:i A') ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <flux:badge :color="$statusColor" size="sm">
                                    {{ $request->statusLabel() }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3">
                                @if ($request->status === 'submitted')
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-sky-400"
                                        wire:click="openReviewModal({{ $request->id }})"
                                    >
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Review
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                        wire:click="openReviewModal({{ $request->id }})"
                                    >
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        View
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No renewal requests found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $requests->links() }}
        </div>
    </section>

    {{-- Review Modal --}}
    <flux:modal name="renewal-request-review" :show="$showReviewModal" focusable class="max-w-3xl">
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
                            <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                                <h4 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Student Information</h4>
                                <dl class="mt-2 space-y-1.5 text-sm">
                                    <div class="flex justify-between">
                                        <dt class="text-zinc-500 dark:text-zinc-400">Name</dt>
                                        <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $reviewRequest->user?->name ?? '-' }}</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt class="text-zinc-500 dark:text-zinc-400">Student Code</dt>
                                        <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $reviewRequest->user?->user_code ?? '-' }}</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt class="text-zinc-500 dark:text-zinc-400">Term</dt>
                                        <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $reviewRequest->academicTerm?->label ?? '-' }}</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt class="text-zinc-500 dark:text-zinc-400">Submitted</dt>
                                        <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $reviewRequest->created_at?->format('M d, Y h:i A') ?? '-' }}</dd>
                                    </div>
                                    @if ($reviewRequest->selected_renewal_date)
                                        <div class="flex justify-between">
                                            <dt class="text-zinc-500 dark:text-zinc-400">Preferred Renewal Date</dt>
                                            <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $reviewRequest->selected_renewal_date->format('M d, Y') }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            </div>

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
                                            @if ($reviewRequest->voucher)
                                                <p class="mt-1">Voucher: <code class="font-mono font-semibold">{{ $reviewRequest->voucher }}</code></p>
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
                                            <button
                                                type="button"
                                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
                                                x-on:click="approvalAction = (approvalAction === 'approve' ? '' : 'approve')"
                                            >
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                                </svg>
                                                Approve
                                            </button>
                                        @endif

                                        {{-- Approve Fields --}}
                                        <div x-show="approvalAction === 'approve'" x-cloak class="space-y-3">
                                            <div>
                                                <flux:field>
                                                    <flux:label>Voucher Number</flux:label>
                                                    <flux:input type="text" wire:model.defer="voucher" placeholder="Enter voucher number" />
                                                    <flux:error name="voucher" />
                                                </flux:field>
                                            </div>
                                            <div>
                                                <flux:field>
                                                    <flux:label>Control Number</flux:label>
                                                    <flux:input type="text" wire:model.defer="controlNumber" placeholder="Enter control number" />
                                                    <flux:error name="controlNumber" />
                                                </flux:field>
                                            </div>
                                            <button
                                                type="button"
                                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
                                                wire:click="approveRequest"
                                                wire:loading.attr="disabled"
                                            >
                                                Confirm Approval
                                            </button>
                                        </div>

                                        {{-- Reject Button --}}
                                        <button
                                            type="button"
                                            class="flex w-full items-center justify-center gap-2 rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-700 dark:bg-transparent dark:text-rose-400 dark:hover:bg-rose-950"
                                            x-on:click="approvalAction = (approvalAction === 'reject' ? '' : 'reject')"
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                            </svg>
                                            Reject
                                        </button>

                                        {{-- Reject Fields --}}
                                        <div x-show="approvalAction === 'reject'" x-cloak class="space-y-3">
                                            <div>
                                                <flux:field>
                                                    <flux:label>Reason for Rejection</flux:label>
                                                    <textarea
                                                        wire:model.defer="notes"
                                                        rows="3"
                                                        class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                                        placeholder="Explain why the request is being rejected..."
                                                    ></textarea>
                                                    <flux:error name="notes" />
                                                </flux:field>
                                            </div>
                                            <button
                                                type="button"
                                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-500"
                                                wire:click="rejectRequest"
                                                wire:loading.attr="disabled"
                                            >
                                                Confirm Rejection
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button variant="filled" type="button" wire:click="closeReviewModal">
                                Close
                            </flux:button>
                        </flux:modal.close>
                    </div>
                </div>
            @endif
        @endif
    </flux:modal>
</div>
