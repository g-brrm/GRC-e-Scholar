@props([
    'label',
    'model' => null,
    'options' => [],
    'placeholder' => 'Select an option',
    'value' => null,
    'required' => false,
])

@php
    $normalizedOptions = collect($options)->mapWithKeys(function ($optionLabel, $optionValue) {
        return [(string) $optionValue => (string) $optionLabel];
    })->all();

    $selectedValue = (string) ($value ?? '');
    $hasExplicitEmptyOption = array_key_exists('', $normalizedOptions);
    $selectId = 'form-dropdown-'.str_replace(['.', '[', ']'], '-', (string) $model);
@endphp

<div {{ $attributes->except('class') }} class="{{ $attributes->get('class') }}">
    <label for="{{ $selectId }}" class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">
        {{ $label }}
        @if ($required)
            <span class="text-rose-500" aria-hidden="true">*</span>
        @endif
    </label>

    <select
        id="{{ $selectId }}"
        @if (filled($model)) wire:model="{{ $model }}" @endif
        class="grc-filter-select mt-1"
        @required($required)
    >
        @unless ($hasExplicitEmptyOption)
            <option value="" @selected($selectedValue === '')>{{ $placeholder }}</option>
        @endunless

        @foreach ($normalizedOptions as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selectedValue === $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</div>
