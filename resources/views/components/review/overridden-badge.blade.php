@props([
    'reason' => null,
    'approverName' => null,
    'createdAt' => null,
])

@php
    $tooltipParts = array_filter([
        filled($reason) ? 'Reason: '.$reason : null,
        filled($approverName) ? 'By: '.$approverName : null,
        $createdAt ? \Carbon\CarbonImmutable::parse($createdAt)->setTimezone('Asia/Manila')->format('M d, Y h:i A') : null,
    ]);
    $tooltip = implode(' · ', $tooltipParts);
@endphp

<flux:badge
    size="sm"
    color="purple"
    data-overridden-badge
    :title="$tooltip !== '' ? $tooltip : 'Approved via administrative override'"
    {{ $attributes }}
>
    Overridden
</flux:badge>
