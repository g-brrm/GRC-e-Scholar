@props([
    'stats' => [],
    'label' => 'Summary',
    'keyPrefix' => 'stat',
])

<section class="grid gap-4 md:grid-cols-2 lg:grid-cols-3" aria-label="{{ $label }}">
    @foreach ($stats as $stat)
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
    @endforeach
</section>
