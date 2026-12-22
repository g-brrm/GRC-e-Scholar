<div class="admin-page min-w-0 space-y-5">
    <x-admin-module-header
        section="Scholarship Portal"
        title="My Compliance"
        icon="clipboard-document-check"
        description="Track all semester scholarship requirements in one place."
        management-title="Compliance Checklist"
        management-description="Switch tabs to review Gratis Hours, Fellowships, Caregroup, Devotion, and Grades."
    >
        <x-slot:actions>
            <flux:button variant="primary" size="sm" :href="route('student.applications')" wire:navigate icon="document-check">
                {{ __('Go to Applications') }}
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    <div class="flex flex-wrap gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-700" role="tablist" aria-label="{{ __('Compliance sections') }}">
        @php
            $tabs = [
                'gratis' => ['label' => 'Gratis Hours', 'icon' => 'clock'],
                'fellowships' => ['label' => 'Fellowships', 'icon' => 'heart'],
                'caregroup' => ['label' => 'Caregroup', 'icon' => 'user-group'],
                'devotion' => ['label' => 'Devotion', 'icon' => 'book-open'],
                'grades' => ['label' => 'Grades', 'icon' => 'academic-cap'],
            ];
        @endphp

        @foreach ($tabs as $key => $meta)
            <flux:button
                type="button"
                size="sm"
                :variant="$tab === $key ? 'primary' : 'ghost'"
                :icon="$meta['icon']"
                wire:click="selectTab('{{ $key }}')"
                role="tab"
                :aria-selected="$tab === $key ? 'true' : 'false'"
            >
                {{ __($meta['label']) }}
            </flux:button>
        @endforeach
    </div>

    <div>
        @if ($tab === 'gratis')
            <livewire:student-gratis-hours key="compliance-tab-gratis" />
        @elseif ($tab === 'fellowships')
            <livewire:student-fellowships key="compliance-tab-fellowships" />
        @elseif ($tab === 'caregroup')
            <livewire:student-caregroup key="compliance-tab-caregroup" />
        @elseif ($tab === 'devotion')
            <livewire:student-devotion-notebook key="compliance-tab-devotion" />
        @elseif ($tab === 'grades')
            <livewire:student-grade-slip key="compliance-tab-grades" />
        @endif
    </div>
</div>
