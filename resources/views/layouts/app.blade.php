<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="flex min-w-0 flex-col">
        <div class="min-w-0 flex-1">
            {{ $slot }}
        </div>

        <x-app-footer />
    </flux:main>
</x-layouts::app.sidebar>
