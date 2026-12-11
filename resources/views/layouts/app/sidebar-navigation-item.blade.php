@php
    $children = $item['children'] ?? [];
    $mobile = $mobile ?? false;
    $depth = $depth ?? 0;
    $routeNames = $item['routes'] ?? (filled($item['route'] ?? null) ? [$item['route']] : []);
    $branchId = 'navigation-branch-'.\Illuminate\Support\Str::slug($item['label']).'-'.($mobile ? 'mobile' : 'desktop').'-'.$depth;
@endphp

@if ($children !== [])
    @php
        $branchIsCurrent = request()->routeIs($routeNames);
        $branchPaths = collect($routeNames)
            ->map(fn (string $routeName): string => (string) parse_url(route($routeName), PHP_URL_PATH))
            ->implode('|');
    @endphp
    <div
        x-data="{ open: @js($branchIsCurrent), isCurrent() { return (this.$root.dataset.navigationRoutes || '').split('|').includes(window.location.pathname.replace(/\/+$/, '') || '/') } }"
        data-navigation-branch="{{ $item['label'] }}"
        data-navigation-routes="{{ $branchPaths }}"
    >
        <button
            type="button"
            x-on:click="open = ! open"
            x-on:livewire:navigated.window="if (isCurrent()) open = true"
            :aria-expanded="open.toString()"
            aria-controls="{{ $branchId }}"
            class="group flex h-10 w-full items-center gap-2 rounded-lg px-3 text-left text-sm font-medium text-zinc-600 transition hover:bg-zinc-200 hover:text-zinc-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]/40 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white{{ $mobile ? '' : ' in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0' }}"
        >
            <flux:icon :name="$item['icon']" class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
            <span class="min-w-0 flex-1 truncate{{ $mobile ? '' : ' in-data-flux-sidebar-collapsed-desktop:hidden' }}">{{ __($item['label']) }}</span>
            <flux:icon name="chevron-down" class="size-4 shrink-0 text-zinc-400 transition-transform{{ $mobile ? '' : ' in-data-flux-sidebar-collapsed-desktop:hidden' }}" x-bind:class="open ? 'rotate-180' : ''" />
        </button>

        <div id="{{ $branchId }}" x-cloak x-show="open" class="ml-3 space-y-1 border-s border-zinc-200 ps-2 dark:border-zinc-700{{ $mobile ? '' : ' in-data-flux-sidebar-collapsed-desktop:hidden' }}">
            @foreach ($children as $child)
                @include('layouts.app.sidebar-navigation-item', ['item' => $child, 'mobile' => $mobile, 'depth' => $depth + 1])
            @endforeach
        </div>
    </div>
@elseif (filled($item['route'] ?? null))
    @php
        $isCurrent = request()->routeIs($routeNames);
        $currentPaths = collect($routeNames)
            ->map(fn (string $routeName): string => (string) parse_url(route($routeName), PHP_URL_PATH))
            ->implode('|');
        $itemClass = 'neu-sidebar-item min-h-10 h-auto !justify-start py-2';
        if (! $mobile) {
            $itemClass .= ' in-data-flux-sidebar-collapsed-desktop:!h-10 in-data-flux-sidebar-collapsed-desktop:!justify-center in-data-flux-sidebar-collapsed-desktop:px-0 in-data-flux-sidebar-collapsed-desktop:py-0';
        }
    @endphp
    <flux:sidebar.item
        :icon="$item['icon']"
        :href="route($item['route'])"
        :current="$isCurrent"
        :title="__($item['title'] ?? $item['label'])"
        :aria-label="__($item['title'] ?? $item['label'])"
        :data-sidebar-current-paths="$currentPaths"
        wire:navigate
        wire:current="is-current-sidebar-item"
        size="sm"
        class="{{ $itemClass }}"
    >
        <span class="min-w-0 flex-1 whitespace-normal break-words leading-tight{{ $mobile ? '' : ' in-data-flux-sidebar-collapsed-desktop:hidden' }}">
            {{ __($item['label']) }}
        </span>
    </flux:sidebar.item>
@endif
