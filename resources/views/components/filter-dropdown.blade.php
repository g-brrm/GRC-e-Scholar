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

<div x-data="{ open: false }" @keydown.escape.window="open = false" class="grc-filter-dropdown {{ $containerClass }}" :class="{ 'is-open': open }">
    <button
        type="button"
        @click="open = !open"
        class="grc-filter-trigger"
        aria-haspopup="listbox"
        :aria-expanded="open"
    >
        <span class="grc-filter-trigger-label">{{ $selectedLabel }}</span>
        <svg class="grc-filter-trigger-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M6 8l4 4 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </button>

    <div
        x-show="open"
        x-transition.origin.top
        @click.outside="open = false"
        class="grc-filter-menu"
        role="listbox"
        style="display: none;"
    >
        @foreach ($normalizedOptions as $optionValue => $optionLabel)
            @php
                $isSelected = $selectedValue === (string) $optionValue;
            @endphp
            <button
                type="button"
                @click="$wire.set({{ \Illuminate\Support\Js::from($model) }}, {{ \Illuminate\Support\Js::from($optionValue) }}); open = false"
                class="grc-filter-option {{ $isSelected ? 'is-selected' : '' }}"
                role="option"
                aria-selected="{{ $isSelected ? 'true' : 'false' }}"
            >
                {{ $optionLabel }}
            </button>
        @endforeach
    </div>
</div>
