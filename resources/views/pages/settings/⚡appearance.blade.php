<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Choose the interface theme for your workspace')" :wide="true">
        <div x-data class="grid gap-4 sm:grid-cols-3" role="radiogroup" aria-label="{{ __('Theme preference') }}">
            @php
                $themes = [
                    [
                        'value' => 'light',
                        'label' => __('Light'),
                        'desc' => __('Bright surface for daytime or brightly lit offices.'),
                        'icon' => 'sun',
                        'previewBg' => 'bg-zinc-100 border-zinc-200',
                        'previewTop' => 'bg-white border-zinc-200',
                        'previewBar' => 'bg-zinc-300',
                        'previewAccent' => 'bg-red-600',
                    ],
                    [
                        'value' => 'dark',
                        'label' => __('Dark'),
                        'desc' => __('Low-glare dark workspace for extended sessions.'),
                        'icon' => 'moon',
                        'previewBg' => 'bg-zinc-950 border-zinc-800',
                        'previewTop' => 'bg-zinc-900 border-zinc-800',
                        'previewBar' => 'bg-zinc-700',
                        'previewAccent' => 'bg-red-500',
                    ],
                    [
                        'value' => 'system',
                        'label' => __('System'),
                        'desc' => __('Automatically matches your device appearance.'),
                        'icon' => 'computer-desktop',
                        'previewBg' => 'bg-gradient-to-r from-zinc-100 via-zinc-100 to-zinc-950 border-zinc-300 dark:border-zinc-700',
                        'previewTop' => 'bg-white/80 dark:bg-zinc-900/80 border-zinc-300 dark:border-zinc-700',
                        'previewBar' => 'bg-zinc-400 dark:bg-zinc-600',
                        'previewAccent' => 'bg-red-600',
                    ],
                ];
            @endphp

            @foreach ($themes as $theme)
                <button
                    type="button"
                    role="radio"
                    x-bind:aria-checked="($flux.appearance === '{{ $theme['value'] }}').toString()"
                    x-on:click="$flux.appearance = '{{ $theme['value'] }}'"
                    x-bind:class="$flux.appearance === '{{ $theme['value'] }}'
                        ? 'border-red-600 ring-2 ring-red-600/25 bg-red-500/5'
                        : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-800 dark:hover:border-zinc-700 bg-white dark:bg-zinc-900/60'"
                    class="group flex flex-col rounded-xl border p-3.5 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                >
                    <div class="mb-3 h-20 w-full overflow-hidden rounded-lg border p-2 {{ $theme['previewBg'] }}">
                        <div class="flex h-full flex-col justify-between rounded border p-2 {{ $theme['previewTop'] }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="h-1.5 w-10 rounded-full {{ $theme['previewBar'] }}"></span>
                                <span class="size-2 rounded-full {{ $theme['previewAccent'] }}"></span>
                            </div>
                            <div class="space-y-1.5">
                                <span class="block h-1.5 w-full rounded-full {{ $theme['previewBar'] }} opacity-70"></span>
                                <span class="block h-1.5 w-2/3 rounded-full {{ $theme['previewBar'] }} opacity-45"></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <flux:icon :name="$theme['icon']" class="size-4 text-zinc-700 dark:text-zinc-200" />
                            <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $theme['label'] }}</span>
                        </div>
                        <span
                            x-show="$flux.appearance === '{{ $theme['value'] }}'"
                            class="inline-flex size-5 items-center justify-center rounded-full bg-red-600 text-white"
                        >
                            <flux:icon.check class="size-3" />
                        </span>
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $theme['desc'] }}</p>
                </button>
            @endforeach
        </div>
    </x-pages::settings.layout>
</section>
