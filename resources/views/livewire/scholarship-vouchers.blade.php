<div class="admin-page min-w-0">
    <x-admin-module-header
        title="Scholarship Vouchers"
        icon="ticket"
        description="Track issued, redeemed, expired, and voided enrollment vouchers by scholar and academic term."
        management-title="Voucher Registry"
        management-description="Search by student name or voucher code and filter by status or term."
    >
        <x-slot:actions>
            <flux:button type="button" wire:click="clearFilters" size="sm" variant="filled" icon="x-mark">Clear Filters</flux:button>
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
            <label class="sr-only" for="voucher-search">Search student name or voucher code</label>
            <input
                id="voucher-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search student name or code"
                aria-label="Search student name or voucher code"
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
        <div class="w-full overflow-x-auto scrollbar-hide">
            <flux:table id="scholarship-vouchers-table" class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column>Student</flux:table.column>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Voucher</flux:table.column>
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
                                <span class="block truncate font-medium">{{ $voucher->renewalRequest?->user?->name ?? '-' }}</span>
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $voucher->renewalRequest?->user?->user_code ?? '-' }}</span>
                            </flux:table.cell>
                            <flux:table.cell>{{ $voucher->renewalRequest?->academicTerm?->label ?? '-' }}</flux:table.cell>
                            <flux:table.cell><code class="font-mono text-xs font-semibold">{{ $voucher->code }}</code></flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $voucher->issued_at?->format('M d, Y h:i A') ?? '-' }}</flux:table.cell>
                            <flux:table.cell><flux:badge class="grc-tag" size="sm" :color="$statusColor">{{ str($voucher->status)->replace('_', ' ')->title() }}</flux:badge></flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item x-on:click="navigator.clipboard?.writeText({{ Js::from($voucher->code) }})" icon="clipboard-document">Copy Code</flux:menu.item>
                                        @can('renewal.requests.review')
                                            <flux:menu.item :href="route('admin.queues.renewal-approvals')" wire:navigate icon="document-check">Open Renewal Queue</flux:menu.item>
                                        @endcan
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="ticket" title="No vouchers found for the selected filters." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$vouchers" />
    </div>
</div>
