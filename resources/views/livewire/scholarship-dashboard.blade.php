<div class="dash" data-dashboard-shell="scholarship">
    <header class="dash-header">
        <div>
            <flux:heading level="1" size="xl" class="dash-title">Scholarship Dashboard</flux:heading>
            <flux:subheading class="dash-subtitle">Renewal, compliance, and scholarship operations.</flux:subheading>
        </div>

        <span class="dash-freshness"><span class="dash-freshness-dot"></span>Live workspace</span>
    </header>

    <flux:separator variant="subtle" />

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <flux:card class="dash-card !p-5">
            <p class="admin-user-meta">Pending renewals</p>
            <p data-stat="pending-renewals" class="mt-2 text-3xl font-bold text-[var(--admin-text)]">{{ $pendingRenewals }}</p>
        </flux:card>
        <flux:card class="dash-card !p-5">
            <p class="admin-user-meta">Documents to review</p>
            <p data-stat="pending-documents" class="mt-2 text-3xl font-bold text-[var(--admin-text)]">{{ $pendingDocuments }}</p>
        </flux:card>
        <flux:card class="dash-card !p-5">
            <p class="admin-user-meta">Gratis records</p>
            <p data-stat="unverified-gratis" class="mt-2 text-3xl font-bold text-[var(--admin-text)]">{{ $unverifiedGratis }}</p>
        </flux:card>
        <flux:card class="dash-card !p-5">
            <p class="admin-user-meta">Incomplete compliance</p>
            <p data-stat="incomplete-compliance" class="mt-2 text-3xl font-bold text-[var(--admin-text)]">{{ $incompleteCompliance }}</p>
        </flux:card>
    </div>

    <flux:card class="dash-card mt-4 !p-5">
        <flux:heading level="2" size="lg" class="dash-card-title">Scholarship Operations</flux:heading>
        <flux:subheading class="mt-1 admin-user-meta">
            {{ $activeTerm?->label ?? 'No active academic term' }} · Use the workspace to review scholar requirements and renewal requests.
        </flux:subheading>

        <div class="mt-5 grid gap-3 md:grid-cols-2">
            <div class="rounded-xl border border-zinc-200/80 bg-white/60 p-4 dark:border-zinc-800 dark:bg-zinc-950/40">
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Upcoming activities</p>
                <div class="mt-3 space-y-2">
                    @forelse ($upcomingActivities as $activity)
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="truncate text-zinc-700 dark:text-zinc-300">{{ $activity->title }}</span>
                            <span class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $activity->scheduled_date?->format('M d') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">No upcoming fellowship activities.</p>
                    @endforelse
                </div>
            </div>
            <div class="rounded-xl border border-zinc-200/80 bg-white/60 p-4 dark:border-zinc-800 dark:bg-zinc-950/40">
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Review order</p>
                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                    Review documents and records first, then finalize renewal requests with a voucher and control number.
                </p>
            </div>
        </div>
    </flux:card>
</div>
