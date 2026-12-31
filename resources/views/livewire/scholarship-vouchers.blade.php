<div class="admin-page min-w-0">
    <x-admin-module-header
        title="Scholarship Vouchers"
        icon="ticket"
        description="Track issued, redeemed, expired, and voided enrollment vouchers by scholar and academic term."
        management-title="Voucher Registry"
        management-description="Search by student name, user code, voucher reference, or full code; filter by status or term."
    >
        <x-slot:actions>
            <x-filter-clear-button variant="filled" wire:click="clearFilters" wire:loading.attr="disabled" wire:target="clearFilters" />
            <flux:button type="button" wire:click="exportSelected" size="sm" variant="filled" icon="arrow-down-tray" wire:loading.attr="disabled" wire:target="exportSelected">
                <span wire:loading.remove wire:target="exportSelected">Export CSV</span>
                <span wire:loading wire:target="exportSelected">Exporting…</span>
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    <x-admin-stat-strip
        label="Voucher summary"
        key-prefix="voucher-stat"
        :stats="[
            ['label' => 'Total vouchers', 'value' => $voucherStats['total'], 'icon' => 'ticket', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Issued', 'value' => $voucherStats['issued'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Redeemed', 'value' => $voucherStats['redeemed'], 'icon' => 'sparkles', 'iconClass' => 'bg-sky-500/15 text-sky-600 dark:text-sky-400'],
        ]"
    />

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Voucher filters">
        <div class="admin-filters-label">Filters</div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="sr-only" for="voucher-search">Search student name, user code, voucher reference, or full code</label>
            <input
                id="voucher-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name, user code, reference, or code"
                aria-label="Search student name, user code, voucher reference, or full code"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
            >
            <select
                wire:model.live="statusFilter"
                aria-label="Filter vouchers by status"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="all">All Statuses</option>
                <option value="issued">Issued</option>
                <option value="redeemed">Redeemed</option>
                <option value="void">Voided</option>
                <option value="expired">Expired</option>
            </select>
            <select
                wire:model.live="termFilter"
                aria-label="Filter vouchers by term"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                @foreach ($termOptions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select vouchers on this page">
                    Select page
                </label>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedVoucherIds) }} selected</span>
                @if ($selectPage && count($selectedVoucherIds) > 0 && $bulkSelectionMode !== 'filtered')
                    <flux:button type="button" size="xs" variant="ghost" wire:click="selectAllFiltered" wire:loading.attr="disabled" wire:target="selectAllFiltered">Select all matching</flux:button>
                @endif
                @if ($selectedVoucherIds !== [])
                    <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearSelection" wire:loading.attr="disabled" wire:target="clearSelection">Clear Selection</flux:button>
                @endif
            </div>
            <x-bulk-action-menu
                :selected-count="count($selectedVoucherIds)"
                selected-label="vouchers"
                deselect-action="clearSelection"
                single-selection-message="Select at least one more voucher to open bulk actions."
            >
                <flux:menu.item as="button" type="button" icon="arrow-down-tray" class="w-full cursor-pointer" wire:click="exportSelected" wire:loading.attr="disabled" wire:target="exportSelected">Export selected</flux:menu.item>
                @if (auth()->user()?->hasEffectivePermission('vouchers.manage') && $this->selectedHasIssued())
                    <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="confirmBulkRedeem">Mark as redeemed</flux:menu.item>
                @endif
                @if (auth()->user()?->canManageVoucherLifecycle() && $this->selectedHasIssued())
                    <flux:menu.item as="button" type="button" icon="no-symbol" class="w-full cursor-pointer text-rose-600" wire:click="confirmBulkVoid">Void selected</flux:menu.item>
                @endif
            </x-bulk-action-menu>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="w-full overflow-x-auto scrollbar-hide">
            <flux:table id="scholarship-vouchers-table" class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column class="w-10"></flux:table.column>
                    <flux:table.column>Student</flux:table.column>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Voucher reference</flux:table.column>
                    <flux:table.column>Issued</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column class="text-right">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($vouchers as $voucher)
                        @php
                            $statusColor = match ($voucher->status) {
                                'issued' => 'emerald',
                                'redeemed' => 'sky',
                                'expired', 'void' => 'rose',
                                default => 'zinc',
                            };
                        @endphp
                        <flux:table.row wire:key="scholarship-voucher-{{ $voucher->id }}">
                            <flux:table.cell>
                                <input
                                    type="checkbox"
                                    value="{{ $voucher->id }}"
                                    wire:model.live="selectedVoucherIds"
                                    aria-label="Select voucher reference {{ $voucher->code_reference }}"
                                    class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950"
                                >
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="block truncate font-medium">{{ $voucher->renewalRequest?->user?->name ?? '-' }}</span>
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $voucher->renewalRequest?->user?->user_code ?? '-' }}</span>
                            </flux:table.cell>
                            <flux:table.cell>{{ $voucher->renewalRequest?->academicTerm?->label ?? '-' }}</flux:table.cell>
                            <flux:table.cell><code class="font-mono text-xs font-semibold">{{ $voucher->code_reference }}</code><span class="ml-2 text-xs text-zinc-500 dark:text-zinc-400">Issue {{ $voucher->issue_number }}</span></flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $voucher->issued_at?->format('M d, Y h:i A') ?? '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="inline-flex flex-wrap items-center gap-1.5">
                                    <flux:badge class="grc-tag" size="sm" :color="$statusColor">{{ str($voucher->status)->replace('_', ' ')->title() }}</flux:badge>
                                    @if ($voucher->status === 'issued')
                                        <x-review.days-waiting-badge :since="$voucher->issued_at" :threshold="14" />
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        @if ($voucher->status === 'issued' && auth()->user()?->hasEffectivePermission('vouchers.manage'))
                                            <flux:menu.item wire:click="confirmSingleRedeem({{ $voucher->id }})" icon="check-circle">Mark Redeemed</flux:menu.item>
                                        @endif
                                        @if ($voucher->status === 'issued' && auth()->user()?->canManageVoucherLifecycle())
                                            <flux:menu.item wire:click="confirmSingleVoid({{ $voucher->id }})" icon="no-symbol" variant="danger">Void Voucher</flux:menu.item>
                                        @endif
                                        @if ($voucher->status === 'void' && ! $voucher->has_replacement && $voucher->renewalRequest?->status === 'approved' && auth()->user()?->canManageVoucherLifecycle())
                                            <flux:menu.item wire:click="prepareReissue({{ $voucher->id }})" icon="arrow-path">Reissue Voucher</flux:menu.item>
                                        @endif
                                        @can('renewal.requests.review')
                                            <flux:menu.item :href="route('admin.queues.renewal-approvals')" wire:navigate icon="document-check">Open Renewal Queue</flux:menu.item>
                                        @endcan
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-0">
                                <x-attendance-empty-state icon="ticket" title="No vouchers found for the selected filters." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$vouchers" />
    </div>

    <x-confirm-modal
        :show="$showBulkVoidModal"
        title="Void selected vouchers?"
        :confirm-label="'Void '.count($selectedVoucherIds).' voucher(s)'"
        confirm-action="proceedBulkVoid"
        cancel-action="cancelBulkVoid"
        variant="danger"
    >
        <p>Only selected vouchers that are still issued will be voided.</p>
        <x-review.reject-reason-presets
            class="mt-3"
            :presets="\App\Support\ReviewPresets::forWorkflow('voucher')"
            model="bulkVoidReason"
            label="Reason"
            maxlength="255"
            required
        />
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showRedeemModal"
        title="Mark Voucher(s) as Redeemed"
        confirm-label="Mark Redeemed"
        confirm-action="proceedRedeem"
        cancel-action="cancelRedeem"
        variant="primary"
    >
        Mark <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedVoucherIds) }}</strong> selected issued voucher(s) as redeemed?
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showReissueModal"
        title="Reissue this voucher?"
        confirm-label="Issue new voucher"
        confirm-action="proceedReissue"
        cancel-action="cancelReissue"
    >
        The previous voucher will remain void in the issue history. A new code and reference will be created.
        <flux:textarea class="mt-3" wire:model="reissueReason" label="Reason" rows="3" maxlength="1000" required />
        <flux:error name="reissue" />
        <div wire:loading wire:target="proceedReissue" class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">Issuing replacement voucher…</div>
    </x-confirm-modal>
</div>
