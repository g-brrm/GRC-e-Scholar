<div class="admin-page min-w-0">
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Scholarship Operations</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Vouchers</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="ticket" class="size-5" />
            </div>
            <flux:heading size="xl">Scholarship Vouchers</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Track issued, redeemed, expired, and voided enrollment vouchers by scholar and academic term.</flux:text>
    </div>

    <div class="admin-header">
        <div>
            <flux:heading>Voucher Registry</flux:heading>
            <flux:subheading>Search by student name or voucher code and filter by status or term.</flux:subheading>
        </div>
    </div>

    <flux:separator class="mb-6" />

    <section class="grid gap-4 md:grid-cols-2 lg:grid-cols-3" aria-label="Voucher summary">
        @foreach ([
            ['label' => 'Total vouchers', 'value' => $voucherStats['total'], 'icon' => 'ticket', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Issued', 'value' => $voucherStats['issued'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Redeemed', 'value' => $voucherStats['redeemed'], 'icon' => 'sparkles', 'iconClass' => 'bg-sky-500/15 text-sky-600 dark:text-sky-400'],
        ] as $stat)
            <section class="admin-stat" wire:key="voucher-stat-{{ $loop->index }}">
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ number_format($stat['value']) }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </section>
        @endforeach
    </section>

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
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
            <x-filter-dropdown
                model="statusFilter"
                :value="$statusFilter"
                :options="[
                    'all' => 'All Statuses',
                    'issued' => 'Issued',
                    'redeemed' => 'Redeemed',
                    'void' => 'Voided',
                    'expired' => 'Expired',
                ]"
            />
            <x-filter-dropdown model="termFilter" :value="$termFilter" :options="$termOptions" />
            <div class="flex items-center">
                <flux:button type="button" wire:click="clearFilters" size="sm" variant="outline" icon="x-mark">Clear Filters</flux:button>
            </div>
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
                            <flux:table.cell><flux:badge size="sm" :color="$statusColor">{{ str($voucher->status)->replace('_', ' ')->title() }}</flux:badge></flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-0">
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
