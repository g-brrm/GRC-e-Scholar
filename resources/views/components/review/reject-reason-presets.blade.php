@props([
    'presets' => [],
    'model' => 'rejectionReason',
    'alpineTarget' => null,
])

@if (! empty($presets))
    <div {{ $attributes->class(['flex flex-wrap gap-1.5']) }} role="group" aria-label="Quick rejection reason presets">
        @foreach ($presets as $preset)
            @if ($alpineTarget)
                <button
                    type="button"
                    x-on:click="{{ $alpineTarget }} = @js($preset)"
                    class="rounded-md border border-rose-200 bg-white px-2 py-1 text-[11px] font-medium text-rose-700 transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-800/70 dark:bg-zinc-900 dark:text-rose-300 dark:hover:bg-rose-950/50"
                >
                    {{ $preset }}
                </button>
            @else
                <button
                    type="button"
                    wire:click="$set('{{ $model }}', @js($preset))"
                    class="rounded-md border border-rose-200 bg-white px-2 py-1 text-[11px] font-medium text-rose-700 transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-800/70 dark:bg-zinc-900 dark:text-rose-300 dark:hover:bg-rose-950/50"
                >
                    {{ $preset }}
                </button>
            @endif
        @endforeach
    </div>
@endif
