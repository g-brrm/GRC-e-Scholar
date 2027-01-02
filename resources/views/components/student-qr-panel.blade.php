@props(['qrSvg', 'student'])

<section data-student-action="qr" aria-labelledby="student-qr-title">
    <flux:card class="dash-card">
        <div class="grid gap-4 md:grid-cols-[216px_minmax(0,1fr)] md:items-center md:gap-6">
            <p class="text-center text-xs font-medium text-zinc-500 dark:text-zinc-400 md:hidden">Present at Attendance Terminal</p>

            <div class="mx-auto w-44 rounded-2xl border border-slate-200 bg-white p-3 md:w-full md:max-w-[216px] md:rounded-xl">
                <div
                    class="aspect-square w-full [&_svg]:block [&_svg]:h-full [&_svg]:w-full"
                    role="img"
                    aria-label="Attendance QR code for {{ $student?->name }}"
                >
                    {!! $qrSvg !!}
                </div>
            </div>

            <div class="min-w-0 text-center md:text-left">
                <div class="md:hidden">
                    <p class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $student?->name }}</p>
                    <p class="mt-0.5 font-mono text-xs text-zinc-500 dark:text-zinc-400">ID: {{ $student?->user_code ?: 'USR-UNKNOWN' }}</p>
                </div>

                <div class="hidden items-start gap-3 md:flex">
                    <flux:icon.qr-code class="mt-1 size-5 shrink-0 text-[var(--admin-link)]" />
                    <div>
                        <flux:heading id="student-qr-title" level="2" size="lg" class="dash-card-title">My attendance QR</flux:heading>
                        <flux:subheading size="sm" class="admin-user-meta">Show this code at the attendance scanner.</flux:subheading>
                    </div>
                </div>

                <div class="mt-5 hidden gap-3 sm:grid-cols-2 md:grid">
                    <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] px-3 py-2.5">
                        <p class="text-xs font-medium text-[var(--admin-text-muted)]">Student ID</p>
                        <p class="mt-1 truncate font-mono text-sm font-semibold tracking-wide text-[var(--admin-text)]">{{ $student?->user_code ?: 'USR-UNKNOWN' }}</p>
                    </div>
                    <div class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] px-3 py-2.5">
                        <p class="text-xs font-medium text-[var(--admin-text-muted)]">Student</p>
                        <p class="mt-1 truncate text-sm font-semibold text-[var(--admin-text)]">{{ $student?->name }}</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 md:flex md:flex-wrap md:items-center">
                    <flux:button
                        variant="primary"
                        :href="route('users.qr.download', $student)"
                        class="w-full justify-center md:w-auto"
                    >
                        Download QR (SVG)
                    </flux:button>
                    <flux:button
                        :href="route('users.qr.show', ['user' => $student, 'print' => 1])"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-full justify-center md:w-auto"
                    >
                        Print full-size QR
                    </flux:button>
                </div>
            </div>
        </div>
    </flux:card>
</section>
