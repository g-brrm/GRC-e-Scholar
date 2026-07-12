<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    @php
        $navigation = app(\App\Services\NavigationService::class)->menuFor(auth()->user());
    @endphp
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible class="flux-no-scrollbar z-60 border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header class="min-h-12 in-data-flux-sidebar-collapsed-desktop:justify-center">
                <a
                    href="#"
                    x-data
                    @click.prevent="
                        const sidebar = $el.closest('[data-flux-sidebar]');
                        const collapse = sidebar?.querySelector('[data-flux-sidebar-collapse]');
                        const collapseButton = collapse?.querySelector('button') ?? collapse;
                        collapseButton?.click();
                    "
                    class="mx-auto flex h-10 w-[170px] items-center justify-center overflow-hidden in-data-flux-sidebar-collapsed-desktop:w-10"
                    title="Toggle sidebar"
                >
                    <img
                        src="{{ asset('logo/attendance_logo.png') }}"
                        alt="Attendance Logo"
                        class="h-full w-full object-contain object-center not-in-data-flux-sidebar-collapsed-desktop:block in-data-flux-sidebar-collapsed-desktop:hidden"
                    />
                    <img
                        src="{{ asset('logo/grc-logo-only.ico') }}"
                        alt="GRC Logo"
                        class="mx-auto size-8 object-contain object-center in-data-flux-sidebar-collapsed-desktop:object-right not-in-data-flux-sidebar-collapsed-desktop:hidden in-data-flux-sidebar-collapsed-desktop:block"
                    />
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <div class="mx-2 border-b border-zinc-200 dark:border-zinc-700"></div>

            <flux:sidebar.nav class="mt-1">
                <div class="not-in-data-flux-sidebar-collapsed-desktop:block in-data-flux-sidebar-collapsed-desktop:hidden">
                    @foreach ($navigation as $group)
                        <flux:sidebar.group :heading="__($group['heading'])" class="grid">
                            @foreach ($group['items'] as $item)
                                @php
                                    $routeNames = $item['routes'] ?? [$item['route']];
                                    $isCurrent = request()->routeIs($routeNames);
                                @endphp
                                <flux:sidebar.item
                                    :icon="$item['icon']"
                                    :href="route($item['route'])"
                                    :current="$isCurrent"
                                    wire:navigate
                                >
                                    {{ __($item['label']) }}
                                </flux:sidebar.item>
                            @endforeach
                        </flux:sidebar.group>
                    @endforeach
                </div>

                <div class="not-in-data-flux-sidebar-collapsed-desktop:hidden in-data-flux-sidebar-collapsed-desktop:flex in-data-flux-sidebar-collapsed-desktop:flex-col in-data-flux-sidebar-collapsed-desktop:items-center in-data-flux-sidebar-collapsed-desktop:gap-1">
                    @foreach ($navigation as $group)
                        @foreach ($group['items'] as $item)
                            @php
                                $routeNames = $item['routes'] ?? [$item['route']];
                                $isCurrent = request()->routeIs($routeNames);
                            @endphp
                            <flux:sidebar.item
                                :icon="$item['icon']"
                                :href="route($item['route'])"
                                :current="$isCurrent"
                                wire:navigate
                            >
                                {{ __($item['label']) }}
                            </flux:sidebar.item>
                        @endforeach
                    @endforeach
                </div>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <flux:header class="z-50 lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:spacer />
            <flux:dropdown position="top" align="end">
                <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />
                <flux:menu>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>Settings</flux:menu.item>
                    <flux:menu.separator />
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer" data-test="logout-button">Log out</flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <x-theme-toggle />

        @fluxScripts
    </body>
</html>
