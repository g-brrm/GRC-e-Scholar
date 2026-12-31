<?php

use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Notification preferences')] class extends Component
{
    public bool $deadlines_and_schedules = true;

    public bool $application_and_documents = true;

    public bool $action_required = true;

    public bool $security_alerts = true;

    public function mount(): void
    {
        $prefs = Auth::user()?->notification_preferences ?? [];

        $this->deadlines_and_schedules = (bool) ($prefs['deadlines_and_schedules'] ?? true);
        $this->application_and_documents = (bool) ($prefs['application_and_documents'] ?? true);
        $this->action_required = (bool) ($prefs['action_required'] ?? true);
        $this->security_alerts = (bool) ($prefs['security_alerts'] ?? true);
    }

    public function savePreferences(): void
    {
        $validated = $this->validate([
            'deadlines_and_schedules' => ['boolean'],
            'application_and_documents' => ['boolean'],
            'action_required' => ['boolean'],
            'security_alerts' => ['boolean'],
        ]);

        Auth::user()?->forceFill([
            'notification_preferences' => $validated,
        ])->save();

        Flux::toast(variant: 'success', text: __('Notification preferences saved.'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Notification preferences') }}</flux:heading>

    <x-pages::settings.layout
        :heading="__('Notifications')"
        :subheading="__('Choose which alerts you want to receive for your scholarship account.')"
    >
        <form wire:submit="savePreferences" class="space-y-4">
            <section class="admin-card divide-y divide-zinc-200 overflow-hidden dark:divide-zinc-800">
                <div class="flex items-center justify-between gap-4 p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Deadlines & schedules') }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Updating windows, renewal schedules, and upcoming fellowships.') }}</p>
                    </div>
                    <flux:switch wire:model="deadlines_and_schedules" aria-label="{{ __('Deadlines & schedules') }}" />
                </div>

                <div class="flex items-center justify-between gap-4 p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Application & document updates') }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('When your Grade Slip, Devotion, Updating, or Renewal is reviewed.') }}</p>
                    </div>
                    <flux:switch wire:model="application_and_documents" aria-label="{{ __('Application & document updates') }}" />
                </div>

                <div class="flex items-center justify-between gap-4 p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Action required reminders') }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Reminders when a document is rejected or a requirement is missing.') }}</p>
                    </div>
                    <flux:switch wire:model="action_required" aria-label="{{ __('Action required reminders') }}" />
                </div>

                <div class="flex items-center justify-between gap-4 p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Security & login alerts') }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Password changes, two-factor updates, and account security notices.') }}</p>
                    </div>
                    <flux:switch wire:model="security_alerts" aria-label="{{ __('Security & login alerts') }}" />
                </div>
            </section>

            <div class="flex items-center gap-3">
                <flux:button variant="primary" type="submit" icon="check" wire:loading.attr="disabled" wire:target="savePreferences" data-test="save-notification-preferences">
                    {{ __('Save preferences') }}
                </flux:button>
            </div>
        </form>
    </x-pages::settings.layout>
</section>
