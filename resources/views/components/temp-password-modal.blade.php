@props([
    'password' => '',
])

{{-- Copied from the queueing system: resources/views/livewire/super-admin/users.blade.php --}}
<flux:modal wire:model="showGeneratedPasswordModal" :closable="false" class="grc-modal-shell w-full max-w-[95vw] sm:max-w-md">
    <flux:heading size="lg">Temporary Password</flux:heading>
    <flux:subheading class="mt-2">Save this password and give it to the user securely. It will only be shown once.</flux:subheading>

    <div x-data="{ copied: false }" data-temporary-password="{{ $password }}" class="mt-4 space-y-3">
        <div class="rounded-lg border border-amber-300/40 bg-amber-500/10 px-4 py-3 text-center font-mono text-xl font-semibold tracking-[0.2em] text-amber-700 dark:text-amber-200">
            {{ $password }}
        </div>

        <div class="flex w-full gap-2 pt-2" data-test="temporary-password-actions">
            <flux:button
                type="button"
                variant="outline"
                class="min-w-0 flex-1 justify-center"
                aria-label="Copy temporary password"
                x-on:click="navigator.clipboard.writeText($el.closest('[data-temporary-password]')?.dataset.temporaryPassword ?? '').then(() => copied = true)"
            >
                Copy Password
            </flux:button>
            <flux:button
                wire:click="closeGeneratedPasswordModal"
                variant="primary"
                class="min-w-0 flex-1 justify-center"
            >
                Done
            </flux:button>
        </div>

        <p x-show="copied" x-cloak role="status" aria-live="polite" class="text-center text-xs text-emerald-600 dark:text-emerald-400">Copied.</p>
    </div>
</flux:modal>
