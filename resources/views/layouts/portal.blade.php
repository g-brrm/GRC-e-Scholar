<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'GRC Attendance Portal')</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            [x-cloak] { display: none !important; }
            .portal-font,
            .portal-title {
                font-family: var(--font-sans, -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", system-ui, "Segoe UI", "Helvetica Neue", Arial, sans-serif);
            }
        </style>
    </head>
    <body class="portal-font min-h-dvh bg-slate-950 text-slate-900 antialiased" style="background-color: #020617;">
        @php
            $user = auth()->user();
            $portalNav = app(\App\Services\NavigationService::class)->menuFor($user);
            $profileRoute = route('profile.edit');
            $studentQrModule = $user?->hasRole('student') && $user->can('portal.student.access');
            $qrRoute = $studentQrModule ? route('student.qr-code') : route('profile.qr-code');
            $roleLabel = $user?->hasRole('student') ? 'Student' : 'Employee';

            $todayLoginStatus = null;
            $todayLoginStatusClass = 'bg-slate-100 text-slate-700 border-slate-200';

            if ($user) {
                $todayStatusLog = \App\Models\AttendanceLog::query()
                    ->where('user_id', $user->id)
                    ->whereDate('log_date', now()->toDateString())
                    ->first();

                $todayLoginStatus = trim((string) ($todayStatusLog?->status ?? ''));

                if ($todayLoginStatus === '') {
                    $todayLoginStatus = match (true) {
                        (bool) $todayStatusLog?->time_out => 'Complete',
                        (bool) $todayStatusLog?->time_in => 'In Progress',
                        default => 'No attendance yet',
                    };
                }

                $todayLoginStatusKey = \Illuminate\Support\Str::of($todayLoginStatus)->lower()->toString();
                $todayLoginStatusClass = match (true) {
                    \Illuminate\Support\Str::contains($todayLoginStatusKey, ['invalid', 'no work', 'missing', 'absent']) => 'bg-rose-100 text-rose-700 border-rose-200',
                    \Illuminate\Support\Str::contains($todayLoginStatusKey, ['late', 'undertime']) => 'bg-amber-100 text-amber-700 border-amber-200',
                    \Illuminate\Support\Str::contains($todayLoginStatusKey, ['progress']) => 'bg-blue-100 text-blue-700 border-blue-200',
                    \Illuminate\Support\Str::contains($todayLoginStatusKey, ['on-time', 'complete']) => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                };
            }

            $navLinkClass = 'inline-flex items-center rounded-lg px-3 py-2 text-sm font-semibold transition-colors';
            $inactiveNavClass = 'text-cyan-100 hover:bg-white/15 hover:text-white';
            $activeNavClass = 'bg-white text-cyan-900 shadow-sm';
        @endphp

        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            <div class="absolute -left-32 top-24 h-80 w-80 rounded-full bg-cyan-500/20 blur-3xl"></div>
            <div class="absolute -right-20 top-8 h-72 w-72 rounded-full bg-fuchsia-500/20 blur-3xl"></div>
            <div class="absolute bottom-0 left-1/3 h-64 w-64 rounded-full bg-emerald-400/15 blur-3xl"></div>
        </div>

        <div class="min-h-dvh">
            <header
                class="sticky top-0 z-40 border-b border-cyan-800/40 bg-gradient-to-r from-cyan-700 via-blue-700 to-indigo-700 shadow-xl"
                style="background-image: linear-gradient(90deg, #0e7490 0%, #1d4ed8 56%, #4338ca 100%);"
            >
                <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-cyan-100/90">GRC Attendance</p>
                                <p class="portal-title text-sm font-semibold text-white">{{ $roleLabel }} Portal</p>
                            </div>

                            <nav class="hidden items-center gap-2 md:flex">
                                @foreach ($portalNav as $group)
                                    @foreach ($group['items'] as $item)
                                        @php
                                            $routeNames = $item['routes'] ?? [$item['route']];
                                            $isCurrent = request()->routeIs($routeNames);
                                        @endphp
                                        <a
                                            href="{{ route($item['route']) }}"
                                            class="{{ $navLinkClass }} {{ $isCurrent ? $activeNavClass : $inactiveNavClass }}"
                                            @if ($item['route'] === 'profile.qr-code') target="_blank" rel="noopener noreferrer" @endif
                                        >
                                            {{ __($item['label']) }}
                                        </a>
                                    @endforeach
                                @endforeach
                            </nav>
                        </div>

                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="grc-tag hidden items-center rounded-full border border-white/35 bg-white/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-white sm:inline-flex">
                                {{ $roleLabel }}
                            </span>
                            <span class="grc-tag hidden items-center rounded-full border px-3 py-1 text-[11px] font-semibold sm:inline-flex {{ $todayLoginStatusClass }}">
                                {{ $todayLoginStatus ?: 'No attendance yet' }}
                            </span>

                            <div x-data="{ open: false }" class="relative">
                                <button
                                    type="button"
                                    x-on:click="open = !open"
                                    class="inline-flex items-center gap-2 rounded-lg border border-white/35 bg-white/15 px-2.5 py-1.5 text-left text-white hover:bg-white/25"
                                >
                                    @if ($user?->avatar_url)
                                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="h-8 w-8 rounded-full border border-white/50 object-cover">
                                    @else
                                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-white/50 bg-white/25 text-xs font-semibold text-white">
                                            {{ strtoupper(substr((string) ($user?->name ?? 'U'), 0, 1)) }}
                                        </span>
                                    @endif
                                    <span class="hidden max-w-36 truncate text-sm font-semibold sm:block">{{ $user?->name }}</span>
                                    <svg class="h-4 w-4 text-cyan-100" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                        <path d="M6 8.5l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </button>

                                <div
                                    x-cloak
                                    x-show="open"
                                    x-transition.origin.top.right
                                    x-on:click.outside="open = false"
                                    class="absolute right-0 mt-2 w-64 overflow-hidden rounded-lg border border-zinc-200 bg-white py-1.5 shadow-[0_14px_32px_-6px_rgba(0,0,0,0.16),0_4px_10px_-4px_rgba(0,0,0,0.08)]"
                                >
                                    <div class="border-b border-slate-100 px-4 py-3">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ $user?->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $user?->email ?: $user?->user_code }}</p>
                                    </div>

                                    <a
                                        href="{{ $profileRoute }}"
                                        class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50"
                                    >
                                        Profile Settings
                                    </a>
                                    <a
                                        href="{{ $qrRoute }}"
                                        @if (! $studentQrModule) target="_blank" rel="noopener noreferrer" @endif
                                        class="block px-4 py-2.5 text-sm text-cyan-700 hover:bg-cyan-50"
                                    >
                                        My QR Code
                                    </a>

                                    <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="block w-full px-4 py-2.5 text-left text-sm font-semibold text-rose-600 hover:bg-rose-50"
                                        >
                                            Logout
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 pb-[calc(5.5rem+env(safe-area-inset-bottom))] sm:px-6 md:pb-8 lg:px-8">
                @hasSection('header')
                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-900/5">
                        @yield('header')
                    </section>
                @endif

                <section class="space-y-6">
                    @yield('content')
                </section>
            </main>

            @php
                $portalBottomTabs = app(\App\Services\NavigationService::class)->bottomTabsFor($user);
            @endphp
            @if ($portalBottomTabs !== [])
                <nav
                    class="fixed inset-x-0 bottom-0 z-40 grid border-t border-white/15 bg-slate-950/92 px-1.5 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))] backdrop-blur-md md:hidden"
                    style="grid-template-columns: repeat({{ count($portalBottomTabs) }}, minmax(0, 1fr));"
                    aria-label="Primary mobile navigation"
                    data-mobile-tab-bar
                >
                    @foreach ($portalBottomTabs as $tab)
                        @continue(! empty($tab['is_sheet']) || empty($tab['route']))
                        @php
                            $isTabCurrent = request()->routeIs($tab['routes'] ?? [$tab['route']]);
                        @endphp
                        <a
                            href="{{ route($tab['route']) }}"
                            @if ($tab['route'] === 'profile.qr-code') target="_blank" rel="noopener noreferrer" @endif
                            class="flex min-h-[44px] flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[11px] font-medium transition active:scale-95 {{ $isTabCurrent ? 'text-cyan-300' : 'text-slate-400' }}"
                        >
                            <flux:icon :name="$tab['icon']" class="size-5 shrink-0" />
                            <span class="truncate leading-tight">{{ __($tab['label']) }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>

    </body>
</html>

