@props([
    'section' => 'Scholarship Operations',
    'title',
    'icon',
    'description' => null,
    'managementTitle' => null,
    'managementDescription' => null,
])

<div>
    <flux:breadcrumbs>
        <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ $section }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $title }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="mt-4 flex items-center gap-3">
        <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
            <flux:icon :name="$icon" class="size-5" />
        </div>
        <flux:heading size="xl">{{ $title }}</flux:heading>
    </div>

    @if ($description)
        <flux:text class="mt-2 max-w-3xl">{{ $description }}</flux:text>
    @endif
</div>

@if ($managementTitle || isset($actions))
    <div class="admin-header">
        <div>
            @if ($managementTitle)
                <flux:heading>{{ $managementTitle }}</flux:heading>
            @endif
            @if ($managementDescription)
                <flux:subheading>{{ $managementDescription }}</flux:subheading>
            @endif
        </div>

        @if (isset($actions) && trim((string) $actions) !== '')
            <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-full sm:flex-wrap sm:items-center sm:justify-end min-[1700px]:w-auto">
                {{ $actions }}
            </div>
        @endif
    </div>
@endif

<flux:separator class="mb-6" />
