@props([
    'title',
    'icon' => 'inbox',
    'accent' => 'sky',
    'meta' => null,
])

@php
    $accents = [
        'sky' => [
            'bar' => 'bg-gradient-to-r from-sky-500 to-sky-400',
            'icon' => 'bg-sky-500/10 text-sky-600 ring-sky-500/20 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-sky-500/25',
        ],
        'violet' => [
            'bar' => 'bg-gradient-to-r from-violet-500 to-violet-400',
            'icon' => 'bg-violet-500/10 text-violet-600 ring-violet-500/20 dark:bg-violet-500/15 dark:text-violet-300 dark:ring-violet-500/25',
        ],
        'emerald' => [
            'bar' => 'bg-gradient-to-r from-emerald-500 to-emerald-400',
            'icon' => 'bg-emerald-500/10 text-emerald-600 ring-emerald-500/20 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/25',
        ],
        'amber' => [
            'bar' => 'bg-gradient-to-r from-amber-500 to-amber-400',
            'icon' => 'bg-amber-500/10 text-amber-600 ring-amber-500/20 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/25',
        ],
        'rose' => [
            'bar' => 'bg-gradient-to-r from-rose-500 to-rose-400',
            'icon' => 'bg-rose-500/10 text-rose-600 ring-rose-500/20 dark:bg-rose-500/15 dark:text-rose-300 dark:ring-rose-500/25',
        ],
        'zinc' => [
            'bar' => 'bg-gradient-to-r from-zinc-400 to-zinc-300',
            'icon' => 'bg-zinc-500/10 text-zinc-600 ring-zinc-500/20 dark:bg-zinc-500/15 dark:text-zinc-300 dark:ring-zinc-500/25',
        ],
    ];

    $selected = $accents[$accent] ?? $accents['sky'];
@endphp

<section {{ $attributes->class('relative flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-zinc-700/80 dark:bg-zinc-900') }}>
    <span aria-hidden="true" class="absolute inset-x-0 top-0 h-0.5 {{ $selected['bar'] }}"></span>
    <div class="flex items-center gap-2.5 px-4 pb-3 pt-4">
        <span class="grid size-8 shrink-0 place-items-center rounded-lg ring-1 ring-inset {{ $selected['icon'] }}">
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
