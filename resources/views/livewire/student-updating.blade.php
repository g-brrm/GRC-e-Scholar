<div class="admin-page">
    <div class="hidden items-center gap-2 text-sm text-zinc-400 lg:flex">
        <span>Student</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Updating</span>
    </div>

    <div class="hidden lg:mt-4 lg:block">
        <flux:heading>Scholarship Updating</flux:heading>
        <flux:subheading class="mt-1">{{ $currentTermLabel }} · Midterm and Finals application periods</flux:subheading>
    </div>

    <div class="space-y-4 lg:mt-5">
        @forelse ($cycles as $cycle)
            @php
                $application = $applications[$cycle->id] ?? null;
                $rule = $rules[$cycle->id] ?? null;
                $isOpen = $cycle->isOpen(now('Asia/Manila'));
                $isUpcoming = ! $isOpen && $cycle->opens_at?->isFuture();
                $purposeLabel = str($cycle->purpose)->replace('_', ' ')->title();
            @endphp

            <flux:card wire:key="student-updating-cycle-{{ $cycle->id }}" class="space-y-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <flux:heading size="lg">{{ $purposeLabel }}</flux:heading>
                        <flux:subheading class="mt-1">
                            {{ $cycle->opens_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') }}
                            –
                            {{ $cycle->closes_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') }}
                            · Asia/Manila
                        </flux:subheading>
                    </div>
                    <flux:badge size="sm" :color="$isOpen ? 'green' : ($isUpcoming ? 'blue' : 'zinc')">
                        {{ $isOpen ? 'Open' : ($isUpcoming ? 'Upcoming' : 'Closed') }}
                    </flux:badge>
                </div>

                @if ($rule)
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                            <div class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $rule->gratis_required_hours }} Gratis hours</div>
                        </div>
                        <div class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                            <div class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $rule->fellowship_required_count }} Fellowship attendances</div>
                        </div>
                        <div class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                            <div class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $rule->caregroup_required_count }} Caregroup attendances</div>
                        </div>
                        <div class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                            <div class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $rule->devotion_required_months }} Devotion months</div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-3">
                            <flux:heading size="sm">Current requirements</flux:heading>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">Rule version v{{ $application?->rule_snapshot['version'] ?? $rule->version }}</span>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($checklists[$cycle->id] ?? [] as $item)
                                <div class="flex items-center justify-between gap-3 rounded-lg bg-zinc-100 px-3 py-2 text-sm dark:bg-zinc-800">
                                    @if (! $item['isComplete'])
                                        <a href="{{ route($item['route']) }}" wire:navigate class="min-w-0 font-medium text-sky-700 underline decoration-sky-500/40 underline-offset-2 hover:text-sky-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-600 dark:text-sky-300 dark:hover:text-sky-200">
                                            {{ $item['label'] }}
                                        </a>
                                    @else
                                        <span class="text-zinc-700 dark:text-zinc-200">{{ $item['label'] }}</span>
                                    @endif
                                    <flux:badge size="sm" :color="$item['isComplete'] ? 'green' : 'amber'">
                                        {{ $item['isComplete'] ? 'Complete' : 'Incomplete' }}
                                    </flux:badge>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @php
                        $missingRequirements = collect($checklists[$cycle->id] ?? [])
                            ->where('isComplete', false)
                            ->values();
                    @endphp
                    @if (! $application && $missingRequirements->isNotEmpty())
                        <section class="rounded-xl border border-amber-500/30 bg-amber-500/5 p-4" aria-label="Incomplete Updating requirements">
                            <div class="text-sm font-semibold text-amber-900 dark:text-amber-200">Complete these requirements</div>
                            <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">These items are not complete yet. You can still submit for manual review while they are pending.</p>
                            <ul class="mt-2 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                                @foreach ($missingRequirements as $item)
                                    <li>
                                        <a href="{{ route($item['route']) }}" wire:navigate class="font-medium text-sky-700 underline decoration-sky-500/40 underline-offset-2 hover:text-sky-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-600 dark:text-sky-300 dark:hover:text-sky-200">
                                            {{ $item['label'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if ($application)
                        @if ($application->status === 'rejected')
                            <div class="rounded-xl border border-rose-500/30 bg-rose-500/5 p-4 dark:border-rose-400/20">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div class="text-sm font-semibold text-rose-800 dark:text-rose-200">Application rejected · Attempt {{ $application->attempt_number ?? 1 }}</div>
                                        <p class="mt-1 text-sm text-rose-800 dark:text-rose-200">{{ $application->review_notes }}</p>
                                    </div>
                                    @if ($isOpen)
                                        <flux:button variant="primary" data-updating-apply wire:click="submit({{ $cycle->id }})" wire:loading.attr="disabled" wire:target="submit({{ $cycle->id }})">
                                            <span wire:loading.remove wire:target="submit({{ $cycle->id }})">Resubmit Update</span>
                                            <span wire:loading wire:target="submit({{ $cycle->id }})">Resubmitting…</span>
                                        </flux:button>
                                    @else
                                        <flux:badge size="sm" color="zinc">Cycle closed</flux:badge>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl border border-blue-500/30 bg-blue-500/5 p-4 dark:border-blue-400/20">
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div class="text-sm font-semibold text-blue-800 dark:text-blue-200">Application {{ str($application->status)->replace('_', ' ')->title() }} · Attempt {{ $application->attempt_number ?? 1 }}</div>
                                        <div class="text-xs text-blue-700 dark:text-blue-300">Submitted {{ $application->submitted_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') ?? '—' }}</div>
                                    </div>
                                    <flux:badge size="sm" color="blue">Under office review</flux:badge>
                                </div>
                            </div>
                        @endif
                    @elseif ($isOpen)
                        <div class="flex flex-col gap-3 rounded-xl border border-amber-500/30 bg-amber-500/5 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="text-sm text-amber-800 dark:text-amber-200">
                                Incomplete requirements are allowed to remain pending review; submission is never auto-approved.
                            </div>
                            <flux:button variant="primary" data-updating-apply wire:click="submit({{ $cycle->id }})" wire:loading.attr="disabled" wire:target="submit({{ $cycle->id }})">
                                Apply Update
                            </flux:button>
                        </div>
                    @elseif ($isUpcoming)
                        <div class="flex flex-col gap-3 rounded-xl border border-blue-500/30 bg-blue-500/5 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="text-sm text-blue-700 dark:text-blue-300">
                                Applications open {{ $cycle->opens_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') }} (Asia/Manila).
                            </div>
                            <flux:button variant="primary" data-updating-apply disabled>
                                Apply Update
                            </flux:button>
                        </div>
                    @else
                        <div class="text-sm text-zinc-500 dark:text-zinc-400">This period is closed.</div>
                    @endif
                @else
                    <div class="flex flex-col gap-3 rounded-xl border border-amber-500/30 bg-amber-500/5 p-4 text-sm text-amber-800 dark:text-amber-200 sm:flex-row sm:items-center sm:justify-between">
                        <span>The Scholarship Office has not published requirements for this period yet.</span>
                        @if ($isOpen || $isUpcoming)
                            <flux:button variant="primary" data-updating-apply disabled>
                                Apply Update
                            </flux:button>
                        @endif
                    </div>
                @endif

                @error('application')
                    <flux:error name="application" />
                @enderror
                @error('cycle')
                    <flux:error name="cycle" />
                @enderror
            </flux:card>
        @empty
            <section class="admin-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <flux:icon.calendar-days class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Scholarship Updating</h3>
                    </div>
                    <flux:badge class="grc-tag" color="zinc" size="sm">Closed</flux:badge>
                </div>
                <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    No Updating period is currently open for Midterm or Finals.
                </p>
            </section>
        @endforelse
    </div>
</div>
