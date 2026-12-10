@props([
    'label',
    'value' => null,
    'long' => null,
])

@php
    $text = (string) ($value ?? '');
    $hasSlot = trim((string) $slot) !== '';
    $isLong = $long ?? (filled($text) && mb_strlen($text) > 24);
@endphp

@if ($isLong)
    <div class="border-b border-zinc-100 px-4 py-2 last:border-b-0 dark:border-zinc-700/50">
        <dt class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">{{ $label }}</dt>
        <dd class="mt-0.5 break-words text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $hasSlot ? $slot : $text }}</dd>
    </div>
@else
    <div class="flex items-baseline justify-between gap-4 border-b border-zinc-100 px-4 py-2 last:border-b-0 dark:border-zinc-700/50">
        <dt class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
        <dd class="min-w-0 truncate text-right text-sm font-medium text-zinc-900 dark:text-zinc-100" @if ($hasSlot) @else title="{{ $text }}" @endif>{{ $hasSlot ? $slot : $text }}</dd>
    </div>
@endif
