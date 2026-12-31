@props([
    'sidebar' => false,
])

@if($sidebar)
    <button
        type="button"
        {{ $attributes->merge(['class' => 'flex w-full cursor-pointer items-center justify-center px-4 py-3 in-data-flux-sidebar-collapsed-desktop:px-0']) }}
        x-data
        x-on:click.stop="$dispatch('flux-sidebar-toggle')"
        aria-label="Toggle sidebar"
    >
        {{-- Full logo (visible when expanded) --}}
        <img src="{{ asset('logo/attendance_logo.png') }}" alt="GRC e-Scholar Logo"
             class="h-14 w-auto object-contain in-data-flux-sidebar-collapsed-desktop:hidden" />
        {{-- Icon-only logo (visible when collapsed) --}}
        <img src="{{ asset('logo/attendance_logo.png') }}" alt="GRC e-Scholar Logo"
             class="logo-collapsed-size object-contain hidden in-data-flux-sidebar-collapsed-desktop:block in-data-flux-sidebar-collapsed-desktop:shrink-0 in-data-flux-sidebar-collapsed-desktop:translate-x-[0.15rem] in-data-flux-sidebar-collapsed-desktop:relative in-data-flux-sidebar-collapsed-desktop:top-[0.2rem]" />
    </button>
@else
    <a {{ $attributes->merge(['class' => 'flex items-center']) }}>
        <x-app-logo-icon class="size-14" />
    </a>
@endif
