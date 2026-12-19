@props([
    'run' => null,
])

@if ($run)
    @php
        $isRunning = $run->isRunning();
        $percent = $run->progressPercent();
        $statusClasses = match ($run->status) {
            'completed' => 'border-emerald-200 bg-emerald-50/90 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-100',
            'failed' => 'border-rose-200 bg-rose-50/90 text-rose-900 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-100',
            default => 'border-sky-200 bg-sky-50/90 text-sky-900 dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-100',
        };
        $barColor = match ($run->status) {
            'completed' => 'bg-emerald-500',
            'failed' => 'bg-rose-500',
            default => 'bg-sky-500',
        };
    @endphp
    <div
        data-bulk-run-banner
        @if ($isRunning) wire:poll.2s @endif
        class="mt-3 rounded-lg border px-4 py-3 text-xs {{ $statusClasses }}"
        role="status"
        aria-live="polite"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 font-semibold">
                @if ($isRunning)
                    <flux:icon.loading class="size-3.5 animate-spin" />
                @elseif ($run->status === 'completed')
                    <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" />
                @else
                    <flux:icon.exclamation-triangle class="size-4 text-rose-600 dark:text-rose-400" />
                @endif
                <span>
                    {{ str($run->workflow)->replace('_', ' ')->title() }} bulk run
                    · {{ ucfirst($run->status) }}
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-3 tabular-nums">
                <span>{{ number_format($run->processed_count) }} / {{ number_format($run->requested_count) }} processed ({{ $percent }}%)</span>
                <span class="font-medium text-emerald-700 dark:text-emerald-300">{{ number_format($run->approved_count) }} ok</span>
                <span class="font-medium text-amber-700 dark:text-amber-300">{{ number_format($run->skipped_count) }} skip</span>
            </div>
        </div>
        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200/80 dark:bg-zinc-800">
            <div class="h-full rounded-full transition-all duration-300 {{ $barColor }}" style="width: {{ $percent }}%"></div>
        </div>
    </div>
@endif
