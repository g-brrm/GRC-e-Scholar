<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" style="background-color: #0a0a0a" x-data x-init="$store.kioskTheme.init()">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-dvh flex-col bg-transparent lg:flex-row">
        @php
            $user = auth()->user();
            $navigationService = app(\App\Services\NavigationService::class);
            $navigation = $navigationService->menuFor($user);
            $bottomTabs = $navigationService->bottomTabsFor($user);
            $hasMoreSheet = collect($bottomTabs)->contains(fn (array $tab): bool => (bool) ($tab['is_sheet'] ?? false));
            $dashboardRouteNames = ['dashboard', 'dashboard.admin', 'department_head.dashboard', 'cell_leader.dashboard', 'pastor.dashboard', 'scholarship.dashboard', 'student.dashboard', 'employee.dashboard'];
            $dashboardCurrentPaths = collect($dashboardRouteNames)
                ->map(fn (string $routeName): string => (string) parse_url(route($routeName), PHP_URL_PATH))
                ->implode('|');
            $activeTerm = \App\Models\AcademicTerm::query()->where('is_active', true)->first();
            $activeTermLabel = $activeTerm
                ? sprintf('AY %d-%d | %s', $activeTerm->academic_year_start, $activeTerm->academic_year_end, $activeTerm->semester)
                : null;
            $mobilePageTitle = filled($title ?? null) ? $title : 'Dashboard';
            $isSuperAdmin = $user->isSuperAdmin();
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
                    </div>

                    @if ($activeTermLabel)
                        <div class="px-3 pt-2 in-data-flux-sidebar-collapsed-desktop:hidden">
                            <div class="sidebar-term-card" title="{{ __('Active Academic Term') }}">
                                <div class="sidebar-term-card__label">{{ __('Current Term') }}</div>
                                <div class="sidebar-term-card__value truncate">{{ $activeTermLabel }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="mx-4 my-3 border-b border-zinc-200 dark:border-zinc-700 in-data-flux-sidebar-collapsed-desktop:hidden" aria-hidden="true"></div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto" data-super-admin-sidebar-scroll>
                    <flux:sidebar.nav>
                        <div class="{{ $platformHeadingClass }}">
                            <div class="text-xs font-medium leading-none text-zinc-400">{{ __('Platform') }}</div>
                        </div>

                        <flux:sidebar.item
                            icon="layout-grid"
                            :href="route('dashboard')"
                            :current="request()->routeIs($dashboardRouteNames)"
                            :data-sidebar-current-paths="$dashboardCurrentPaths"
                            wire:navigate
                            size="sm"
                            class="neu-sidebar-item h-10 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0"
                        >
                            {{ __('Dashboard') }}
                        </flux:sidebar.item>

                        @foreach ($navigation as $group)
                            @continue(in_array($group['heading'], ['Overview', 'Platform'], true))
                            <div class="{{ $groupHeadingClass }}">
                                <div class="text-xs font-medium leading-none text-zinc-400">{{ __($group['heading']) }}</div>
                            </div>
                            <div class="{{ $groupItemsClass }}">
                                @foreach ($group['items'] as $item)
                                    @include('layouts.app.sidebar-navigation-item', ['item' => $item, 'mobile' => false, 'depth' => 0])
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

            <div
                x-data="{ mobileSheet: null }"
                x-on:keydown.escape.window="mobileSheet = null"
                x-on:livewire:navigated.window="mobileSheet = null"
                class="lg:hidden"
            >
                <header
                    class="mobile-app-header sticky top-0 z-30 flex items-center justify-between gap-1.5 px-3 py-2"
                    data-mobile-app-header
                >
                    <div class="min-w-0 flex-1">
                        @if ($activeTermLabel)
                            <div class="text-[11px] font-medium leading-tight text-zinc-500 dark:text-zinc-400">{{ $activeTermLabel }}</div>
                        @endif
                        <div class="text-[15px] font-bold leading-tight text-zinc-900 dark:text-zinc-100" data-mobile-page-title>{{ $mobilePageTitle }}</div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <livewire:student-notification-bell key="mobile-notification-bell" />

                        <flux:dropdown position="top" align="end">
                            <flux:profile
                                :avatar="auth()->user()->avatarUrl()"
                                :initials="auth()->user()->initials()"
                                icon-trailing="chevron-down"
                                class="min-h-11 py-0.5"
                                data-test="mobile-profile-trigger"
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
                                                        <span class="inline-flex shrink-0 items-center text-[#AB0A0A] dark:text-red-400" title="{{ __('Protected') }}" aria-label="{{ __('Protected') }}">
                                                            <flux:icon name="shield-check" variant="micro" class="size-3.5" />
                                                        </span>
                                                    @endif
                                                </flux:heading>
                                                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                            </div>
                                        </div>
                                    </div>
                                </flux:menu.radio.group>
                                <flux:menu.separator />
                                <flux:menu.item as="button" type="button" icon="arrow-down-tray" data-pwa-install data-pwa-menu-install hidden class="hidden w-full cursor-pointer">{{ __('Install in This Browser') }}</flux:menu.item>
                                @if(auth()->user()->isSuperAdmin())
                                    <flux:menu.item as="button" type="button" icon="map" data-guided-tour-trigger class="w-full cursor-pointer">{{ __('Guided Tour') }}</flux:menu.item>
                                @endif
                                <flux:menu.item :href="route('settings.index')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                                <flux:menu.item as="button" type="button" icon="sun" x-on:click="$store.kioskTheme.toggle()" data-test="admin-theme-toggle">{{ __('Toggle theme') }}</flux:menu.item>
                                <flux:menu.separator />
                                <form method="POST" action="{{ route('logout') }}" class="w-full">
                                    @csrf
                                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer" data-test="logout-button">{{ __('Log out') }}</flux:menu.item>
                                </form>
                            </flux:menu>
                        </flux:dropdown>
                    </div>
                </header>

                @if ($bottomTabs !== [])
                    <nav
                        class="mobile-tab-bar fixed inset-x-0 bottom-0 z-30 grid px-1.5 pt-1.5"
                        style="grid-template-columns: repeat({{ count($bottomTabs) }}, minmax(0, 1fr));"
                        aria-label="{{ __('Primary mobile navigation') }}"
                        data-mobile-tab-bar
                    >
                        @foreach ($bottomTabs as $tab)
                            @if (! empty($tab['is_sheet']))
                                <button
                                    type="button"
                                    x-on:click="mobileSheet = 'more'"
                                    x-bind:data-current="mobileSheet === 'more' ? '' : null"
                                    class="mobile-tab-item relative flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 transition active:scale-95"
                                    aria-label="{{ __($tab['label']) }}"
                                    data-mobile-sheet-trigger="more"
                                >
                                    <flux:icon :name="$tab['icon']" class="size-5 shrink-0" />
                                    <span class="truncate text-[11px] font-medium leading-tight">{{ __($tab['label']) }}</span>
                                </button>
                            @else
                                @php
                                    $tabIsCurrent = request()->routeIs($tab['routes']);
                                    $tabPaths = collect($tab['routes'])
                                        ->map(fn (string $routeName): string => (string) parse_url(route($routeName), PHP_URL_PATH))
                                        ->implode('|');
                                @endphp
                                <a
                                    href="{{ route($tab['route']) }}"
                                    wire:navigate
                                    data-bottom-nav-paths="{{ $tabPaths }}"
                                    @if ($tabIsCurrent) data-current @endif
                                    class="mobile-tab-item relative flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 transition active:scale-95"
                                    aria-label="{{ __($tab['label']) }}"
                                >
                                    <flux:icon :name="$tab['icon']" class="size-5 shrink-0" />
                                    <span class="truncate text-[11px] font-medium leading-tight">{{ __($tab['label']) }}</span>
                                </a>
                            @endif
                        @endforeach
                    </nav>
                @endif

                <div
                    x-cloak
                    x-show="mobileSheet !== null"
                    x-transition.opacity.duration.150ms
                    x-on:click="mobileSheet = null"
                    class="fixed inset-0 z-40 bg-black/55 backdrop-blur-[2px]"
                    aria-hidden="true"
                ></div>

                <div
                    x-cloak
                    x-show="mobileSheet !== null"
                    x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="translate-y-full"
                    x-transition:enter-end="translate-y-0"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="translate-y-0"
                    x-transition:leave-end="translate-y-full"
                    class="mobile-sheet-panel fixed inset-x-0 bottom-0 z-50 max-h-[78dvh] overflow-y-auto rounded-t-3xl px-4 pt-3 shadow-2xl mobile-no-scrollbar"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="mobileSheet === 'search' ? 'Quick Search' : 'More Modules'"
                >
                    <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-zinc-400/50" aria-hidden="true"></div>

                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-zinc-900 dark:text-zinc-100" x-text="mobileSheet === 'search' ? 'Quick Search' : 'More Modules'"></h2>
                        <button
                            type="button"
                            x-on:click="mobileSheet = null"
                            class="mobile-icon-btn inline-flex min-h-11 items-center justify-center rounded-lg px-3.5 text-xs font-medium"
                        >
                            {{ __('Close') }}
                        </button>
                    </div>

                    <div x-show="mobileSheet === 'search'">
                        <livewire:global-search key="mobile-global-search" :embedded="true" />
                    </div>

                    @if ($hasMoreSheet)
                        <div x-show="mobileSheet === 'more'" class="space-y-4">
                            <livewire:team-switcher key="mobile-team-switcher" />

                            @foreach ($navigation as $group)
                                @continue(in_array($group['heading'], ['Overview', 'Platform'], true))
                                <div class="space-y-2">
                                    <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __($group['heading']) }}</div>
                                    <div class="grid grid-cols-2 gap-2">
                                        @foreach ($group['items'] as $item)
                                            @php
                                                $sheetItems = ! empty($item['children'])
                                                    ? collect($item['children'])->filter(fn (array $child): bool => filled($child['route'] ?? null))->all()
                                                    : (filled($item['route'] ?? null) ? [$item] : []);
                                            @endphp
                                            @foreach ($sheetItems as $sheetItem)
                                                <a
                                                    href="{{ route($sheetItem['route']) }}"
                                                    wire:navigate
                                                    x-on:click="mobileSheet = null"
                                                    class="flex min-h-11 items-center gap-2 rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2.5 text-left text-xs font-medium text-zinc-900 transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-100"
                                                >
                                                    <flux:icon :name="$sheetItem['icon'] ?? $item['icon']" class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
                                                    <span class="min-w-0 truncate">{{ __($sheetItem['label']) }}</span>
                                                </a>
                                            @endforeach
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endpersist

        <div class="flex-1 min-w-0" data-content-area>
            <header class="content-topbar" data-content-topbar aria-label="{{ __('Workspace utilities') }}">
                <button
                    type="button"
                    class="content-topbar-btn"
                    x-data
                    x-on:click="$store.kioskTheme.toggle()"
                    x-bind:title="$store.kioskTheme.theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                    x-bind:aria-label="$store.kioskTheme.theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                    data-test="content-topbar-theme-toggle"
                >
                    <flux:icon.sun
                        x-cloak
                        x-show="$store.kioskTheme.theme === 'dark'"
                        class="size-4 text-amber-500 dark:text-amber-300"
                    />
                    <flux:icon.moon
                        x-cloak
                        x-show="$store.kioskTheme.theme !== 'dark'"
                        class="size-4 text-zinc-600 dark:text-zinc-200"
                    />
                </button>

                <livewire:student-notification-bell key="desktop-topbar-notification-bell" />
            </header>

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

                    document.querySelectorAll('[data-bottom-nav-paths]').forEach((item) => {
                        const paths = item
                            .getAttribute('data-bottom-nav-paths')
                            .split('|')
                            .map(pathFrom);

                        item.toggleAttribute('data-current', paths.includes(currentPath));
                    });

                    const mobileTitle = document.querySelector('[data-mobile-page-title]');
                    if (mobileTitle) {
                        const rawTitle = (document.title || '').split(' - ')[0].trim();
                        if (rawTitle) {
                            mobileTitle.textContent = rawTitle;
                        }
                    }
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

                // Livewire's built-in `updateNavigateLinks()` strips `data-current`
                // from wire:navigate links whose href is not an exact URL match
                // (e.g. Home -> /dashboard on /department-head/dashboard). Re-run
                // our route-aware sync after Livewire's listener has finished.
                const scheduleSidebarCurrentSync = () => {
                    syncSidebarCurrent();
                    window.setTimeout(syncSidebarCurrent, 0);
                };

                document.addEventListener('livewire:navigated', () => {
                    scheduleSidebarCurrentSync();
                    restoreSidebar();
                });

                document.addEventListener('DOMContentLoaded', () => {
                    scheduleSidebarCurrentSync();
                    restoreSidebar();
                });
            })();
        </script>

        @fluxScripts
    </body>
</html>
