@props([
    'title',
    'icon' => 'inbox',
    'accent' => 'zinc',
    'meta' => null,
])

<section {{ $attributes->class('flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700/80 dark:bg-zinc-900') }}>
    <div class="flex items-center gap-2.5 px-4 pb-3 pt-4">
        <span class="grid size-8 shrink-0 place-items-center rounded-lg border border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
            <flux:icon :name="$icon" class="size-4" />
        </span>
        <div class="min-w-0">
            <h3 class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $title }}</h3>
            @if (filled($meta))
                <p class="text-[0.6875rem] font-medium tabular-nums text-zinc-500 dark:text-zinc-400">{{ $meta }}</p>
            @endif
        </div>
    </div>
    <div class="min-h-0 flex-1 border-t border-zinc-200/80 dark:border-zinc-700/70">
        {{ $slot }}
    </div>
</section>
