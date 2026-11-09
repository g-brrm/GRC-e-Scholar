@php
    $displayTimezone = \App\Support\SystemSettings::string('app.display_timezone', 'Asia/Manila');
    $timezoneLabel = match ($displayTimezone) {
        'Asia/Manila', 'Asia/Singapore' => 'Philippine Standard Time',
        default => $displayTimezone,
    };
@endphp

<div
    x-data
    x-on:terminal-focus.window="$nextTick(() => $refs.userCodeInput?.focus())"
    class="attendance-terminal-page min-h-screen bg-[var(--kiosk-surface-sunken)] text-[var(--kiosk-text)]"
>
    <div class="mx-auto flex min-h-screen w-full max-w-2xl items-center justify-center px-4 py-8 sm:px-6">
        <main class="w-full rounded-[22px] border bg-[var(--kiosk-surface)] p-6 shadow-xl sm:p-10" style="border-color: var(--kiosk-border);">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[var(--kiosk-accent)]">Scholarship Office</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-[var(--kiosk-text)]">Scholarship Attendance Station</h1>
                    <p class="mt-2 text-sm text-[var(--kiosk-text-muted)]">Enter the student ID to record attendance when the department scanner is unavailable.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="shrink-0 rounded-lg border px-3 py-2 text-xs font-semibold text-[var(--kiosk-text-muted)] transition hover:border-[var(--kiosk-accent)] hover:text-[var(--kiosk-accent)]" style="border-color: var(--kiosk-border);">Dashboard</a>
            </div>

            @if ($message)
                @php
                    $messageClasses = match ($messageType) {
                        'success' => 'border-emerald-300/70 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                        'danger' => 'border-rose-300/70 bg-rose-500/10 text-rose-700 dark:text-rose-300',
                        default => 'border-zinc-300/70 bg-zinc-500/10 text-zinc-700 dark:text-zinc-200',
                    };
                @endphp
                <div role="status" class="mt-6 rounded-xl border px-4 py-3 text-sm font-semibold {{ $messageClasses }}">{{ $message }}</div>
            @endif

            <form wire:submit.prevent="processEntry" class="mt-8">
                <label for="station-student-id" class="text-sm font-semibold text-[var(--kiosk-text)]">Student ID</label>
                <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                    <input
                        id="station-student-id"
                        x-ref="userCodeInput"
                        type="text"
                        wire:model.defer="userCode"
                        autocomplete="off"
                        autofocus
                        placeholder="Enter student ID"
                        class="h-12 w-full rounded-xl border bg-[var(--kiosk-surface-muted)] px-4 text-base font-semibold text-[var(--kiosk-text)] placeholder:text-[var(--kiosk-text-muted)] focus:border-[var(--kiosk-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--kiosk-accent)]/25"
                        style="border-color: var(--kiosk-border);"
                    >
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="processEntry"
                        class="inline-flex h-12 w-full items-center justify-center rounded-xl px-6 text-sm font-bold text-white transition disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                        style="background-color: var(--kiosk-accent);"
                    >
                        <span wire:loading wire:target="processEntry" class="mr-2"><flux:icon.loading class="size-4 animate-spin" /></span>
                        Submit
                    </button>
                </div>
                <p class="mt-3 text-xs text-[var(--kiosk-text-muted)]">First entry records TIME IN. The next entry records TIME OUT. {{ $timezoneLabel }}.</p>
            </form>

            @if ($lookup)
                <section class="mt-8 rounded-2xl border border-dashed p-5" style="border-color: var(--kiosk-border);">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[var(--kiosk-text-muted)]">Latest entry</p>
                            <h2 class="mt-1 text-xl font-bold text-[var(--kiosk-text)]">{{ $lookup['name'] }}</h2>
                            <p class="mt-1 text-sm text-[var(--kiosk-text-muted)]">{{ $lookup['user_code'] }}</p>
                        </div>
                        <span class="rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ $lookup['action'] }}</span>
                    </div>
                    <p class="mt-4 text-sm text-[var(--kiosk-text-muted)]">{{ $lookup['log_date'] }} · {{ $lookup['action'] === 'TIME OUT' ? $lookup['time_out'] : $lookup['time_in'] }}</p>
                </section>
            @endif
        </main>
    </div>
</div>
