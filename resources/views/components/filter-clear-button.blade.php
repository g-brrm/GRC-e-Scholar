@props([
    'label' => 'Clear filters',
    'size' => 'sm',
    'variant' => 'outline',
])

<button
    type="button"
    aria-label="{{ $label }}"
    title="{{ $label }}"
    {{ $attributes->class('inline-flex size-10 shrink-0 items-center justify-center text-white transition-colors hover:text-zinc-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500') }}
>
    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M3.75 3a3 3 0 0 0-2.24 4.994l5.05 5.77v5.488c0 .74.402 1.42 1.05 1.77l3.5 1.909a1.5 1.5 0 0 0 2.25-1.319v-7.848l5.05-5.77A3 3 0 0 0 20.25 3H3.75Z" clip-rule="evenodd" />
    </svg>
</button>
