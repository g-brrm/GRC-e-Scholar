<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" style="background-color: #0a0a0a" x-data x-init="$store.kioskTheme.init()">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh flex flex-col bg-white antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <x-theme-toggle />

        <div class="bg-background flex flex-1 flex-col items-center justify-center gap-4 px-6 py-4 md:px-10 md:py-6">
            <div class="flex w-full max-w-sm flex-col gap-1 sm:gap-2">
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-1 font-medium" wire:navigate>
                    <span class="flex w-full max-w-[312px] items-center justify-center rounded-md sm:max-w-[329px] md:max-w-[346px]">
                        <x-app-logo-icon class="h-auto w-full object-contain text-black dark:text-white" />
                    </span>
                    <span class="sr-only">{{ \App\Support\SystemSettings::string('app.name', (string) config('app.name', 'Laravel')) }}</span>
                </a>
                <div class="mt-2 flex flex-col gap-3 sm:mt-3">
                    {{ $slot }}
                </div>
            </div>
        </div>

        <x-app-footer class="mt-0 rounded-none border-x-0 border-b-0" />

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
