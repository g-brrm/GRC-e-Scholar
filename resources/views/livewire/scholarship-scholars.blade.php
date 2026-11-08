<div
    x-data="{
        showEditModal: $wire.entangle('showEditModal'),
        showResetScholarPasswordModal: $wire.entangle('showResetScholarPasswordModal'),
    }"
    class="admin-page"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Scholarship Workspace</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Scholars</span>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Scholars</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">View all scholars and update scholarship-related information.</p>
        </div>
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Search name, scholar ID, email"
            aria-label="Search scholars"
            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 sm:w-80"
        >
    </div>

    @if (session('generated_password'))
        <div class="rounded-xl border border-emerald-400/45 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
            <strong>Temporary password:</strong>
            <code class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 font-mono font-bold dark:bg-emerald-950/60">{{ session('generated_password') }}</code>
            <span class="ml-1">Share it securely. It will not be shown again.</span>
        </div>
    @endif

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column>Scholar</flux:table.column>
                    <flux:table.column>Scholar ID</flux:table.column>
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column>Year Level</flux:table.column>
                    <flux:table.column>Scholarship</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($scholars as $scholar)
                        <flux:table.row wire:key="scholar-{{ $scholar->id }}">
                            <flux:table.cell>
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $scholar->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $scholar->email ?: 'No email' }}</div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $scholar->user_code ?: '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $scholar->department?->name ?: '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $scholar->year_level ?: '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $scholar->scholarship_type ?: '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item
                                            x-on:click="showEditModal = true"
                                            wire:click="openEditModal({{ $scholar->id }})"
                                            icon="pencil-square"
                                        >Edit Scholarship Info</flux:menu.item>
                                        @if (auth()->user()?->hasRole('superadmin'))
                                            <flux:menu.item
                                                x-on:click="showResetScholarPasswordModal = true"
                                                wire:click="confirmResetScholarPassword({{ $scholar->id }})"
                                                icon="key"
                                            >Reset Password</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="users" title="No scholars found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination
            :paginator="$scholars"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>

    <div x-show="showResetScholarPasswordModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="reset-scholar-password-title">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h2 id="reset-scholar-password-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reset Scholar Password</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The default password uses the scholar&apos;s last name and ID/code (for example, <code class="font-mono">delacruzGRC100</code>) and will be shown once after the reset. Continue?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showResetScholarPasswordModal = false" wire:click="cancelResetScholarPassword">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="proceedResetScholarPassword">Reset Password</flux:button>
            </div>
        </div>
    </div>

    <div x-show="showEditModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="edit-scholar-title">
        <div class="grc-modal-shell max-w-lg">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="edit-scholar-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Edit scholarship information</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Account credentials and roles are managed by Superadmin.</p>
                </div>
                <flux:button type="button" variant="ghost" icon="x-mark" aria-label="Close" x-on:click="showEditModal = false" wire:click="closeEditModal" />
            </div>

            <div class="mt-5 space-y-4">
                <flux:field>
                    <flux:label>Year level</flux:label>
                    <flux:input wire:model="yearLevel" placeholder="e.g. 2nd Year" />
                    <flux:error name="yearLevel" />
                </flux:field>
                <flux:field>
                    <flux:label>Scholarship type</flux:label>
                    <flux:input wire:model="scholarshipType" placeholder="e.g. MLALAF" />
                    <flux:error name="scholarshipType" />
                </flux:field>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showEditModal = false" wire:click="closeEditModal">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="saveScholar">Save changes</flux:button>
            </div>
        </div>
    </div>
</div>
