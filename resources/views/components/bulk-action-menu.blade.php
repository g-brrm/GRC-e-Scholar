@props([
    'selectedCount' => 0,
    'selectedLabel' => 'records',
    'deselectAction' => 'updatedSelectPage(false)',
    'singleSelectionMessage' => null,
])

@if ($selectedCount > 0)
    <div data-bulk-action-surface class="flex flex-wrap items-center gap-2">
        @if ($selectedCount === 1)
            <div data-bulk-single-selection class="flex flex-wrap items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/20 dark:text-amber-200" role="status">
                {{ $singleSelectionMessage ?? "Select at least one more {$selectedLabel} to open bulk actions." }}
                <button type="button" class="font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600" wire:click="{{ $deselectAction }}">Deselect</button>
            </div>
        @else
            <span class="text-xs font-medium text-sky-800 dark:text-sky-200" role="status">
                Bulk actions for {{ $selectedCount }} selected {{ $selectedLabel }}
            </span>
            <flux:dropdown position="bottom" align="start" data-bulk-action-dropdown>
                <flux:button type="button" icon="bars-3-bottom-left">Bulk action</flux:button>
                <flux:menu>
                    <flux:menu.item as="button" type="button" icon="x-mark" class="w-full cursor-pointer" wire:click="{{ $deselectAction }}">Deselect all</flux:menu.item>
                    <flux:menu.separator />
                    {{ $slot }}
                </flux:menu>
            </flux:dropdown>
        @endif
    </div>
@endif
