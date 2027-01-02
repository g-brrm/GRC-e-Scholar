@props([
    'section' => 'Scholarship Operations',
    'title',
    'icon',
    'description' => null,
    'managementTitle' => null,
    'managementDescription' => null,
])

<div class="space-y-1">
    <flux:breadcrumbs class="hidden lg:flex">
        <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ $section }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $title }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <div class="hidden min-w-0 lg:block">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="neu-content-icon flex size-9 shrink-0 items-center justify-center rounded-lg">
                    <flux:icon :name="$icon" class="size-4.5" />
                </div>
                <flux:heading level="1" size="xl" class="leading-tight">{{ $title }}</flux:heading>
            </div>
            @if ($description)
                <flux:text class="mt-1 max-w-3xl text-sm">{{ $description }}</flux:text>
            @endif
        </div>

        @if (isset($actions) && trim((string) $actions) !== '')
            <div class="flex min-w-0 flex-wrap items-center gap-2 sm:justify-end">
                {{ $actions }}
            </div>
        @endif
    </div>

    @if (filled($managementTitle))
        <div class="lg:mt-4 lg:border-t lg:border-zinc-200 lg:pt-3 dark:lg:border-zinc-800">
            <flux:heading size="lg" class="leading-tight">{{ $managementTitle }}</flux:heading>
            @if (filled($managementDescription))
                <flux:text class="mt-1 max-w-3xl text-sm">{{ $managementDescription }}</flux:text>
            @endif
        </div>
    @endif
</div>

<flux:separator class="my-3 hidden lg:block" />
