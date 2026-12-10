<div class="admin-page min-w-0">
    <x-admin-module-header
        section="System Management"
        title="User Management"
        icon="users"
        description="Manage administrator, employee, pastor, and cell leader accounts, roles, and direct permissions in one table."
        management-title="Staff & Access Directory"
        management-description="Create or import accounts, edit roles, and assign direct permissions without student clutter."
    >
        <x-slot:actions>
            <livewire:administrators :embedded="true" :actions-only="true" :key="'user-mgmt-admin-actions'" />
            <livewire:employees :embedded="true" :actions-only="true" :key="'user-mgmt-employee-actions'" />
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
