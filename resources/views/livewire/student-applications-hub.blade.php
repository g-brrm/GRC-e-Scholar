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

    @if ($tab === 'renewal' && $renewalProgress !== null)
        @php
            $renewalSteps = [
                'submitted' => __('Submitted'),
                'documents_verified' => __('Documents verified'),
                'approved' => __('Approved'),
                'voucher_issued' => __('Voucher issued'),
            ];
        @endphp
        <section class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900" aria-labelledby="renewal-progress-title">
            <h2 id="renewal-progress-title" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Renewal progress') }}</h2>
            <ol class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($renewalSteps as $key => $label)
                    <li
                        class="flex min-w-0 items-start gap-2 text-sm"
                        aria-label="{{ $label }}: {{ $renewalProgress[$key] ? __('complete') : __('not yet complete') }}"
                    >
                        <span
                            @class([
                                'mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full border text-xs',
                                'border-emerald-600 bg-emerald-600 text-white' => $renewalProgress[$key],
                                'border-zinc-300 text-zinc-500 dark:border-zinc-600 dark:text-zinc-400' => ! $renewalProgress[$key],
                            ])
                            aria-hidden="true"
                        >
                            @if ($renewalProgress[$key])
                                <flux:icon.check class="size-3" />
                            @else
                                {{ $loop->iteration }}
                            @endif
                        </span>
                        <span @class([
                            'leading-5',
                            'font-medium text-zinc-900 dark:text-zinc-100' => $renewalProgress[$key],
                            'text-zinc-500 dark:text-zinc-400' => ! $renewalProgress[$key],
                        ])>{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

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
