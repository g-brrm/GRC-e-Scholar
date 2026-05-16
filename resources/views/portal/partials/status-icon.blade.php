@if ($statusIcon === 'check')
    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <circle cx="10" cy="10" r="7.25" stroke="currentColor" stroke-width="1.5" />
        <path d="M6.7 10.1l2.1 2.1 4.6-4.8" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
@elseif ($statusIcon === 'clock')
    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <circle cx="10" cy="10" r="7.25" stroke="currentColor" stroke-width="1.5" />
        <path d="M10 6.25v4.05l2.9 1.65" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
@elseif ($statusIcon === 'warning')
    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <path d="M10 3.25L17.1 16H2.9L10 3.25z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
        <path d="M10 7.5v4.25M10 14.2h.01" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
    </svg>
@elseif ($statusIcon === 'x')
    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <circle cx="10" cy="10" r="7.25" stroke="currentColor" stroke-width="1.5" />
        <path d="M7.2 7.2l5.6 5.6M12.8 7.2l-5.6 5.6" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
    </svg>
@else
    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <circle cx="10" cy="10" r="7.25" stroke="currentColor" stroke-width="1.5" />
        <path d="M10 8.35h.01M10 10.1v3.15" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
    </svg>
@endif
