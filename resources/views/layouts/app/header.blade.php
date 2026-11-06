<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:header container class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />
            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />
            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Dashboard</flux:navbar.item>
                <flux:navbar.item icon="cog" :href="route('system-settings')" :current="request()->routeIs('system-settings')" wire:navigate>System Settings</flux:navbar.item>
                <flux:navbar.item icon="clipboard-document-list" :href="route('attendance-logs')" :current="request()->routeIs('attendance-logs')" wire:navigate>Attendance Logs</flux:navbar.item>
            </flux:navbar>
            <flux:spacer />
            <x-desktop-user-menu :show-team="false" />
        </flux:header>

        <flux:sidebar collapsible="mobile" sticky class="flux-no-scrollbar lg:hidden border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header class="min-h-12">
                <a
                    href="#"
                    x-data
                    @click.prevent="
                        const sidebar = $el.closest('[data-flux-sidebar]');
                        const collapse = sidebar?.querySelector('[data-flux-sidebar-collapse]');
                        const collapseButton = collapse?.querySelector('button') ?? collapse;
                        collapseButton?.click();
                    "
                    class="mx-auto block h-10 w-[170px] overflow-hidden"
                    title="Toggle sidebar"
                >
                    <img
                        src="{{ asset('logo/attendance_logo.png') }}"
                        alt="Attendance Logo"
                        class="block h-full w-full object-contain object-center"
                    />
                </a>
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>
            <div class="mx-2 border-b border-zinc-200 dark:border-zinc-700"></div>
            <flux:sidebar.nav class="mt-1">
                <flux:sidebar.group :heading="__('Main')">
                    <flux:sidebar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Dashboard</flux:sidebar.item>
                    <flux:sidebar.item icon="cog" :href="route('system-settings')" :current="request()->routeIs('system-settings')" wire:navigate>System Settings</flux:sidebar.item>
                    <flux:sidebar.item icon="clipboard-document-list" :href="route('attendance-logs')" :current="request()->routeIs('attendance-logs')" wire:navigate>Attendance Logs</flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>
        </flux:sidebar>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
