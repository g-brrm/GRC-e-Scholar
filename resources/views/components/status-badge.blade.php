@props([
    'status' => null,
    'size' => 'sm',
])

@php
    $presented = \App\Support\StatusBadge::present($status);
@endphp

<flux:badge :color="$presented['color']" :size="$size" {{ $attributes }}>
    {{ __($presented['label']) }}
</flux:badge>
