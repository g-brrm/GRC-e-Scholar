@props([
    'heading' => '',
    'subheading' => '',
    'wide' => false,
])

<div class="admin-page min-w-0 space-y-4">
    <div>
        <a
            href="{{ route('settings.index') }}"
            wire:navigate
            class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-600 transition hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
        >
            <flux:icon.chevron-left class="size-4" />
            <span>{{ __('Back to Settings') }}</span>
        </a>
    </div>

    <div class="w-full">
        @if (filled($heading) || filled($subheading))
            <div class="space-y-0.5">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $heading }}</h2>
                @if (filled($subheading))
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $subheading }}</p>
                @endif
            </div>
        @endif

        <div class="mt-4 w-full {{ $wide ? 'max-w-5xl' : 'max-w-2xl' }}">
            {{ $slot }}
        </div>
    </div>
</div>
