<div class="admin-page min-w-0">
    <x-admin-module-header
        section="People & Access"
        title="Staff & Employees"
        icon="users"
        description="Manage administrator, employee, department head, pastor, and cell group leader accounts, roles, and access in one table."
        management-title="Staff & Employees Directory"
        management-description="Create or import staff accounts, manage roles and departments, and perform bulk account actions."
    >
        <x-slot:actions>
            <flux:button
                type="button"
                size="sm"
                variant="primary"
                icon="user-plus"
                x-on:click="Livewire.dispatch('open-create-user-modal')"
                class="w-full shrink-0 justify-center sm:w-auto"
            >
                Add User
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="outline"
                icon="arrow-up-tray"
                x-on:click="Livewire.dispatch('open-import-users-modal')"
                class="w-full shrink-0 justify-center sm:w-auto"
            >
                Import Users
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    <x-admin-stat-strip
        label="User account summary"
        key-prefix="user-mgmt-stat"
        :stats="[
            ['label' => 'Total staff & admins', 'value' => $totalUsers, 'icon' => 'users', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Active accounts', 'value' => $activeUsers, 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Inactive accounts', 'value' => $inactiveUsers, 'icon' => 'pause-circle', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ]"
    />

    @livewire('user-access', ['embedded' => true], key('user-management-access'))
</div>
