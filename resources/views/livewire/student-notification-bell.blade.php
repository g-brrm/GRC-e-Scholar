<div class="relative" x-data="{ open: $wire.entangle('open') }" wire:poll.visible.60s="$refresh">
    <button
        type="button"
        x-on:click="open = !open"
        class="relative -m-1 inline-flex size-11 shrink-0 items-center justify-center rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
        aria-label="Notifications{{ $unreadCount > 0 ? ', '.$unreadCount.' unread' : '' }}"
        aria-haspopup="true"
        x-bind:aria-expanded="open.toString()"
        data-test="notification-bell"
    >
        <span class="relative inline-flex size-9 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700">
            <flux:icon.bell class="size-4" />
            @if ($unreadCount > 0)
                <span class="absolute -right-1 -top-1 inline-flex min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold leading-4 text-white" aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
            @endif
        </span>
    </button>

    <div
        x-show="open"
        x-cloak
        x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false"
        class="absolute right-0 top-full z-[80] mt-2 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xl shadow-black/10 dark:border-zinc-700 dark:bg-zinc-900 dark:shadow-black/40"
        role="dialog"
        aria-label="Notifications"
    >
        <header class="flex items-center justify-between gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
            <div>
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Notifications</p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $unreadCount }} unread</p>
            </div>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="text-xs font-semibold text-blue-700 hover:underline dark:text-blue-300">Mark all read</button>
            @endif
        </header>

        <ul class="max-h-[min(24rem,60vh)] divide-y divide-zinc-100 overflow-y-auto dark:divide-zinc-800">
            @forelse ($notifications as $notification)
                @php($data = $notification->data)
                <li wire:key="student-notification-{{ $notification->id }}" class="flex items-start gap-3 px-4 py-3 {{ $notification->read_at ? '' : 'bg-blue-50/70 dark:bg-blue-950/20' }}">
                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                        <flux:icon :name="$data['icon'] ?? 'bell'" class="size-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ $data['url'] ?? route('student.dashboard') }}" wire:navigate class="block text-sm font-semibold text-zinc-900 hover:underline dark:text-zinc-100">
                            {{ $data['title'] ?? 'Notification' }}
                        </a>
                        <p class="mt-0.5 text-xs leading-5 text-zinc-600 dark:text-zinc-300">{{ $data['message'] ?? '' }}</p>
                        <p class="mt-1 text-[11px] text-zinc-500 dark:text-zinc-400">{{ $notification->created_at?->diffForHumans() }}</p>
                    </div>
                    @if (! $notification->read_at)
                        <button type="button" wire:click="markAsRead('{{ $notification->id }}')" class="shrink-0 rounded-md px-1.5 py-1 text-[11px] font-semibold text-blue-700 hover:bg-blue-100 dark:text-blue-300 dark:hover:bg-blue-900/40" aria-label="Mark notification as read">Read</button>
                    @endif
                </li>
            @empty
                <li class="px-4 py-8 text-center">
                    <flux:icon.bell-slash class="mx-auto size-5 text-zinc-400" />
                    <p class="mt-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">No notifications yet</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Updates about your duty and renewal will appear here.</p>
                </li>
            @endforelse
        </ul>
    </div>
</div>
