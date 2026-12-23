<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title("What's New")] class extends Component
{
    /**
     * @return array<int, array{version: string, date: string, title: string, items: array<int, string>}>
     */
    public function releases(): array
    {
        return [
            [
                'version' => '0.9.0',
                'date' => 'December 2026',
                'title' => 'Mobile App Experience & Cleaner Student Portal',
                'items' => [
                    'Native-style bottom navigation bar and sticky app header on phones.',
                    'Decluttered Student Home with quick QR access, unified requirements checklist, and Today & Upcoming summary.',
                    'Tappable Compliance Progress Cards that show one focused detail section at a time.',
                    'Cleaner mobile tables with zero cutoff across attendance, gratis hours, and caregroup logs.',
                    'New Settings tabs with Notification preferences, My Activity history, and protected student profiles.',
                ],
            ],
            [
                'version' => '0.8.0',
                'date' => 'December 2026',
                'title' => 'Scholarship Automation & Access Improvements',
                'items' => [
                    'Automated rule-based compliance tracking for Updating and Renewal cycles.',
                    'Streamlined voucher issuance and verification workflows.',
                ],
            ],
            [
                'version' => '0.7.0',
                'date' => 'December 2026',
                'title' => 'Scholarship Workflow & Attendance Upgrades',
                'items' => [
                    'QR-based attendance scanning and instant verification logs.',
                    'Online Grade Slip and monthly Devotion Notebook submissions.',
                ],
            ],
        ];
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __("What's New") }}</flux:heading>

    @php($currentVersion = (string) config('app.version', '0.9.0'))

    <x-pages::settings.layout
        :heading="__('What\'s New')"
        :subheading="__('Current GRC e-Scholar version and recent improvements.')"
        :wide="true"
    >
        <div class="space-y-4">
            <section class="rounded-2xl p-5 text-white" style="background: linear-gradient(135deg, #AB0A0A 0%, #7f0707 100%);">
                <p class="text-xs font-semibold uppercase tracking-wider text-red-100">{{ config('app.name', 'GRC e-Scholar') }}</p>
                <div class="mt-1 flex items-baseline gap-2">
                    <h2 class="text-2xl font-bold">v{{ $currentVersion }}</h2>
                    <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-semibold">{{ __('Current version') }}</span>
                </div>
                <p class="mt-1.5 text-xs text-red-100">{{ __('You are using the latest web release of GRC e-Scholar.') }}</p>
            </section>

            <div class="space-y-3">
                @foreach ($this->releases() as $release)
                    <section class="admin-card p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <flux:badge class="grc-tag" :color="$release['version'] === $currentVersion ? 'red' : 'zinc'" size="sm">
                                    v{{ $release['version'] }}
                                </flux:badge>
                                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $release['title'] }}</h3>
                            </div>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $release['date'] }}</span>
                        </div>
                        <ul class="mt-3 space-y-1.5 text-xs leading-5 text-zinc-600 dark:text-zinc-300">
                            @foreach ($release['items'] as $item)
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-red-600 dark:bg-red-400" aria-hidden="true"></span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </div>
    </x-pages::settings.layout>
</section>
