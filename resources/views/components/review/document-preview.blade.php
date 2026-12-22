@props([
    'url' => '',
    'label' => 'Document',
    'isImage' => false,
    'unavailable' => false,
    'unavailableReason' => 'The private document file is unavailable or could not be resolved.',
    'documentId' => null,
    'canRequestReupload' => false,
    'requestReuploadAction' => null,
    'canOverride' => false,
    'overrideAction' => null,
    'minHeight' => 'min-h-[290px]',
])

<div
    x-data="{
        showOverrideForm: false,
        overrideReason: '',
    }"
    {{ $attributes->class(['flex min-h-0 flex-1 flex-col bg-zinc-50/70 dark:bg-zinc-950/60']) }}
    data-review-document-preview
>
    @if ($unavailable)
        <div
            data-document-unavailable-fallback
            class="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center"
            role="alert"
        >
            <div class="inline-flex size-10 items-center justify-center rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400">
                <flux:icon.exclamation-triangle class="size-5" />
            </div>
            <div class="max-w-md space-y-1">
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $label }} preview unavailable</p>
                <p class="text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $unavailableReason }}</p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                @if ($canRequestReupload && $requestReuploadAction)
                    <flux:button
                        type="button"
                        size="xs"
                        variant="filled"
                        icon="arrow-up-tray"
                        wire:click="{{ $requestReuploadAction }}"
                        wire:loading.attr="disabled"
                        wire:target="{{ $requestReuploadAction }}"
                    >
                        <span wire:loading.remove wire:target="{{ $requestReuploadAction }}">Request Re-upload</span>
                        <span wire:loading wire:target="{{ $requestReuploadAction }}">Requesting…</span>
                    </flux:button>
                @endif

                @if ($canOverride && $overrideAction)
                    <flux:button
                        type="button"
                        size="xs"
                        variant="outline"
                        icon="shield-exclamation"
                        x-on:click="showOverrideForm = !showOverrideForm"
                    >
                        Approve Anyway (Override)
                    </flux:button>
                @endif
            </div>

            @if ($canOverride && $overrideAction)
                <div
                    x-show="showOverrideForm"
                    x-cloak
                    class="mt-2 w-full max-w-md space-y-2 rounded-lg border border-purple-200 bg-purple-50/70 p-3 text-left dark:border-purple-900/60 dark:bg-purple-950/30"
                >
                    <label class="block text-xs font-semibold text-purple-900 dark:text-purple-200">
                        Override reason <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        x-model="overrideReason"
                        rows="2"
                        maxlength="1000"
                        placeholder="Explain why this document/request is being approved without the stored file..."
                        class="w-full rounded-md border border-purple-300 bg-white px-2.5 py-1.5 text-xs text-zinc-900 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/30 dark:border-purple-800 dark:bg-zinc-950 dark:text-zinc-100"
                    ></textarea>
                    @error('overrideReason')
                        <p role="alert" class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                    <div class="flex items-center justify-end gap-2">
                        <flux:button type="button" size="xs" variant="ghost" x-on:click="showOverrideForm = false; overrideReason = ''">Cancel</flux:button>
                        <flux:button
                            type="button"
                            size="xs"
                            variant="primary"
                            x-on:click="$wire.call(@js($overrideAction), {{ $documentId ?? 'null' }}, overrideReason)"
                            wire:loading.attr="disabled"
                            wire:target="{{ $overrideAction }}"
                        >
                            <span wire:loading.remove wire:target="{{ $overrideAction }}">Confirm Override</span>
                            <span wire:loading wire:target="{{ $overrideAction }}">Saving…</span>
                        </flux:button>
                    </div>
                </div>
            @endif
        </div>
    @elseif (filled($url))
        <div class="flex h-full min-h-0 flex-1 flex-col">
            @if ($isImage)
                <div class="flex flex-1 items-center justify-center overflow-auto p-4">
                    <img src="{{ $url }}" alt="{{ $label }}" class="max-h-[420px] max-w-full object-contain" />
                </div>
            @else
                <iframe src="{{ $url }}" title="{{ $label }}" class="h-full w-full flex-1 border-0 {{ $minHeight }}"></iframe>
            @endif
        </div>
    @else
        <div class="flex flex-1 items-center justify-center p-6 text-xs text-zinc-500 dark:text-zinc-400">
            No document uploaded for preview.
        </div>
    @endif
</div>
