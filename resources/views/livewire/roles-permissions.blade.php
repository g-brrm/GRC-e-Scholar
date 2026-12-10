<div class="flex w-full flex-1 flex-col gap-4 rounded-xl">
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Roles &amp; Permissions</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="shield-check" class="size-5" />
            </div>
            <div>
                <flux:heading size="xl">Roles &amp; Permissions</flux:heading>
                <flux:text class="mt-1 max-w-3xl">Manage primary role definitions and the permission catalog on this page.</flux:text>
            </div>
        </div>
    </div>

    <section aria-labelledby="roles-section-heading">
        <h2 id="roles-section-heading" class="mb-3 text-lg font-semibold">Roles</h2>
        @livewire('roles', ['embedded' => true], key('roles-module'))
    </section>

    <section aria-labelledby="permissions-section-heading">
        <h2 id="permissions-section-heading" class="mb-3 text-lg font-semibold">Permissions</h2>
        @livewire('permissions', ['embedded' => true], key('permissions-module'))
    </section>
</div>
