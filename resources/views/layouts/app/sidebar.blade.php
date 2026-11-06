<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" style="background-color: #0a0a0a" x-data x-init="$store.kioskTheme.init()">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col bg-transparent lg:flex-row">
        @php
            $user = auth()->user();
            $navigation = app(\App\Services\NavigationService::class)->menuFor($user);
            $isSuperAdmin = $user->hasRole('superadmin');
            $useRegistrarHeadSpacing = ! $isSuperAdmin;
            $sidebarHeaderClass = $useRegistrarHeadSpacing ? 'pb-0 -mt-[20px]' : 'pb-0';
            $teamSwitcherWrapClass = $useRegistrarHeadSpacing ? 'px-3 -mt-6 mb-0' : 'px-3 -mt-2 mb-0';
            $platformHeadingClass = $useRegistrarHeadSpacing
                ? 'px-3 pt-1.5 pb-1 in-data-flux-sidebar-collapsed-desktop:hidden'
                : 'px-3 pt-3 pb-1 in-data-flux-sidebar-collapsed-desktop:hidden';
            $groupHeadingClass = $useRegistrarHeadSpacing
                ? 'px-3 pt-3 pb-1 in-data-flux-sidebar-collapsed-desktop:hidden'
                : 'px-3 pt-4 pb-1 in-data-flux-sidebar-collapsed-desktop:hidden';
            $groupItemsClass = 'space-y-1';
        @endphp

        @persist('admin-shell')
            <flux:sidebar sticky collapsible="desktop" class="flex h-dvh flex-col border-e border-zinc-200 bg-zinc-50 max-lg:hidden dark:border-zinc-700 dark:bg-zinc-900" data-shell="admin">
                <flux:sidebar.header class="pb-0" style="padding-top: 0; margin-top: -4px;">
                    <div class="group relative flex w-full items-center gap-2 px-3 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:gap-0.5 in-data-flux-sidebar-collapsed-desktop:px-1">
                        <div class="min-w-0 flex-1 in-data-flux-sidebar-collapsed-desktop:absolute in-data-flux-sidebar-collapsed-desktop:left-1/2 in-data-flux-sidebar-collapsed-desktop:w-8 in-data-flux-sidebar-collapsed-desktop:-translate-x-1/2">
                            <x-app-logo :sidebar="true" class="!justify-start !px-0 in-data-flux-sidebar-collapsed-desktop:!justify-center" />
                        </div>

                        <livewire:global-search key="global-search" />

                        <div class="flex shrink-0 items-center gap-1 in-data-flux-sidebar-collapsed-desktop:absolute in-data-flux-sidebar-collapsed-desktop:right-1 in-data-flux-sidebar-collapsed-desktop:top-1/2 in-data-flux-sidebar-collapsed-desktop:-translate-y-1/2">
                            <button
                                type="button"
                                x-data
                                x-on:click.stop="$dispatch('flux-sidebar-toggle')"
                                class="inline-flex size-6 shrink-0 items-center justify-center rounded-md text-zinc-500 transition hover:bg-zinc-200 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white in-data-flux-sidebar-collapsed-desktop:opacity-0 in-data-flux-sidebar-collapsed-desktop:pointer-events-none group-hover:in-data-flux-sidebar-collapsed-desktop:opacity-100 group-hover:in-data-flux-sidebar-collapsed-desktop:pointer-events-auto group-focus-within:in-data-flux-sidebar-collapsed-desktop:opacity-100 group-focus-within:in-data-flux-sidebar-collapsed-desktop:pointer-events-auto"
                                aria-label="Toggle sidebar"
                                title="Toggle sidebar"
                                data-test="admin-sidebar-toggle"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4" aria-hidden="true">
                                    <rect x="3.5" y="4" width="17" height="16" rx="2" />
                                    <path d="M9.5 4v16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </flux:sidebar.header>

                <div class="shrink-0">
                    <div class="{{ $teamSwitcherWrapClass }} flex items-center gap-2 in-data-flux-sidebar-collapsed-desktop:hidden" style="{{ $useRegistrarHeadSpacing ? 'margin-top: -18px;' : '' }}">
                        <div class="min-w-0 flex-1">
                            <livewire:team-switcher key="desktop-team-switcher" />
                        </div>

                        <button
                            @click="Alpine.store('kioskTheme').toggle()"
                            class="inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 in-data-flux-sidebar-collapsed-desktop:hidden"
                            aria-label="Toggle theme"
                            data-test="admin-theme-toggle"
                        >
                            <flux:icon name="sun" class="size-[18px]" x-show="$store.kioskTheme.theme === 'dark'" x-cloak />
                            <flux:icon name="moon" class="size-[18px]" x-show="$store.kioskTheme.theme !== 'dark'" x-cloak />
                        </button>
                    </div>

                    <div class="mx-4 my-3 border-b border-zinc-200 dark:border-zinc-700 in-data-flux-sidebar-collapsed-desktop:hidden" aria-hidden="true"></div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto" data-super-admin-sidebar-scroll>
                    <flux:sidebar.nav>
                        <div class="{{ $platformHeadingClass }}">
                            <div class="text-xs font-medium leading-none text-zinc-400">{{ __('Platform') }}</div>
                        </div>

                        <flux:sidebar.item
                            icon="home"
                            :href="route('dashboard')"
                            :current="request()->routeIs('dashboard', 'dashboard.admin', 'scholarship.dashboard', 'student.dashboard', 'employee.dashboard')"
                            wire:navigate
                            wire:current="is-current-sidebar-item"
                            size="sm"
                            class="neu-sidebar-item h-10 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0"
                        >
                            {{ __('Dashboard') }}
                        </flux:sidebar.item>

                        @foreach ($navigation as $group)
                            @continue($group['heading'] === 'Main')
                            <div class="{{ $groupHeadingClass }}">
                                <div class="text-xs font-medium leading-none text-zinc-400">{{ __($group['heading']) }}</div>
                            </div>
                            <div class="{{ $groupItemsClass }}">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $routeNames = $item['routes'] ?? [$item['route']];
                                        $isCurrent = request()->routeIs($routeNames);
                                        $currentPaths = collect($routeNames)
                                            ->map(fn (string $routeName): string => (string) parse_url(route($routeName), PHP_URL_PATH))
                                            ->implode('|');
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
                                        class="neu-sidebar-item h-10 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0"
                                    >
                                        {{ __($item['label']) }}
                                    </flux:sidebar.item>
                                @endforeach
                            </div>
                        @endforeach
                    </flux:sidebar.nav>
                </div>

                <div class="shrink-0">
                    <div class="flex items-center justify-between px-3 py-1 in-data-flux-sidebar-collapsed-desktop:hidden">
                        <span data-poll-status-container class="flex items-center gap-1.5 text-xs text-zinc-400">
                            <span class="poll-status-live inline-block size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            <span class="poll-status-text">{{ __('Live') }}</span>
                        </span>
                    </div>
                    <x-desktop-user-menu class="hidden lg:block" name="auth()->user()->name" />
                </div>
            </flux:sidebar>

            <flux:header class="!pe-0 border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 lg:hidden">
                <flux:sidebar.toggle
                    class="mr-2 lg:hidden !bg-transparent !shadow-none !border-none hover:!bg-zinc-200 dark:hover:!bg-zinc-700"
                    icon="bars-2"
                    inset="left"
                />

                <flux:spacer />

                <button
                    type="button"
                    @click="Alpine.store('kioskTheme').toggle()"
                    class="me-1 inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700"
                    aria-label="Toggle theme"
                    data-test="admin-theme-toggle"
                >
                    <flux:icon name="sun" class="size-4" x-show="$store.kioskTheme.theme === 'dark'" x-cloak />
                    <flux:icon name="moon" class="size-4" x-show="$store.kioskTheme.theme !== 'dark'" x-cloak />
                </button>

                <flux:dropdown position="top" align="end">
                    <flux:profile
                        :avatar="auth()->user()->avatarUrl()"
                        :initials="auth()->user()->initials()"
                        icon-trailing="chevron-down"
                    />
                    <flux:menu>
                        <flux:menu.radio.group>
                            <div class="p-0 text-sm font-normal">
                                <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                    <flux:avatar
                                        :src="auth()->user()->avatarUrl()"
                                        :name="auth()->user()->name"
                                        :initials="auth()->user()->initials()"
                                    />
                                    <div class="grid flex-1 text-start text-sm leading-tight">
                                        <flux:heading class="flex items-center gap-1.5 truncate">
                                            {{ auth()->user()->name }}
                                            @if(auth()->user()->hasRole('superadmin'))
                                                <span class="inline-flex items-center rounded-full bg-red-100 px-1.5 py-0.5 text-[0.55rem] font-semibold leading-none text-[#AB0A0A] dark:bg-red-900/30 dark:text-red-400">Protected</span>
                                            @endif
                                        </flux:heading>
                                        <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                    </div>
                                </div>
                            </div>
                        </flux:menu.radio.group>
                        <flux:menu.separator />
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                        <flux:menu.separator />
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer" data-test="logout-button">{{ __('Log out') }}</flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </flux:header>

            <flux:sidebar collapsible="mobile" sticky class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 lg:hidden">
                <flux:sidebar.header class="{{ $sidebarHeaderClass }}" style="padding-top: 0; margin-top: {{ $useRegistrarHeadSpacing ? '-20px' : '-4px' }};">
                    <div class="flex w-full items-center justify-center px-4">
                        <x-app-logo :sidebar="true" />
                    </div>
                </flux:sidebar.header>

                <div class="shrink-0">
                    <div class="{{ $teamSwitcherWrapClass }} flex items-center gap-2" style="{{ $useRegistrarHeadSpacing ? 'margin-top: -18px;' : '' }}">
                        <div class="min-w-0 flex-1">
                            <livewire:team-switcher key="mobile-team-switcher" />
                        </div>
                    </div>

                    <div class="mx-4 my-3 border-b border-zinc-200 dark:border-zinc-700" aria-hidden="true"></div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto">
                    <flux:sidebar.nav>
                        <div class="{{ $platformHeadingClass }}">
                            <div class="text-xs font-medium leading-none text-zinc-400">{{ __('Platform') }}</div>
                        </div>
                        <flux:sidebar.item
                            icon="home"
                            :href="route('dashboard')"
                            :current="request()->routeIs('dashboard', 'dashboard.admin', 'scholarship.dashboard', 'student.dashboard', 'employee.dashboard')"
                            wire:navigate
                            wire:current="is-current-sidebar-item"
                            size="sm"
                            class="neu-sidebar-item h-10"
                        >
                            {{ __('Dashboard') }}
                        </flux:sidebar.item>

                        @foreach ($navigation as $group)
                            @continue($group['heading'] === 'Main')
                            <div class="{{ $groupHeadingClass }}">
                                <div class="text-xs font-medium leading-none text-zinc-400">{{ __($group['heading']) }}</div>
                            </div>
                            <div class="{{ $groupItemsClass }}">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $routeNames = $item['routes'] ?? [$item['route']];
                                        $isCurrent = request()->routeIs($routeNames);
                                    @endphp
                                    <flux:sidebar.item
                                        :icon="$item['icon']"
                                        :href="route($item['route'])"
                                        :current="$isCurrent"
                                        :title="__($item['title'] ?? $item['label'])"
                                        :aria-label="__($item['title'] ?? $item['label'])"
                                        wire:navigate
                                        wire:current="is-current-sidebar-item"
                                        size="sm"
                                        class="neu-sidebar-item h-10"
                                    >
                                        {{ __($item['label']) }}
                                    </flux:sidebar.item>
                                @endforeach
                            </div>
                        @endforeach
                    </flux:sidebar.nav>
                </div>
            </flux:sidebar>
        @endpersist

        <div class="flex-1 min-w-0" data-content-area>
            {{ $slot }}
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <script data-navigate-once>
            (() => {
                const sidebar = () => document.querySelector('[data-super-admin-sidebar-scroll]');
                const storageKey = 'scholarship-sidebar-scroll-top';

                const pathFrom = (value) => {
                    try {
                        const path = new URL(value, window.location.origin).pathname.replace(/\/+$/, '');

                        return path || '/';
                    } catch {
                        return '';
                    }
                };

                const syncSidebarCurrent = () => {
                    const currentPath = pathFrom(window.location.href);

                    document.querySelectorAll('[data-sidebar-current-paths]').forEach((item) => {
                        const paths = item
                            .getAttribute('data-sidebar-current-paths')
                            .split('|')
                            .map(pathFrom);

                        item.toggleAttribute('data-current', paths.includes(currentPath));
                    });
                };

                const restoreSidebar = () => {
                    const target = sidebar();
                    const stored = Number(sessionStorage.getItem(storageKey) || 0);

                    if (target && stored > 0) {
                        requestAnimationFrame(() => {
                            target.scrollTop = stored;
                        });
                    }
                };

                const saveSidebar = () => {
                    const target = sidebar();

                    if (target) {
                        sessionStorage.setItem(storageKey, String(target.scrollTop));
                    }
                };

                document.addEventListener('scroll', (event) => {
                    if (event.target === sidebar()) {
                        saveSidebar();
                    }
                }, true);

                document.addEventListener('livewire:navigating', (event) => {
                    saveSidebar();
                    event.detail.onSwap(() => {
                        const theme = localStorage.getItem(window.appThemeStorageKey || 'app-theme') || 'dark';
                        document.documentElement.classList.toggle('dark', theme === 'dark');
                        document.documentElement.classList.toggle('light', theme === 'light');
                    });
                });

                document.addEventListener('livewire:navigated', () => {
                    syncSidebarCurrent();
                    restoreSidebar();
                });

                document.addEventListener('DOMContentLoaded', () => {
                    syncSidebarCurrent();
                    restoreSidebar();
                });
            })();
        </script>

        @fluxScripts
    </body>
</html>
