@props([
    'presets' => [],
    'model' => 'reason',
    'label' => 'Reason',
    'placeholder' => 'Choose a preset or type your own reason',
    'required' => false,
    'maxlength' => 2000,
    'id' => null,
])

<x-preset-reason-input
    :presets="$presets"
    :model="$model"
    :label="$label"
    :placeholder="$placeholder"
    :required="$required"
    :maxlength="$maxlength"
    :id="$id"
    hint="Quick reason"
    {{ $attributes }}
/>
