<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <p class="text-sm text-zinc-500">Attendance Logs Today</p>
                <p class="mt-2 text-2xl font-semibold">0</p>
            </div>
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <p class="text-sm text-zinc-500">Active Terminals</p>
                <p class="mt-2 text-2xl font-semibold">0</p>
            </div>
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <p class="text-sm text-zinc-500">Registered Students</p>
                <p class="mt-2 text-2xl font-semibold">0</p>
            </div>
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <p class="text-sm text-zinc-500">Registered Employees</p>
                <p class="mt-2 text-2xl font-semibold">0</p>
            </div>
        </div>

        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <h2 class="text-lg font-semibold">Attendance Super Admin Modules</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <p class="mb-2 text-sm font-semibold text-zinc-500">Administration</p>
                    <ul class="space-y-1 text-sm">
                        <li><a href="{{ route('departments') }}" class="hover:text-red-500" wire:navigate>Departments</a></li>
                        <li><a href="{{ route('administrators') }}" class="hover:text-red-500" wire:navigate>Administrators</a></li>
                        <li><a href="{{ route('user-access') }}" class="hover:text-red-500" wire:navigate>User Access</a></li>
                        <li><a href="{{ route('roles') }}" class="hover:text-red-500" wire:navigate>Roles</a></li>
                        <li><a href="{{ route('permissions') }}" class="hover:text-red-500" wire:navigate>Permissions</a></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-2 text-sm font-semibold text-zinc-500">Attendance</p>
                    <ul class="space-y-1 text-sm">
                        <li><a href="{{ route('department-terminal-access') }}" class="hover:text-red-500" wire:navigate>Department Terminal Access</a></li>
                        <li><a href="{{ route('attendance-terminal') }}" class="hover:text-red-500" wire:navigate>Attendance Terminal</a></li>
                        <li><a href="{{ route('attendance-logs') }}" class="hover:text-red-500" wire:navigate>Attendance Logs</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-layouts::app>
