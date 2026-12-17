<div class="admin-page">
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Student</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">My Vouchers</span>
    </div>

    <header>
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">My Renewal Vouchers</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Vouchers appear here only after a renewal request is approved.</p>
    </header>

    <section class="space-y-4" aria-label="Approved renewal vouchers">
        @forelse ($vouchers as $voucher)
            @php
                $status = $voucher->status === 'issued' && $voucher->expires_at?->isPast()
                    ? 'expired'
                    : $voucher->status;
                $statusTone = match ($status) {
                    'issued' => 'emerald',
                    'redeemed' => 'blue',
                    'expired', 'void' => 'zinc',
                    default => 'amber',
                };
            @endphp
            <flux:card wire:key="student-voucher-{{ $voucher->id }}" class="space-y-4 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-zinc-200 text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                            <flux:icon.ticket class="size-5" />
                        </span>
                        <div>
                            <h2 class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $voucher->renewalRequest?->academicTerm?->label ?? 'Scholarship renewal' }}</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Issued {{ $voucher->issued_at?->setTimezone('Asia/Manila')->format('M d, Y') ?? '—' }}</p>
                        </div>
                    </div>
                    <flux:badge color="{{ $statusTone }}" size="sm">{{ str($status)->replace('_', ' ')->title() }}</flux:badge>
                </div>

                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/60">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Unique voucher code</p>
                        <flux:button
                            type="button"
                            size="xs"
                            variant="outline"
                            icon="clipboard-document"
                            x-on:click="navigator.clipboard?.writeText({{ Js::from($voucher->code) }}); $dispatch('toast', { message: 'Voucher code copied.', type: 'success' })"
                        >
                            Copy Code
                        </flux:button>
                    </div>
                    <code class="mt-2 block break-all font-mono text-lg font-semibold tracking-wide text-zinc-900 dark:text-white">{{ $voucher->code }}</code>
                    @if ($status === 'issued')
                        <p class="mt-2 text-xs text-emerald-700 dark:text-emerald-300">Present this code at the Scholarship / Accounting Office before it expires.</p>
                    @elseif ($status === 'void' && $voucher->void_reason)
                        <p class="mt-2 text-xs text-rose-600 dark:text-rose-400">Voided: {{ $voucher->void_reason }}</p>
                    @endif
                </div>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-zinc-500 dark:text-zinc-400">Expires</dt>
                        <dd class="mt-1 font-medium text-zinc-900 dark:text-zinc-100">{{ $voucher->expires_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') ?? 'No expiry set' }}</dd>
                    </div>
                    @if ($voucher->redeemed_at)
                        <div>
                            <dt class="text-zinc-500 dark:text-zinc-400">Redeemed</dt>
                            <dd class="mt-1 font-medium text-zinc-900 dark:text-zinc-100">{{ $voucher->redeemed_at->setTimezone('Asia/Manila')->format('M d, Y h:i A') }}</dd>
                        </div>
                    @endif
                </dl>
            </flux:card>
        @empty
            <flux:card class="p-0">
                <x-attendance-empty-state icon="ticket" title="No approved renewal voucher yet." description="Your voucher code will appear here after your renewal request is approved." />
            </flux:card>
        @endforelse
    </section>
</div>
