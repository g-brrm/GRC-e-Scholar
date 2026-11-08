@props([
    'model',
    'options' => [],
    'value' => null,
    'containerClass' => '',
])

@php
    $normalizedOptions = collect($options)->mapWithKeys(function ($label, $optionValue) {
        return [(string) $optionValue => (string) $label];
    })->all();

    $selectedValue = (string) ($value ?? '');
@endphp

<div class="w-full {{ $containerClass }}">
    <select
        class="grc-filter-select"
        wire:change="setFilter(@js($model), $event.target.value)"
    >
        @foreach ($normalizedOptions as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selectedValue === $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</div>
