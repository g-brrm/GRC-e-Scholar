<div class="admin-page">
    <div class="admin-header">
        <div>
            <flux:heading>Scholarship Vouchers</flux:heading>
            <flux:subheading>Track issued voucher status without exposing private storage or changing the approval workflow.</flux:subheading>
        </div>
        <flux:button :href="route('admin.queues.renewal-approvals')" wire:navigate variant="outline" icon="arrow-left">
            Renewal Approvals
        </flux:button>
    </div>

    <flux:separator class="mb-2" />

    <section class="admin-card admin-card-pad border-white/10">
        <div class="admin-filters-label">Filters</div>
        <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
            <div class="grid flex-1 gap-3 md:grid-cols-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Search student name or code..." size="sm" class="w-full" />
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
            </div>
            <flux:button type="button" wire:click="clearFilters" size="sm" variant="outline" icon="x-mark">Clear Filters</flux:button>
        </div>
    </section>

    <div class="admin-card admin-table-panel">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table id="scholarship-vouchers-table" class="min-w-[760px] sm:min-w-0">
                <flux:table.columns>
                    <flux:table.column>Student</flux:table.column>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Voucher</flux:table.column>
                    <flux:table.column>Issued</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Action</flux:table.column>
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
                            <flux:table.cell>
                                <flux:button :href="route('admin.renewal-requests')" wire:navigate size="xs" variant="outline">Open Renewal</flux:button>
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
