<div class="admin-page min-w-0">
    <div class="hidden items-center gap-2 text-sm text-zinc-400 lg:flex">
        <span>Student</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">My Vouchers</span>
    </div>

    <header class="hidden lg:block">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">My Renewal Vouchers</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Present the QR code on your phone. No printed voucher is needed.</p>
    </header>

    <section class="space-y-4" aria-label="Renewal voucher history">
        @forelse ($vouchers as $voucher)
            @php
                $status = $voucher->effectiveStatus();
                $statusTone = match ($status) {
                    'issued' => 'emerald',
                    'redeemed' => 'blue',
                    'expired', 'void' => 'zinc',
                    default => 'amber',
                };
            @endphp
            <flux:card wire:key="student-voucher-{{ $voucher->id }}" class="grid min-w-0 gap-5 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                <div class="min-w-0 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $voucher->renewalRequest?->academicTerm?->label ?? 'Scholarship renewal' }}</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Issued {{ $voucher->issued_at?->setTimezone('Asia/Manila')->format('M d, Y') ?? '—' }} · Issue {{ $voucher->issue_number }}</p>
                        </div>
                        <flux:badge color="{{ $statusTone }}" size="sm">{{ str($status)->replace('_', ' ')->title() }}</flux:badge>
                    </div>

                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-zinc-500 dark:text-zinc-400">Voucher reference</dt>
                            <dd class="mt-1 font-mono font-semibold tracking-wide text-zinc-900 dark:text-zinc-100">{{ $voucher->code_reference }}</dd>
                        </div>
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
                        @if ($voucher->status === 'void' && $voucher->void_reason)
                            <div class="sm:col-span-2">
                                <dt class="text-zinc-500 dark:text-zinc-400">Voided</dt>
                                <dd class="mt-1 text-rose-700 dark:text-rose-300">{{ $voucher->void_reason }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($status === 'issued')
                        <p class="text-sm text-emerald-700 dark:text-emerald-300">Present this QR code at the Scholarship / Accounting Office.</p>
                    @elseif ($status === 'expired')
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">This voucher has expired. Contact the Scholarship Office if you need help.</p>
                    @elseif ($status === 'redeemed')
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">This voucher has already been redeemed.</p>
                    @elseif ($status === 'void')
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">This voucher is void and cannot be used.</p>
                    @endif
                </div>

                @if ($status === 'issued' && isset($qrCodes[$voucher->id]))
                    <div data-voucher-qr class="mx-auto flex w-full max-w-56 flex-col items-center gap-2 rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700">
                        <div class="aspect-square w-full [&_svg]:block [&_svg]:h-full [&_svg]:w-full" role="img" aria-label="Voucher QR code">
                            {!! $qrCodes[$voucher->id] !!}
                        </div>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">Show this code on your phone</span>
                    </div>
                @endif
            </flux:card>
        @empty
            <flux:card class="p-0">
                <x-attendance-empty-state icon="ticket" title="No approved renewal voucher yet." description="Your voucher will appear here after your renewal request is approved." />
            </flux:card>
        @endforelse
    </section>
</div>
