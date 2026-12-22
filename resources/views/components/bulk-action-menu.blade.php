@props([
    'selectedCount' => 0,
    'selectedLabel' => 'records',
    'deselectAction' => 'updatedSelectPage(false)',
    'singleSelectionMessage' => null,
    'bare' => false,
])

@if ($selectedCount > 0)
    <div
        data-bulk-action-surface
        class="{{ $bare ? 'mt-3 flex flex-wrap items-center justify-between gap-2' : 'sticky bottom-3 z-30 mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-zinc-200/90 bg-white/95 px-4 py-2.5 shadow-lg backdrop-blur supports-[backdrop-filter]:bg-white/85 dark:border-zinc-700/80 dark:bg-zinc-900/95 dark:supports-[backdrop-filter]:bg-zinc-900/85' }}"
    >
        @if ($selectedCount === 1)
            <div data-bulk-single-selection class="flex w-full flex-wrap items-center justify-between gap-2 text-xs text-amber-800 dark:text-amber-200" role="status">
                <span>{{ $singleSelectionMessage ?? "Select at least one more {$selectedLabel} to open bulk actions." }}</span>
                <button type="button" class="font-semibold underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600" wire:click="{{ $deselectAction }}">Deselect</button>
            </div>
        @else
            <span class="text-xs font-semibold tabular-nums text-sky-800 dark:text-sky-200" role="status">
                Bulk actions for {{ $selectedCount }} selected {{ $selectedLabel }}
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <flux:dropdown position="top" align="end" data-bulk-action-dropdown>
                    <flux:button type="button" size="sm" variant="primary" icon="bars-3-bottom-left">Bulk action</flux:button>
                    <flux:menu>
                        <flux:menu.item as="button" type="button" icon="x-mark" class="w-full cursor-pointer" wire:click="{{ $deselectAction }}">Deselect all</flux:menu.item>
                        <flux:menu.separator />
                        {{ $slot }}
                    </flux:menu>
                </flux:dropdown>
            </div>
        @endif
    </div>
@endif
