@props([
    'model',
    'options' => [],
    'value' => null,
    'containerClass' => '',
    'label' => null,
])

@php
    $normalizedOptions = collect($options)->mapWithKeys(function ($label, $optionValue) {
        return [(string) $optionValue => (string) $label];
    })->all();

    $selectedValue = (string) ($value ?? '');
    $filterName = preg_replace('/(Filter|Scope)$/', '', (string) $model);
    $accessibleLabel = $label ?: 'Filter by '.str($filterName)->headline();
    $selectId = 'filter-'.str($model)->slug();
@endphp

<div class="w-full {{ $containerClass }}">
    <label for="{{ $selectId }}" class="sr-only">{{ $accessibleLabel }}</label>
    <select
        id="{{ $selectId }}"
        class="grc-filter-select"
        aria-label="{{ $accessibleLabel }}"
        wire:change="setFilter(@js($model), $event.target.value)"
    >
        @foreach ($normalizedOptions as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selectedValue === $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</div>
