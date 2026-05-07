<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Main')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Dashboard</flux:sidebar.item>
                    <flux:sidebar.item icon="cog" :href="route('system-settings')" :current="request()->routeIs('system-settings')" wire:navigate>System Settings</flux:sidebar.item>
                    <flux:sidebar.item icon="calendar-days" :href="route('academic-year-semester')" :current="request()->routeIs('academic-year-semester')" wire:navigate>Academic Year & Semester</flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Administration')" class="grid">
                    <flux:sidebar.item icon="building-office-2" :href="route('departments')" :current="request()->routeIs('departments')" wire:navigate>Departments</flux:sidebar.item>
                    <flux:sidebar.item icon="shield-check" :href="route('administrators')" :current="request()->routeIs('administrators')" wire:navigate>Administrators</flux:sidebar.item>
                    <flux:sidebar.item icon="key" :href="route('user-access')" :current="request()->routeIs('user-access')" wire:navigate>User Access</flux:sidebar.item>
                    <flux:sidebar.item icon="user-group" :href="route('roles')" :current="request()->routeIs('roles')" wire:navigate>Roles</flux:sidebar.item>
                    <flux:sidebar.item icon="lock-closed" :href="route('permissions')" :current="request()->routeIs('permissions')" wire:navigate>Permissions</flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('User Management')" class="grid">
                    <flux:sidebar.item icon="academic-cap" :href="route('students')" :current="request()->routeIs('students')" wire:navigate>Students</flux:sidebar.item>
                    <flux:sidebar.item icon="briefcase" :href="route('employees')" :current="request()->routeIs('employees')" wire:navigate>Employees</flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Attendance')" class="grid">
                    <flux:sidebar.item icon="computer-desktop" :href="route('department-terminal-access')" :current="request()->routeIs('department-terminal-access')" wire:navigate>Department Terminal Access</flux:sidebar.item>
                    <flux:sidebar.item icon="device-phone-mobile" :href="route('attendance-terminal')" :current="request()->routeIs('attendance-terminal')" wire:navigate>Attendance Terminal</flux:sidebar.item>
                    <flux:sidebar.item icon="clipboard-document-list" :href="route('attendance-logs')" :current="request()->routeIs('attendance-logs')" wire:navigate>Attendance Logs</flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <flux:header class="lg:hidden">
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

        <x-theme-toggle />`r`n`r`n        @fluxScripts
    </body>
</html>
