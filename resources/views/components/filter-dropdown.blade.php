@props([
    'model',
    'options' => [],
    'value' => null,
    'containerClass' => '',
    'placeholder' => 'Select option',
])

@php
    $normalizedOptions = collect($options)->mapWithKeys(function ($label, $optionValue) {
        return [(string) $optionValue => (string) $label];
    })->all();

    $selectedValue = (string) ($value ?? '');
    $selectedLabel = $normalizedOptions[$selectedValue] ?? $placeholder;
@endphp

<div
    class="grc-filter-dropdown {{ $containerClass }}"
    x-data="{
        open: false,
        model: @js($model),
        selectedValue: @js($selectedValue),
        selectedLabel: @js($selectedLabel),
        choose(value, label) {
            this.selectedValue = value;
            this.selectedLabel = label;
            this.open = false;
        },
    }"
    x-bind:class="{ 'is-open': open }"
    x-on:keydown.escape.window="open = false"
    x-on:click.outside="open = false"
>
    <button
        type="button"
        class="grc-filter-trigger"
        x-on:click.stop="open = !open"
        x-bind:aria-expanded="open.toString()"
        aria-haspopup="listbox"
    >
        <span class="grc-filter-trigger-label" x-text="selectedLabel"></span>
        <svg class="grc-filter-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
        </svg>
    </button>

    <div
        x-cloak
        x-show="open"
        class="grc-filter-menu"
        role="listbox"
    >
        @foreach ($normalizedOptions as $optionValue => $optionLabel)
            <button
                type="button"
                class="grc-filter-option"
                x-bind:class="{ 'is-selected': selectedValue === @js((string) $optionValue) }"
                x-on:click="choose(@js((string) $optionValue), @js((string) $optionLabel))"
                wire:click="setFilter(@js($model), @js((string) $optionValue))"
                wire:key="filter-{{ $model }}-{{ md5((string) $optionValue) }}"
                role="option"
                x-bind:aria-selected="(selectedValue === @js((string) $optionValue)).toString()"
            >
                {{ $optionLabel }}
            </button>
        @endforeach
    </div>
</div>
