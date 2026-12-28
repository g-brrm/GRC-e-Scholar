@props([
    'heading' => '',
    'subheading' => '',
    'wide' => false,
])

@php
    $settingsUser = auth()->user();
    $canManageSystem = $settingsUser?->hasEffectivePermission('system_settings.manage')
        || $settingsUser?->hasEffectivePermission('scholarship.rules.manage');
@endphp

<div class="admin-page min-w-0 space-y-4">
    {{-- Mobile back link --}}
    <div class="lg:hidden">
        <a
            href="{{ route('settings.index') }}"
            wire:navigate
            class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-600 transition hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
        >
            <flux:icon.chevron-left class="size-4" />
            <span>{{ __('Back to Settings') }}</span>
        </a>
    </div>

    <div class="flex flex-col items-start gap-6 lg:flex-row">
        {{-- Desktop settings sidebar --}}
        <aside class="hidden w-56 shrink-0 lg:block" aria-label="Settings navigation">
            <flux:navlist>
                <flux:navlist.group :heading="__('Account')">
                    <flux:navlist.item :href="route('profile.edit')" :current="request()->routeIs('profile.edit', 'settings.index')" icon="user" wire:navigate>{{ __('Profile') }}</flux:navlist.item>
                    <flux:navlist.item :href="route('security.edit')" :current="request()->routeIs('security.edit')" icon="shield-check" wire:navigate>{{ __('Security') }}</flux:navlist.item>
                    <flux:navlist.item :href="route('activity-logs.show')" :current="request()->routeIs('activity-logs.show')" icon="clock" wire:navigate>{{ __('My Activity') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('Preferences')" class="mt-4">
                    <flux:navlist.item :href="route('appearance.edit')" :current="request()->routeIs('appearance.edit')" icon="moon" wire:navigate>{{ __('Appearance') }}</flux:navlist.item>
                    <flux:navlist.item :href="route('notifications.edit')" :current="request()->routeIs('notifications.edit')" icon="bell" wire:navigate>{{ __('Notifications') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('About')" class="mt-4">
                    <flux:navlist.item :href="route('version-history.show')" :current="request()->routeIs('version-history.show')" icon="sparkles" wire:navigate>{{ __("What's New") }}</flux:navlist.item>
                    @if ($canManageSystem)
                        <flux:navlist.item :href="route('system-settings')" :current="request()->routeIs('system-settings')" icon="cog-6-tooth" wire:navigate>{{ __('System Settings') }}</flux:navlist.item>
                    @endif
                </flux:navlist.group>
            </flux:navlist>
        </aside>

        <flux:separator class="hidden lg:block" vertical />

        <div class="min-w-0 flex-1 w-full">
            @if (filled($heading) || filled($subheading))
                <div class="space-y-0.5">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $heading }}</h2>
                    @if (filled($subheading))
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $subheading }}</p>
                    @endif
                </div>
            @endif

            <div class="{{ filled($heading) || filled($subheading) ? 'mt-4 ' : '' }}w-full {{ $wide ? 'max-w-5xl' : 'max-w-3xl' }}">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
