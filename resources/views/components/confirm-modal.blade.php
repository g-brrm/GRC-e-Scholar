@props([
    'show' => false,
    'title' => 'Confirm Action',
    'confirmLabel' => 'Confirm',
    'cancelLabel' => 'Cancel',
    'confirmAction' => null,
    'cancelAction' => null,
    'variant' => 'danger',
    'zIndex' => 'z-[70]',
])

@php
    $buttonVariant = $variant === 'danger' ? 'danger' : 'primary';
    $titleId = 'confirm-modal-title-'.md5($title.'-'.($confirmAction ?? ''));
@endphp

@if ($show)
    <div
        class="grc-modal-backdrop {{ $zIndex }}"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $titleId }}"
        @if ($cancelAction)
            x-data
            x-on:keydown.escape.window="$wire.{{ $cancelAction }}()"
            x-on:click.self="$wire.{{ $cancelAction }}()"
        @endif
    >
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 id="{{ $titleId }}">{{ $title }}</h3>

            <div class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                {{ $slot }}
            </div>

            <div class="grc-modal-footer">
                @if ($cancelAction)
                    <flux:button type="button" variant="filled" wire:click="{{ $cancelAction }}">
                        {{ $cancelLabel }}
                    </flux:button>
                @endif

                @if ($confirmAction)
                    <flux:button
                        type="button"
                        :variant="$buttonVariant"
                        wire:click="{{ $confirmAction }}"
                        wire:loading.attr="disabled"
                        wire:target="{{ $confirmAction }}"
                    >
                        <span wire:loading.remove wire:target="{{ $confirmAction }}">{{ $confirmLabel }}</span>
                        <span wire:loading wire:target="{{ $confirmAction }}">Processing…</span>
                    </flux:button>
                @endif
            </div>
        </div>
    </div>
@endif
