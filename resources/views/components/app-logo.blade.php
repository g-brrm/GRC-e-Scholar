@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand class="px-0! w-full justify-center" {{ $attributes }}>
        <x-slot name="logo" class="flex items-center justify-center h-10! w-35! min-w-0! rounded-none! overflow-hidden">
            <x-app-logo-icon class="h-full w-full max-w-none origin-left scale-[1.8] object-left object-contain" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Laravel Starter Kit" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-md bg-accent-content text-accent-foreground">
            <x-app-logo-icon class="h-6 w-auto" />
        </x-slot>
    </flux:brand>
@endif
