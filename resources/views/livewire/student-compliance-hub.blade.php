@php use App\Enums\StudentStatus; @endphp

<div class="admin-page min-w-0 space-y-5">
    <x-admin-module-header
        section="Scholarship Portal"
        title="My Compliance"
        icon="clipboard-document-check"
        description="Track all semester scholarship requirements in one place."
        management-title="Compliance Checklist"
        management-description="Review your Gratis Hours, Fellowships, Caregroup, Devotion, and Grades in one view."
    >
        <x-slot:actions>
            <div class="hidden lg:inline-flex">
                <flux:button variant="primary" size="sm" :href="route('student.applications')" wire:navigate icon="document-check">
                    {{ __('Go to Applications') }}
                </flux:button>
            </div>
        </x-slot:actions>
    </x-admin-module-header>

    @php
        $tabLabels = [
            'gratis' => 'Gratis Hours',
            'fellowships' => 'Fellowship Attendance',
            'caregroup' => 'Caregroup Attendance',
            'devotion' => 'Devotion Notebook',
            'grades' => 'Grade Slip',
        ];
    @endphp

    {{-- Stacked Tappable Compliance Progress Cards (all 5 together at the top) --}}
    <div class="space-y-3">
        <div class="flex items-center justify-between px-0.5 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
            <span>Requirements Overview</span>
            <span class="font-medium normal-case tracking-normal text-red-600 dark:text-red-400">Tap a card to view</span>
        </div>

        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
            {{-- 1. Gratis Hours --}}
            <button
                type="button"
                wire:click="selectTab('gratis')"
                aria-pressed="{{ $tab === 'gratis' ? 'true' : 'false' }}"
                @class([
                    'compliance-card-btn w-full p-4 text-left',
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <flux:icon.clock class="size-4 text-zinc-500 dark:text-zinc-400" />
                        <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Gratis Hours</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if ($tab === 'gratis')
                            <flux:badge class="grc-tag" color="red" size="sm">Viewing</flux:badge>
                        @else
                            <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($summary['gratis']['status'])->badgeColor()" size="sm">
                                {{ StudentStatus::fromOrDefault($summary['gratis']['status'])->label() }}
                            </flux:badge>
                        @endif
                        <flux:icon.chevron-right @class(['size-4', 'text-red-500 dark:text-red-400' => $tab === 'gratis', 'text-zinc-400 dark:text-zinc-500' => $tab !== 'gratis']) />
                    </div>
                </div>
                <div class="mt-2.5 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $summary['gratis']['current'] }}</span>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">/ {{ $summary['gratis']['required'] }} hrs required</span>
                </div>
                <div class="mt-2 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-2 rounded-full {{ StudentStatus::fromOrDefault($summary['gratis']['status'])->progressColor() }}"
                        style="width: {{ $summary['gratis']['required'] > 0 ? min(100, ($summary['gratis']['current'] / $summary['gratis']['required']) * 100) : 0 }}%"
                    ></div>
                </div>
                <p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $summary['gratis']['verified'] }} hrs verified &middot; {{ max(0, $summary['gratis']['current'] - $summary['gratis']['verified']) }} hrs pending
                </p>
            </button>

            {{-- 2. Fellowship Attendance --}}
            <button
                type="button"
                wire:click="selectTab('fellowships')"
                aria-pressed="{{ $tab === 'fellowships' ? 'true' : 'false' }}"
                @class([
                    'compliance-card-btn w-full p-4 text-left',
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <flux:icon.calendar class="size-4 text-zinc-500 dark:text-zinc-400" />
                        <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Fellowship Attendance</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if ($tab === 'fellowships')
                            <flux:badge class="grc-tag" color="red" size="sm">Viewing</flux:badge>
                        @else
                            <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($summary['fellowship']['status'])->badgeColor()" size="sm">
                                {{ StudentStatus::fromOrDefault($summary['fellowship']['status'])->label() }}
                            </flux:badge>
                        @endif
                        <flux:icon.chevron-right @class(['size-4', 'text-red-500 dark:text-red-400' => $tab === 'fellowships', 'text-zinc-400 dark:text-zinc-500' => $tab !== 'fellowships']) />
                    </div>
                </div>
                <div class="mt-2.5 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $summary['fellowship']['current'] }}</span>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">/ {{ $summary['fellowship']['required'] }} required</span>
                </div>
                <div class="mt-2 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-2 rounded-full {{ StudentStatus::fromOrDefault($summary['fellowship']['status'])->progressColor() }}"
                        style="width: {{ $summary['fellowship']['required'] > 0 ? min(100, ($summary['fellowship']['current'] / $summary['fellowship']['required']) * 100) : 0 }}%"
                    ></div>
                </div>
            </button>

            {{-- 3. Caregroup Attendance --}}
            <button
                type="button"
                wire:click="selectTab('caregroup')"
                aria-pressed="{{ $tab === 'caregroup' ? 'true' : 'false' }}"
                @class([
                    'compliance-card-btn w-full p-4 text-left',
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <flux:icon.user-group class="size-4 text-zinc-500 dark:text-zinc-400" />
                        <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Caregroup Attendance</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if ($tab === 'caregroup')
                            <flux:badge class="grc-tag" color="red" size="sm">Viewing</flux:badge>
                        @else
                            <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($summary['caregroup']['status'])->badgeColor()" size="sm">
                                {{ StudentStatus::fromOrDefault($summary['caregroup']['status'])->label() }}
                            </flux:badge>
                        @endif
                        <flux:icon.chevron-right @class(['size-4', 'text-red-500 dark:text-red-400' => $tab === 'caregroup', 'text-zinc-400 dark:text-zinc-500' => $tab !== 'caregroup']) />
                    </div>
                </div>
                <div class="mt-2.5 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $summary['caregroup']['current'] }}</span>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">/ {{ $summary['caregroup']['required'] }} required</span>
                </div>
                <div class="mt-2 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-2 rounded-full {{ StudentStatus::fromOrDefault($summary['caregroup']['status'])->progressColor() }}"
                        style="width: {{ $summary['caregroup']['required'] > 0 ? min(100, ($summary['caregroup']['current'] / $summary['caregroup']['required']) * 100) : 0 }}%"
                    ></div>
                </div>
            </button>

            {{-- 4. Devotion Notebook --}}
            <button
                type="button"
                wire:click="selectTab('devotion')"
                aria-pressed="{{ $tab === 'devotion' ? 'true' : 'false' }}"
                @class([
                    'compliance-card-btn w-full p-4 text-left',
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <flux:icon.book-open class="size-4 text-zinc-500 dark:text-zinc-400" />
                        <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Devotion Notebook</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if ($tab === 'devotion')
                            <flux:badge class="grc-tag" color="red" size="sm">Viewing</flux:badge>
                        @else
                            <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($summary['devotion']['status'])->badgeColor()" size="sm">
                                {{ StudentStatus::fromOrDefault($summary['devotion']['status'])->label() }}
                            </flux:badge>
                        @endif
                        <flux:icon.chevron-right @class(['size-4', 'text-red-500 dark:text-red-400' => $tab === 'devotion', 'text-zinc-400 dark:text-zinc-500' => $tab !== 'devotion']) />
                    </div>
                </div>
                <div class="mt-2.5 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $summary['devotion']['current'] }}</span>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">/ {{ $summary['devotion']['required'] }} months approved</span>
                </div>
                <div class="mt-2 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-2 rounded-full {{ StudentStatus::fromOrDefault($summary['devotion']['status'])->progressColor() }}"
                        style="width: {{ $summary['devotion']['required'] > 0 ? min(100, ($summary['devotion']['current'] / $summary['devotion']['required']) * 100) : 0 }}%"
                    ></div>
                </div>
            </button>

            {{-- 5. Grade Slip --}}
            <button
                type="button"
                wire:click="selectTab('grades')"
                aria-pressed="{{ $tab === 'grades' ? 'true' : 'false' }}"
                @class([
                    'compliance-card-btn w-full p-4 text-left lg:col-span-2',
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <flux:icon.academic-cap class="size-4 text-zinc-500 dark:text-zinc-400" />
                        <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Grade Slip</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if ($tab === 'grades')
                            <flux:badge class="grc-tag" color="red" size="sm">Viewing</flux:badge>
                        @else
                            <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($summary['gradeSlip']['status'])->badgeColor()" size="sm">
                                {{ StudentStatus::fromOrDefault($summary['gradeSlip']['status'])->label() }}
                            </flux:badge>
                        @endif
                        <flux:icon.chevron-right @class(['size-4', 'text-red-500 dark:text-red-400' => $tab === 'grades', 'text-zinc-400 dark:text-zinc-500' => $tab !== 'grades']) />
                    </div>
                </div>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white">
                        {{ $summary['gradeSlip']['gwa'] !== null ? number_format((float) $summary['gradeSlip']['gwa'], 2) : '—' }}
                    </span>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Required GWA: {{ number_format($summary['gradeSlip']['maximumGwa'], 2) }} or better</span>
                </div>
            </button>
        </div>
    </div>

    {{-- Focused Detail Panel (only the selected requirement renders below) --}}
    <div class="space-y-3 pt-1">
        <div class="px-0.5 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
            Selected Details &middot; {{ $tabLabels[$tab] ?? 'Gratis Hours' }}
        </div>

        @if ($tab === 'gratis')
            <livewire:student-gratis-hours key="compliance-section-gratis" :embedded="true" />
        @elseif ($tab === 'fellowships')
            <livewire:student-fellowships key="compliance-section-fellowships" :embedded="true" />
        @elseif ($tab === 'caregroup')
            <livewire:student-caregroup key="compliance-section-caregroup" :embedded="true" />
        @elseif ($tab === 'devotion')
            <livewire:student-devotion-notebook key="compliance-section-devotion" :embedded="true" />
        @elseif ($tab === 'grades')
            <livewire:student-grade-slip key="compliance-section-grades" :embedded="true" />
        @endif
    </div>
</div>
