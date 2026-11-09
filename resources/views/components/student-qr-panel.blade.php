@props(['qrSvg', 'student'])

<section data-student-action="qr" aria-labelledby="student-qr-title">
    <flux:card class="dash-card">
        <div class="grid gap-5 md:grid-cols-[216px_minmax(0,1fr)] md:items-center md:gap-6">
            <div class="mx-auto w-full max-w-[216px] rounded-xl border border-slate-200 bg-white p-3">
                <div
                    class="aspect-square w-full [&_svg]:block [&_svg]:h-full [&_svg]:w-full"
                    role="img"
                    aria-label="Attendance QR code for {{ $student?->name }}"
                >
                    {!! $qrSvg !!}
                </div>
            </div>

            <div class="min-w-0">
                <div class="flex items-start gap-3">
                    <flux:icon.qr-code class="mt-1 size-5 shrink-0 text-[var(--admin-link)]" />
                    <div>
                        <flux:heading id="student-qr-title" level="2" size="lg" class="dash-card-title">My attendance QR</flux:heading>
                        <flux:subheading size="sm" class="admin-user-meta">Show this code at the attendance scanner.</flux:subheading>
                    </div>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] px-3 py-2.5">
                        <p class="text-xs font-medium text-[var(--admin-text-muted)]">Student ID</p>
                        <p class="mt-1 truncate font-mono text-sm font-semibold tracking-wide text-[var(--admin-text)]">{{ $student?->user_code ?: 'USR-UNKNOWN' }}</p>
                    </div>
                    <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] px-3 py-2.5">
                        <p class="text-xs font-medium text-[var(--admin-text-muted)]">Student</p>
                        <p class="mt-1 truncate text-sm font-semibold text-[var(--admin-text)]">{{ $student?->name }}</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <flux:button
                        variant="primary"
                        :href="route('users.qr.download', $student)"
                    >
                        Download QR (SVG)
                    </flux:button>
                    <flux:button
                        :href="route('users.qr.show', ['user' => $student, 'print' => 1])"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Print full-size QR
                    </flux:button>
                </div>
            </div>
        </div>
    </flux:card>
</section>
