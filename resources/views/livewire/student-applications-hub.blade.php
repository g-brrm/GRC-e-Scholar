<div class="admin-page min-w-0 space-y-5">
    <x-admin-module-header
        section="Scholarship Portal"
        title="Applications"
        icon="document-check"
        description="Submit and track your Midterm/Finals Updating and Semester Renewal."
        management-title="Scholarship Applications"
        management-description="Complete compliance requirements before submitting Updating or Renewal."
    >
        <x-slot:actions>
            <flux:button variant="outline" size="sm" :href="route('student.compliance')" wire:navigate icon="clipboard-document-check">
                {{ __('My Compliance') }}
            </flux:button>
            <flux:button variant="primary" size="sm" :href="route('student.vouchers')" wire:navigate icon="ticket">
                {{ __('My Vouchers') }}
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    <div class="flex flex-wrap gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-700" role="tablist" aria-label="{{ __('Application types') }}">
        <flux:button
            type="button"
            size="sm"
            :variant="$tab === 'updating' ? 'primary' : 'ghost'"
            icon="arrow-path"
            wire:click="selectTab('updating')"
            role="tab"
            :aria-selected="$tab === 'updating' ? 'true' : 'false'"
        >
            {{ __('Updating (Midterm / Finals)') }}
        </flux:button>
        <flux:button
            type="button"
            size="sm"
            :variant="$tab === 'renewal' ? 'primary' : 'ghost'"
            icon="document-check"
            wire:click="selectTab('renewal')"
            role="tab"
            :aria-selected="$tab === 'renewal' ? 'true' : 'false'"
        >
            {{ __('Renewal') }}
        </flux:button>
    </div>

    <div>
        @if ($tab === 'updating')
            <livewire:student-updating key="applications-tab-updating" />
        @else
            <livewire:student-renewal key="applications-tab-renewal" />
        @endif
    </div>
</div>
