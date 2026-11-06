<div class="admin-page" data-caregroup-records-workspace>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="m7 4 6 6-6 6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Caregroup Attendance Records</span>
    </div>

    <div>
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Caregroup Attendance Records</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
            {{ $currentTerm?->label ?? 'No active term' }}
        </p>
    </div>

    <section
        aria-labelledby="caregroup-attendance-workspace-title"
        class="flex min-h-[420px] items-center justify-center rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-16 dark:border-zinc-700 dark:bg-zinc-900"
    >
        <div class="max-w-md text-center">
            <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-sky-500/10 text-sky-600 dark:text-sky-400">
                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25A2.25 2.25 0 0 1 18.75 21H5.25A2.25 2.25 0 0 1 3 18.75Zm0-7.5h18" />
                </svg>
            </div>
            <h2 id="caregroup-attendance-workspace-title" class="mt-5 text-lg font-semibold text-zinc-900 dark:text-zinc-100">
                Caregroup attendance workspace
            </h2>
            <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                This page is ready for the new caregroup attendance design.
            </p>
        </div>
    </section>
</div>
