<div class="admin-page min-w-0 space-y-6">
    <x-admin-module-header
        title="Cell Leader Requests"
        icon="user-plus"
        description="Review cell leaders submitted by partner church pastors before activating their accounts."
    />

    @if ($flashMessage)
        <flux:callout variant="success" icon="check-circle">
            {{ $flashMessage }}
        </flux:callout>
    @endif

    @if ($revealedPassword)
        <flux:callout variant="warning" icon="key">
            <div class="space-y-1 text-sm">
                <div class="font-semibold">Temporary password for {{ $revealedName }} (shown once)</div>
                <div class="text-xs">
                    Email: <span class="font-mono">{{ $revealedEmail }}</span> · Password: <span class="font-mono font-bold">{{ $revealedPassword }}</span>
                </div>
                <div class="pt-1">
                    <flux:button type="button" variant="ghost" size="xs" wire:click="clearRevealedCredentials">Dismiss</flux:button>
                </div>
            </div>
        </flux:callout>
    @endif

    @error('review')
        <flux:callout variant="danger" icon="exclamation-triangle">
            {{ $message }}
        </flux:callout>
    @enderror

    @if ($returningId !== null)
        <section class="admin-card admin-card-pad space-y-3 border-red-300 dark:border-red-900/60">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Return Request to Pastor</h2>
            <flux:textarea
                wire:model="returnRemark"
                label="Reason / what to fix"
                placeholder="Example: Email address appears misspelled. Please verify and resubmit."
                rows="3"
            />
            <flux:error name="returnRemark" />
            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" size="sm" wire:click="closeReturn">Cancel</flux:button>
                <flux:button type="button" variant="danger" size="sm" wire:click="confirmReturn">Return with Remark</flux:button>
            </div>
        </section>
    @endif

    <section class="admin-card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800">
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Submitted Requests</h2>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                    {{ $pendingCount }} pending
                </span>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    type="search"
                    size="sm"
                    placeholder="Search name, email, church..."
                />
                <select
                    wire:model.live="statusFilter"
                    class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                    <option value="pending_review">Waiting Approval</option>
                    <option value="approved">Approved</option>
                    <option value="returned">Returned</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="all">All Statuses</option>
                </select>
            </div>
        </div>

        <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
            @forelse ($requests as $item)
                @php
                    $statusClasses = match ($item->status) {
                        'approved' => 'text-emerald-600 dark:text-emerald-400',
                        'returned' => 'text-red-600 dark:text-red-400',
                        'cancelled' => 'text-zinc-500 dark:text-zinc-400',
                        default => 'text-amber-600 dark:text-amber-400',
                    };
                @endphp
                <div wire:key="review-leader-{{ $item->id }}" class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $item->full_name }}</span>
                            @if ($item->caregroup_name)
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">· {{ $item->caregroup_name }}</span>
                            @endif
                        </div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $item->email }}@if ($item->contact_no) · {{ $item->contact_no }}@endif
                        </div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                            Submitted by {{ $item->submitter?->name ?? 'Unknown' }}@if ($item->church) · {{ $item->church }}@endif
                        </div>
                        @if ($item->status === 'returned' && filled($item->review_remark))
                            <div class="text-xs text-red-600 dark:text-red-400">Remark: {{ $item->review_remark }}</div>
                        @endif
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        @if ($item->status === 'pending_review')
                            <flux:button type="button" variant="ghost" size="xs" wire:click="startReturn({{ $item->id }})">
                                Return
                            </flux:button>
                            <flux:button
                                type="button"
                                variant="primary"
                                size="xs"
                                wire:click="approve({{ $item->id }})"
                                wire:loading.attr="disabled"
                                wire:target="approve({{ $item->id }})"
                            >
                                Approve &amp; Create Account
                            </flux:button>
                        @else
                            <span class="text-xs font-semibold {{ $statusClasses }}">{{ $item->statusLabel() }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-xs text-zinc-500 dark:text-zinc-400">
                    No cell leader requests match this filter.
                </div>
            @endforelse
        </div>

        @if ($requests->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $requests->links() }}
            </div>
        @endif
    </section>
</div>
