<div class="admin-page min-w-0 space-y-5">
    <x-admin-module-header
        section="Scholarship Portal"
        title="Attendance & QR"
        icon="qr-code"
        description="Use your QR code for attendance scans and review your attendance history."
        management-title="QR Pass & Attendance Logs"
        management-description="Present your QR code at any authorized terminal or check your recorded logs."
    />

    <div class="flex flex-wrap gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-700" role="tablist" aria-label="{{ __('Attendance and QR sections') }}">
        <flux:button
            type="button"
            size="sm"
            :variant="$tab === 'qr' ? 'primary' : 'ghost'"
            icon="qr-code"
            wire:click="selectTab('qr')"
            role="tab"
            :aria-selected="$tab === 'qr' ? 'true' : 'false'"
        >
            {{ __('My QR Code') }}
        </flux:button>
        <flux:button
            type="button"
            size="sm"
            :variant="$tab === 'logs' ? 'primary' : 'ghost'"
            icon="clock"
            wire:click="selectTab('logs')"
            role="tab"
            :aria-selected="$tab === 'logs' ? 'true' : 'false'"
        >
            {{ __('Attendance Logs') }}
        </flux:button>
    </div>

    <div>
        @if ($tab === 'qr')
            <livewire:student-qr-code key="attendance-tab-qr" />
        @else
            <livewire:student-attendance key="attendance-tab-logs" />
        @endif
    </div>
</div>
