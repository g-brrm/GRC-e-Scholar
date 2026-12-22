<div x-data="{ showPermissionsModal: false }" class="admin-page min-w-0">
    <x-admin-module-header
        section="System Management"
        title="Roles & Permissions"
        icon="shield-check"
        description="Manage primary role definitions and view the system permission catalog."
        management-title="Role List"
        management-description="Assign permissions to each role or open the full permission catalog."
    >
        <x-slot:actions>
            <flux:button type="button" size="sm" variant="filled" icon="key" x-on:click="showPermissionsModal = true">
                Permission Catalog
            </flux:button>
            <flux:button type="button" size="sm" variant="filled" icon="arrow-down-tray" x-on:click="Livewire.dispatch('export-rbac-matrix')">
                Export Matrix
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" icon="plus" x-on:click="Livewire.dispatch('open-create-role-modal')">
                New Role
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    <x-admin-stat-strip
        label="Roles and permissions summary"
        key-prefix="roles-perm-stat"
        :stats="[
            ['label' => 'System roles', 'value' => $totalRoles, 'icon' => 'shield-check', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Permissions', 'value' => $totalPermissions, 'icon' => 'key', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Access model', 'value' => '1 Primary Role', 'icon' => 'lock-closed', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ]"
    />

    <div class="mt-4">
        @livewire('roles', ['embedded' => true], key('roles-module'))
    </div>

    <div
        x-show="showPermissionsModal"
        x-cloak
        x-on:keydown.escape.window="showPermissionsModal = false"
        class="grc-modal-backdrop z-[60]"
        role="dialog"
        aria-modal="true"
        aria-label="Permission List"
    >
        <div class="grc-modal-shell max-h-[85vh] w-full max-w-5xl overflow-y-auto" x-on:click.stop>
            <header class="mb-4 flex items-center justify-between gap-4 border-b border-zinc-200/80 pb-3 dark:border-zinc-700/80">
                <div>
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Permission List</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">System-defined permissions available for roles and direct grants.</p>
                </div>
                <flux:button type="button" size="sm" variant="ghost" x-on:click="showPermissionsModal = false">Close</flux:button>
            </header>

            @livewire('permissions', ['embedded' => true], key('permissions-module'))
        </div>
    </div>
</div>
