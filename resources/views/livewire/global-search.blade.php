<div
    @if ($embedded)
        class="space-y-3" data-mobile-global-search
    @else
        x-data
        x-on:keydown.escape.window="$wire.close()"
        class="relative hidden shrink-0 not-in-data-flux-sidebar-collapsed-desktop:block"
    @endif
>
@if ($embedded)
        <input
            wire:model.live.debounce.300ms="query"
            type="search"
            placeholder="Jump to scholar, queue, or page..."
            class="h-11 w-full rounded-xl border border-zinc-300 bg-zinc-50 px-3.5 text-base text-zinc-900 outline-none placeholder:text-zinc-500 focus:border-[#AB0A0A] focus:ring-1 focus:ring-[#AB0A0A] dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-400"
            autocomplete="off"
            data-test="mobile-global-search-input"
        />

        @if (mb_strlen(trim($query)) < 2)
            <p class="px-1 text-xs text-zinc-500 dark:text-zinc-400">Type at least 2 characters to search your available modules.</p>
        @else
            <div class="space-y-1.5">
                @forelse ($results as $result)
                    <a
                        href="{{ $result['url'] }}"
                        wire:navigate
                        x-on:click="if (typeof mobileSheet !== 'undefined') mobileSheet = null; $wire.close()"
                        class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-white px-3 py-2.5 text-left transition active:scale-[0.99] dark:border-zinc-800 dark:bg-zinc-900"
                    >
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-[#AB0A0A] dark:bg-red-950/40 dark:text-red-400">
                            <flux:icon :name="$result['icon']" class="size-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $result['title'] }}</span>
                            <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $result['subtitle'] }}</span>
                        </span>
                    </a>
                @empty
                    <p class="px-1 py-4 text-center text-xs text-zinc-500 dark:text-zinc-400">No matching modules found.</p>
                @endforelse
            </div>
        @endif
@else
    <button
        type="button"
        wire:click="toggle"
        class="inline-flex size-6 items-center justify-center rounded-md text-zinc-500 transition hover:bg-zinc-200 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white"
        aria-label="Global search"
        title="Global search"
        aria-expanded="{{ $open ? 'true' : 'false' }}"
        data-test="sidebar-global-search"
    >
        <flux:icon name="magnifying-glass" class="size-4" />
    </button>

    @if ($open)
        <div
            x-cloak
            x-show="true"
            x-on:click.outside="$wire.close()"
            x-init="$nextTick(() => { if ($refs.globalSearchInput) { $refs.globalSearchInput.focus(); } })"
            class="absolute left-0 top-8 z-50 w-72 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xl dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="border-b border-zinc-200 p-2 dark:border-zinc-700">
                <input
                    x-ref="globalSearchInput"
                    wire:model.live.debounce.300ms="query"
                    type="search"
                    placeholder="Search modules..."
                    class="h-9 w-full rounded-lg border border-zinc-300 bg-zinc-50 px-3 text-sm text-zinc-900 outline-none placeholder:text-zinc-500 focus:border-sky-500 focus:ring-1 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:placeholder:text-zinc-400"
                    autocomplete="off"
                    data-test="sidebar-global-search-input"
                />
            </div>

            @if (mb_strlen(trim($query)) < 2)
                <p class="px-3 py-4 text-xs text-zinc-500 dark:text-zinc-400">Type at least 2 characters to search.</p>
            @else
                <div class="max-h-80 overflow-y-auto p-1">
                    @forelse ($results as $result)
                        <a
                            href="{{ $result['url'] }}"
                            wire:navigate
                            x-on:click="$wire.close()"
                            class="flex items-start gap-2 rounded-lg px-2.5 py-2 text-left transition hover:bg-zinc-100 dark:hover:bg-zinc-800"
                        >
                            <span class="mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-sky-50 text-sky-600 dark:bg-sky-950/40 dark:text-sky-400">
                                <flux:icon :name="$result['icon']" class="size-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $result['title'] }}</span>
                                <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $result['subtitle'] }}</span>
                            </span>
                        </a>
                    @empty
                        <p class="px-2.5 py-4 text-center text-xs text-zinc-500 dark:text-zinc-400">No matching modules found.</p>
                    @endforelse
                </div>
            @endif
        </div>
    @endif
@endif
</div>
