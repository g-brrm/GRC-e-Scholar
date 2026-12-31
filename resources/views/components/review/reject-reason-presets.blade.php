@props([
    'presets' => [],
    'model' => 'rejectionReason',
    'alpineTarget' => null,
    'label' => 'Rejection Reason',
    'placeholder' => 'Choose a preset or type your own reason',
    'required' => false,
    'maxlength' => 1000,
    'id' => null,
])

<x-preset-reason-input
    :presets="$presets"
    :model="$model"
    :alpine-target="$alpineTarget"
    :label="$label"
    :placeholder="$placeholder"
    :required="$required"
    :maxlength="$maxlength"
    :id="$id"
    {{ $attributes }}
/>
