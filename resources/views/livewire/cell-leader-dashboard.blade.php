@php
    $weeklyPct = $totalMembers > 0 ? min(100, (int) round(($metThisWeekCount / $totalMembers) * 100)) : 0;
    $totalPending = $unverifiedCaregroupCount + $pendingDevotionCount;
    $heroStatusLabel = $totalMembers === 0
        ? 'No members'
        : ($totalPending === 0 ? 'All caught up' : $totalPending.' pending');
    $heroHeadline = $totalMembers === 0
        ? 'No members assigned yet'
        : sprintf('%d of %d %s met this week', $metThisWeekCount, $totalMembers, $totalMembers === 1 ? 'member' : 'members');
@endphp

<div class="admin-page min-w-0">
    {{-- Desktop header --}}
    <div class="hidden lg:block">
        <x-admin-module-header
            title="Cell Leader Home"
            icon="home"
            :description="$groupLabel.' · '.$weekLabel.' · '.$activeTermLabel"
        >
            <x-slot:actions>
                <flux:button :href="route('scholarship.attendance.terminal')" variant="primary" size="sm" icon="qr-code" wire:navigate>
                    Open Scanner
                </flux:button>
                <flux:button :href="route('admin.queues.caregroup-attendance')" variant="outline" size="sm" icon="heart" wire:navigate>
                    Caregroup Queue
                </flux:button>
                <flux:button :href="route('admin.queues.devotion-notebooks')" variant="outline" size="sm" icon="book-open" wire:navigate>
                    Devotion Queue
                </flux:button>
            </x-slot:actions>
        </x-admin-module-header>
    </div>

    {{-- Mobile Department-Head-style dashboard --}}
    <div class="space-y-4 lg:hidden" data-mobile-cell-leader-dashboard>
        <div class="space-y-2.5 rounded-2xl p-4 text-white" style="background: linear-gradient(135deg, #AB0A0A 0%, #7f0707 100%);">
            <div class="flex items-center justify-between gap-2">
                <span class="truncate text-xs font-medium text-red-100">{{ $groupLabel }}</span>
                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold" style="background-color: rgba(255, 255, 255, 0.2);">{{ $heroStatusLabel }}</span>
            </div>
            <div class="text-lg font-bold leading-snug">{{ $heroHeadline }}</div>
            <div class="h-2 w-full overflow-hidden rounded-full" style="background-color: rgba(0, 0, 0, 0.28);">
                <div class="h-full rounded-full" style="background-color: #ffffff; width: {{ $weeklyPct }}%"></div>
            </div>
            <div class="flex items-center justify-between text-xs text-red-100">
                <span>Caregroup: {{ $unverifiedCaregroupCount }} unverified</span>
                <span>Devotion: {{ $pendingDevotionCount }} pending</span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <a href="{{ route('scholarship.attendance.terminal') }}" wire:navigate class="rounded-2xl border border-zinc-200 bg-white p-3.5 text-left transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Quick Action</div>
                <div class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Open Scanner</div>
                <div class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">Ready to scan</div>
            </a>
            <a href="{{ route('admin.queues.devotion-notebooks') }}" wire:navigate class="rounded-2xl border border-zinc-200 bg-white p-3.5 text-left transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Monthly Review</div>
                <div class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Devotion Queue</div>
                <div class="mt-1 text-xs text-amber-600 dark:text-amber-400">{{ $pendingDevotionCount }} pending</div>
            </a>
        </div>

        <section class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">My Members (This Week)</h2>
                <a href="{{ route('admin.queues.caregroup-attendance') }}" wire:navigate class="-my-3 -mr-2 inline-flex min-h-11 min-w-11 items-center justify-end px-2 text-xs font-semibold text-red-600 dark:text-red-400">See all &rsaquo;</a>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($memberRows->take(4) as $member)
                    @php
                        $dotClass = $member['met_this_week']
                            ? ($member['verified'] ? 'bg-emerald-500' : 'bg-sky-500')
                            : 'bg-amber-500';
                        $statusText = $member['met_this_week']
                            ? ($member['verified'] ? 'Verified' : 'Recorded')
                            : 'Not yet';
                        $textClass = $member['met_this_week']
                            ? ($member['verified'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-sky-600 dark:text-sky-400')
                            : 'text-amber-600 dark:text-amber-400';
                    @endphp
                    <a href="{{ route('admin.queues.caregroup-attendance') }}" wire:navigate wire:key="mobile-member-{{ $member['id'] }}" class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="size-2 shrink-0 rounded-full {{ $dotClass }}"></span>
                            <div class="min-w-0">
                                <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $member['name'] }}</div>
                                <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $member['user_code'] }}@if ($member['meeting_date']) · {{ $member['meeting_date'] }}@endif
                                </div>
                            </div>
                        </div>
                        <span class="shrink-0 text-xs font-medium {{ $textClass }}">{{ $statusText }}</span>
                    </a>
                @empty
                    <div class="px-4 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                        No members assigned to your caregroup yet.
                    </div>
                @endforelse
            </div>
        </section>

        @if ($pendingDevotions->isNotEmpty())
            <section class="admin-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Pending Devotions</h2>
                    <a href="{{ route('admin.queues.devotion-notebooks') }}" wire:navigate class="-my-3 -mr-2 inline-flex min-h-11 min-w-11 items-center justify-end px-2 text-xs font-semibold text-red-600 dark:text-red-400">Review &rsaquo;</a>
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($pendingDevotions->take(3) as $devotion)
                        <a href="{{ route('admin.queues.devotion-notebooks') }}" wire:navigate wire:key="mobile-devotion-{{ $devotion->id }}" class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="size-2 shrink-0 rounded-full bg-amber-500"></span>
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $devotion->user?->name ?? '—' }}</div>
                                    <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                        Month {{ $devotion->month_number }} · {{ $devotion->user?->user_code ?? '—' }}
                                    </div>
                                </div>
                            </div>
                            <span class="shrink-0 text-xs font-medium text-amber-600 dark:text-amber-400">Pending &rsaquo;</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Desktop summary --}}
    <div class="hidden space-y-6 lg:block">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="admin-card admin-card-pad">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Met This Week ({{ $weekLabel }})</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $metThisWeekCount }} / {{ $totalMembers }}</div>
            </div>
            <div class="admin-card admin-card-pad">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Unverified Caregroup</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $unverifiedCaregroupCount }}</div>
            </div>
            <div class="admin-card admin-card-pad">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Pending Devotions</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $pendingDevotionCount }}</div>
            </div>
        </div>

        <section class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">My Members (This Week)</h2>
                <a href="{{ route('admin.queues.caregroup-attendance') }}" wire:navigate class="text-xs font-semibold text-red-600 dark:text-red-400">See all &rsaquo;</a>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($memberRows as $member)
                    @php
                        $dotClass = $member['met_this_week']
                            ? ($member['verified'] ? 'bg-emerald-500' : 'bg-sky-500')
                            : 'bg-amber-500';
                        $statusText = $member['met_this_week']
                            ? ($member['verified'] ? 'Verified' : 'Recorded')
                            : 'Not yet';
                        $textClass = $member['met_this_week']
                            ? ($member['verified'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-sky-600 dark:text-sky-400')
                            : 'text-amber-600 dark:text-amber-400';
                    @endphp
                    <a href="{{ route('admin.queues.caregroup-attendance') }}" wire:navigate wire:key="desktop-member-{{ $member['id'] }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="size-2 shrink-0 rounded-full {{ $dotClass }}"></span>
                            <div class="min-w-0">
                                <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $member['name'] }}</div>
                                <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $member['user_code'] }}@if ($member['meeting_date']) · {{ $member['meeting_date'] }}@endif
                                </div>
                            </div>
                        </div>
                        <span class="shrink-0 text-xs font-medium {{ $textClass }}">{{ $statusText }}</span>
                    </a>
                @empty
                    <div class="px-5 py-7 text-center text-xs text-zinc-500 dark:text-zinc-400">
                        No members assigned to your caregroup yet.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</div>
