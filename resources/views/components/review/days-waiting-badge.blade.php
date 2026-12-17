@props([
    'since' => null,
    'threshold' => \App\Support\ReviewPresets::OVERDUE_DAYS_THRESHOLD,
])

@php
    $days = null;
    if ($since !== null) {
        $start = \Carbon\CarbonImmutable::parse($since)->setTimezone('Asia/Manila')->startOfDay();
        $today = \Carbon\CarbonImmutable::now('Asia/Manila')->startOfDay();
        $days = max(0, (int) $start->diffInDays($today, false));
    }

    $isOverdue = $days !== null && $days >= (int) $threshold;
    $label = match (true) {
        $days === null => null,
        $days === 0 => 'Today',
        $days === 1 => '1d waiting',
        $isOverdue => "{$days}d overdue",
        default => "{$days}d waiting",
    };

    $color = match (true) {
        $isOverdue => 'rose',
        $days !== null && $days >= max(1, (int) $threshold - 1) => 'amber',
        default => 'zinc',
    };
@endphp

@if ($label !== null)
    <flux:badge
        size="sm"
        :color="$color"
        data-days-waiting="{{ $days }}"
        @if ($isOverdue) data-overdue="true" @endif
        {{ $attributes->class(['tabular-nums']) }}
    >
        {{ $label }}
    </flux:badge>
@endif
