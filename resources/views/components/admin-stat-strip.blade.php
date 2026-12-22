@props([
    'stats' => [],
    'label' => 'Summary',
    'keyPrefix' => 'stat',
])

<section class="grid gap-3 md:grid-cols-2 lg:grid-cols-3" aria-label="{{ $label }}">
    @foreach ($stats as $stat)
        @php
            $wireClick = $stat['wireClick'] ?? null;
            $isActive = (bool) ($stat['active'] ?? false);
        @endphp
        @if ($wireClick)
            <button
                type="button"
                wire:click="{{ $wireClick }}"
                wire:key="{{ $keyPrefix }}-{{ $loop->index }}"
                aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                class="admin-stat w-full cursor-pointer text-left transition hover:border-zinc-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:hover:border-zinc-600 {{ $isActive ? 'ring-2 ring-sky-500/60 dark:ring-sky-400/60' : '' }}"
            >
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] ?? 'bg-blue-500/15 text-blue-600 dark:text-blue-400' }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ is_numeric($stat['value']) ? number_format((float) $stat['value']) : $stat['value'] }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </button>
        @else
            <section class="admin-stat" wire:key="{{ $keyPrefix }}-{{ $loop->index }}">
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] ?? 'bg-blue-500/15 text-blue-600 dark:text-blue-400' }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ is_numeric($stat['value']) ? number_format((float) $stat['value']) : $stat['value'] }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </section>
        @endif
    @endforeach
</section>
