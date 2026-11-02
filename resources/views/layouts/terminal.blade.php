<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" style="background-color: #0a0a0a" x-data x-init="$store.kioskTheme.init()">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col antialiased" style="background: var(--kiosk-surface-sunken); color: var(--kiosk-text);">
        <main class="flex min-h-0 flex-1 flex-col">
            {{ $slot }}
        </main>

        <x-app-footer />

        @fluxScripts
    </body>
</html>
