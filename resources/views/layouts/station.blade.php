<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" style="background-color: #0a0a0a" x-data x-init="$store.kioskTheme.init()">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col antialiased" style="background: var(--kiosk-surface-sunken); color: var(--kiosk-text);">
        <header class="shrink-0 border-b" style="border-color: var(--kiosk-border); background: var(--kiosk-surface);">
            <div class="flex min-h-16 w-full items-center gap-3 px-4 sm:px-6">
                <a href="{{ route('scholarship.attendance.station') }}" aria-label="Attendance station home" class="flex h-10 w-28 shrink-0 items-center">
                    <img src="{{ asset('logo/attendance_logo.png') }}" alt="Attendance Logo" class="block h-full w-full object-contain object-left">
                </a>

                <div class="ml-auto flex shrink-0 items-center gap-3">
                    <span class="hidden max-w-48 truncate text-xs font-semibold text-[var(--kiosk-text-muted)] sm:inline" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-0 py-2 text-xs font-bold transition hover:text-[var(--kiosk-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--kiosk-accent)]/30"
                            style="color: var(--kiosk-text-muted);"
                        >
                            <flux:icon.arrow-right-start-on-rectangle class="size-4" />
                            <span>Log out</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex min-h-0 flex-1 flex-col">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>
