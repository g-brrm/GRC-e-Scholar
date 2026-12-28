<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Settings')] class extends Component
{
    //
}; ?>

@php
    $user = Auth::user();
    $roleLabel = $user?->hasRole('student')
        ? 'Student'
        : ($user?->primaryRoleName() ? str($user->primaryRoleName())->replace('_', ' ')->title()->toString() : 'Account');
    $canManageSystem = $user?->hasEffectivePermission('system_settings.manage')
        || $user?->hasEffectivePermission('scholarship.rules.manage');
    $currentVersion = (string) config('app.version', '0.9.0');
@endphp

<section class="w-full min-w-0">
    {{-- Desktop: go straight to Profile settings (single heading + left sidebar + profile form) --}}
    <div class="hidden lg:block">
        <livewire:pages::settings.profile key="desktop-settings-profile" />
    </div>

    {{-- Mobile: stacked list hub (keep lg:hidden off .admin-page because .admin-page sets unlayered display: flex) --}}
    <div class="lg:hidden">
        <div class="admin-page min-w-0 space-y-5">
        @include('partials.settings-heading')

        <div class="max-w-2xl space-y-5">
            <a href="{{ route('profile.edit') }}" wire:navigate class="admin-card mobile-list-row flex items-center gap-3 p-4">
                <flux:avatar
                    :src="$user?->avatarUrl()"
                    :name="$user?->name"
                    :initials="$user?->initials()"
                    size="lg"
                    class="size-12 shrink-0 overflow-hidden"
                />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $user?->name }}</p>
                    <p class="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $user?->user_code ?: $user?->email }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <flux:badge class="grc-tag" color="red" size="sm">{{ $roleLabel }}</flux:badge>
                    <flux:icon.chevron-right class="size-4 text-zinc-400" />
                </div>
            </a>

            <div class="space-y-1.5">
                <p class="px-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ __('Account') }}</p>
                <section class="admin-card divide-y divide-zinc-200 overflow-hidden dark:divide-zinc-800">
                    <a href="{{ route('profile.edit') }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <flux:icon.user class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Profile') }}</p>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('Profile picture and email') }}</p>
                            </div>
                        </div>
                        <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-400" />
                    </a>

                    <a href="{{ route('security.edit') }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <flux:icon.shield-check class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Security') }}</p>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('Password & two-factor auth') }}</p>
                            </div>
                        </div>
                        <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-400" />
                    </a>

                    <a href="{{ route('activity-logs.show') }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <flux:icon.clock class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('My Activity') }}</p>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('Recent logins & account actions') }}</p>
                            </div>
                        </div>
                        <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-400" />
                    </a>
                </section>
            </div>

            <div class="space-y-1.5">
                <p class="px-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ __('Preferences') }}</p>
                <section class="admin-card divide-y divide-zinc-200 overflow-hidden dark:divide-zinc-800">
                    <a href="{{ route('appearance.edit') }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <flux:icon.moon class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Appearance') }}</p>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('Light, Dark, or System theme') }}</p>
                            </div>
                        </div>
                        <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-400" />
                    </a>

                    <a href="{{ route('notifications.edit') }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <flux:icon.bell class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Notifications') }}</p>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('Deadlines, reviews & reminders') }}</p>
                            </div>
                        </div>
                        <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-400" />
                    </a>
                </section>
            </div>

            <div class="space-y-1.5">
                <p class="px-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ __('About') }}</p>
                <section class="admin-card divide-y divide-zinc-200 overflow-hidden dark:divide-zinc-800">
                    <a href="{{ route('version-history.show') }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <flux:icon.sparkles class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __("What's New") }}</p>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('Version history & recent updates') }}</p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">v{{ $currentVersion }}</span>
                            <flux:icon.chevron-right class="size-4 text-zinc-400" />
                        </div>
                    </a>

                    @if ($canManageSystem)
                        <a href="{{ route('system-settings') }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                    <flux:icon.cog-6-tooth class="size-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('System Settings') }}</p>
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('Academic terms, rules & configuration') }}</p>
                                </div>
                            </div>
                            <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-400" />
                        </a>
                    @endif
                </section>
            </div>
        </div>
        </div>
    </div>
</section>
