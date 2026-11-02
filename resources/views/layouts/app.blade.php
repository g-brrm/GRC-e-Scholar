<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="flex flex-col">
        <div class="flex-1">
            {{ $slot }}
        </div>

        <x-app-footer />
    </flux:main>
</x-layouts::app.sidebar>
