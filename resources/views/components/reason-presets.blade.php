@props([
    'presets' => [],
    'model' => 'reason',
    'label' => 'Quick reason presets',
])

@if (! empty($presets))
    <div {{ $attributes->class(['space-y-2']) }} role="group" aria-label="{{ $label }}">
        <p class="text-xs font-semibold text-zinc-600 dark:text-zinc-300">Quick reason</p>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($presets as $preset)
                <button
                    type="button"
                    wire:click="$set('{{ $model }}', @js($preset))"
                    class="rounded-md border border-amber-200 bg-white px-2 py-1 text-[11px] font-medium text-amber-800 transition hover:bg-amber-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 dark:border-amber-800/70 dark:bg-zinc-900 dark:text-amber-200 dark:hover:bg-amber-950/50"
                >
                    {{ $preset }}
                </button>
            @endforeach
        </div>
    </div>
@endif
