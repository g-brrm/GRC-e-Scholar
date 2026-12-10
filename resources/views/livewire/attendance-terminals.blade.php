<div class="admin-page min-w-0">
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Scholarship Operations</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Attendance Terminals</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="qr-code" class="size-5" />
            </div>
            <flux:heading size="xl">Attendance Terminals</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Open an existing attendance terminal. Gratis, Fellowship, and Caregroup attendance stay in their separate records.</flux:text>
    </div>

    <div class="admin-header">
        <div>
            <flux:heading>Terminal Launchers</flux:heading>
            <flux:subheading>Choose the scanning terminal for Gratis duty or Fellowship &amp; Caregroup sessions.</flux:subheading>
        </div>
    </div>

    <flux:separator class="mb-6" />

    <section class="grid w-full grid-cols-1 gap-4 xl:grid-cols-2" aria-label="Attendance terminal choices">
        @canany(['attendance_terminal.manage', 'attendance.terminal.use'])
            <article class="dash-card !p-0 flex h-full flex-col">
                <header class="dash-card-head !items-start">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-300"><flux:icon.qr-code class="size-4" /></span>
                        <div class="min-w-0">
                            <h2 class="dash-card-title">Gratis Attendance Terminal</h2>
                            <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">Use the existing Gratis QR attendance terminal.</p>
                        </div>
                    </div>
                </header>
                <div class="mt-auto p-4">
                    <flux:button size="sm" variant="primary" icon="qr-code" href="{{ route('attendance-terminal') }}" wire:navigate>Open Gratis Terminal</flux:button>
                </div>
            </article>
        @endcanany

        @can('scholarship.attendance.scan')
            <article class="dash-card !p-0 flex h-full flex-col">
                <header class="dash-card-head !items-start">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-300"><flux:icon.user-group class="size-4" /></span>
                        <div class="min-w-0">
                            <h2 class="dash-card-title">Fellowship &amp; Caregroup Attendance Terminal</h2>
                            <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">Use the existing Fellowship and Caregroup scanning interface.</p>
                        </div>
                    </div>
                </header>
                <div class="mt-auto p-4">
                    <flux:button size="sm" variant="primary" icon="user-group" href="{{ route('scholarship.attendance.terminal') }}" wire:navigate>Open Fellowship &amp; Caregroup Terminal</flux:button>
                </div>
            </article>
        @endcan
    </section>
</div>
