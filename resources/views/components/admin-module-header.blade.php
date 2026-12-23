@props([
    'section' => 'Scholarship Operations',
    'title',
    'icon',
    'description' => null,
    'managementTitle' => null,
    'managementDescription' => null,
])

<div class="hidden space-y-1 lg:block">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ $section }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $title }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="neu-content-icon flex size-9 shrink-0 items-center justify-center rounded-lg">
                    <flux:icon :name="$icon" class="size-4.5" />
                </div>
                <flux:heading size="xl" class="leading-tight">{{ $title }}</flux:heading>
                @if ($managementDescription)
                    <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">{{ $managementDescription }}</span>
                @endif
            </div>
            @if ($description)
                <flux:text class="mt-1 max-w-3xl text-sm">{{ $description }}</flux:text>
            @endif
        </div>

        @if (isset($actions) && trim((string) $actions) !== '')
            <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>

@if (isset($actions) && trim((string) $actions) !== '')
    <div class="flex flex-wrap items-center gap-2 lg:hidden">
        {{ $actions }}
    </div>
@endif

<flux:separator class="my-3 hidden lg:block" />
