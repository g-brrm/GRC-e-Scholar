<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="pt-3 lg:pt-4">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
