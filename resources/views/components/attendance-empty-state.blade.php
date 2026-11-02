@props([
    'icon' => 'arrow-down-tray',
    'title',
    'description' => 'No records are available to display.',
])

<div
    data-attendance-empty-state
    {{ $attributes->class(['admin-empty-state flex min-h-36 w-full flex-col items-center justify-center gap-2 py-8 text-center']) }}
>
    <div class="flex size-12 items-center justify-center rounded-xl bg-zinc-100 text-zinc-400 dark:bg-zinc-800 dark:text-zinc-500">
        <flux:icon :name="$icon" class="size-6" />
    </div>

    <div class="space-y-1">
        <p class="font-medium text-[var(--admin-text)]">{{ $title }}</p>
        <p class="text-sm text-[var(--admin-text-muted)]">{{ $description }}</p>
    </div>
</div>
