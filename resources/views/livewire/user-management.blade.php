<div class="flex w-full flex-1 flex-col gap-6">
    <header>
        <flux:heading size="xl">User Management</flux:heading>
        <flux:text class="mt-1 max-w-3xl">Manage administrator and employee accounts, roles, positions, and direct access.</flux:text>
    </header>

    <section class="grid gap-3 sm:grid-cols-3" aria-label="User account summary">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><flux:text>Total accounts</flux:text><flux:heading size="lg" class="mt-1">{{ number_format($totalUsers) }}</flux:heading></div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><flux:text>Active accounts</flux:text><flux:heading size="lg" class="mt-1">{{ number_format($activeUsers) }}</flux:heading></div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><flux:text>Inactive accounts</flux:text><flux:heading size="lg" class="mt-1">{{ number_format($inactiveUsers) }}</flux:heading></div>
    </section>

    <section aria-labelledby="administrators-section">
        <h2 id="administrators-section" class="mb-3 text-lg font-semibold">Administrators</h2>
        @livewire('administrators', ['embedded' => true], key('user-management-administrators'))
    </section>

    <section aria-labelledby="employees-section">
        <h2 id="employees-section" class="mb-3 text-lg font-semibold">Employees</h2>
        @livewire('employees', ['embedded' => true], key('user-management-employees'))
    </section>

    <section aria-labelledby="user-access-section">
        <h2 id="user-access-section" class="mb-3 text-lg font-semibold">User Access</h2>
        @livewire('user-access', ['embedded' => true], key('user-management-access'))
    </section>
</div>
