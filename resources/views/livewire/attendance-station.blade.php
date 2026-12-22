<div
    x-data="{
        formatStudentId(value) {
            const digits = value.replace(/\D/g, '').slice(0, 11);
            let formatted = digits.slice(0, 4);

            if (digits.length > 4) {
                formatted += `-${digits.slice(4, 6)}`;
            }

            if (digits.length > 6) {
                formatted += `-${digits.slice(6, 11)}`;
            }

            return formatted;
        },
        formatStudentIdInput(event) {
            const formatted = this.formatStudentId(event.target.value);
            event.target.value = formatted;
            $wire.set('userCode', formatted, true);
        },
    }"
    x-on:terminal-focus.window="$nextTick(() => $refs.userCodeInput?.focus())"
    class="attendance-terminal-page flex min-h-full flex-1 bg-[var(--kiosk-surface-sunken)] text-[var(--kiosk-text)]"
>
    <div class="mx-auto flex min-h-full w-full max-w-2xl items-center justify-center px-4 py-8 sm:px-6">
        <main class="relative w-full">
            <div>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-[var(--kiosk-text)]">Scholarship Attendance Station</h1>
                    <p class="mt-2 text-sm text-[var(--kiosk-text-muted)]">Enter a student ID when the department scanner is unavailable. The first entry records time in; the second records time out. Active Community Service assignments are credited as CS automatically.</p>
                </div>
            </div>

            <form wire:submit.prevent="processEntry" class="mt-8">
                <label for="station-student-id" class="text-sm font-semibold text-[var(--kiosk-text)]">Student ID</label>
                <div class="mt-2 flex flex-col gap-3">
                    <input
                        id="station-student-id"
                        x-ref="userCodeInput"
                        type="text"
                        wire:model.defer="userCode"
                        autocomplete="off"
                        autofocus
                        inputmode="numeric"
                        maxlength="13"
                        x-on:input="formatStudentIdInput($event)"
                        x-on:keydown.enter.prevent="$refs.submitButton.click()"
                        placeholder="Enter student ID"
                        class="h-12 w-full rounded-xl border bg-[var(--kiosk-surface-muted)] px-4 text-base font-semibold text-[var(--kiosk-text)] placeholder:text-[var(--kiosk-text-muted)] focus:border-[var(--kiosk-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--kiosk-accent)]/25"
                        style="border-color: var(--kiosk-border);"
                    >
                    <button
                        type="submit"
                        x-ref="submitButton"
                        wire:loading.attr="disabled"
                        wire:target="processEntry"
                        class="inline-flex h-12 w-full items-center justify-center rounded-xl px-6 text-sm font-bold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
                        style="background-color: var(--kiosk-accent);"
                    >
                        <span wire:loading wire:target="processEntry" class="mr-2"><flux:icon.loading class="size-4 animate-spin" /></span>
                        Submit
                    </button>
                </div>
            </form>

            @if ($message)
                <div class="absolute inset-x-0 top-full mt-4">
                    @if ($messageType === 'success' && $lookup)
                        <div role="status" class="flex items-center justify-between gap-3 rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-emerald-200">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">{{ $lookup['name'] }}</p>
                                <p class="mt-0.5 text-xs text-emerald-200/70">{{ $lookup['user_code'] }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-emerald-500/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-emerald-300">{{ $lookup['action'] }}</span>
                        </div>
                    @else
                        @php
                            $messageClasses = match ($messageType) {
                                'danger' => 'border-rose-300/70 bg-rose-500/10 text-rose-700 dark:text-rose-300',
                                default => 'border-zinc-300/70 bg-zinc-500/10 text-zinc-700 dark:text-zinc-200',
                            };
                        @endphp
                        <div role="status" class="rounded-xl border px-4 py-3 text-sm font-semibold {{ $messageClasses }}">{{ $message }}</div>
                    @endif
                </div>
            @endif
        </main>
    </div>
</div>
