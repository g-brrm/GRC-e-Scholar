<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'GRC Attendance Portal')</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700,800&family=space-grotesk:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            [x-cloak] { display: none !important; }
            .portal-font { font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif; }
            .portal-title { font-family: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif; }
        </style>
    </head>
    <body class="portal-font min-h-screen bg-slate-950 text-slate-900 antialiased" style="background-color: #020617;">
        @php
            $user = auth()->user();
            $dashboardRoute = route('employee.dashboard');
            $attendanceRoute = route('employee.attendance');
            $profileRoute = route('profile.edit');
            $qrRoute = route('profile.qr-code');
            $roleLabel = 'Employee';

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

        <div class="min-h-screen">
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
                                <a
                                    href="{{ $dashboardRoute }}"
                                    class="{{ $navLinkClass }} {{ request()->routeIs('portal.*.dashboard') ? $activeNavClass : $inactiveNavClass }}"
                                >
                                    Dashboard
                                </a>
                                <a
                                    href="{{ $attendanceRoute }}"
                                    class="{{ $navLinkClass }} {{ request()->routeIs('portal.*.attendance') ? $activeNavClass : $inactiveNavClass }}"
                                >
                                    My Attendance
                                </a>
                                <a
                                    href="{{ $qrRoute }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="{{ $navLinkClass }} {{ request()->routeIs('profile.qr-code') ? $activeNavClass : $inactiveNavClass }}"
                                >
                                    My QR
                                </a>
                            </nav>
                        </div>

                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="hidden items-center rounded-full border border-white/35 bg-white/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-white sm:inline-flex">
                                {{ $roleLabel }}
                            </span>
                            <span class="hidden items-center rounded-full border px-3 py-1 text-[11px] font-semibold sm:inline-flex {{ $todayLoginStatusClass }}">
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
                                    class="absolute right-0 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl"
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
                                        target="_blank"
                                        rel="noopener noreferrer"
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

                    <div class="flex items-center gap-2 border-t border-white/20 py-2 md:hidden">
                        <a
                            href="{{ $dashboardRoute }}"
                            class="{{ $navLinkClass }} {{ request()->routeIs('portal.*.dashboard') ? $activeNavClass : $inactiveNavClass }}"
                        >
                            Dashboard
                        </a>
                        <a
                            href="{{ $attendanceRoute }}"
                            class="{{ $navLinkClass }} {{ request()->routeIs('portal.*.attendance') ? $activeNavClass : $inactiveNavClass }}"
                        >
                            My Attendance
                        </a>
                        <a
                            href="{{ $qrRoute }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="{{ $navLinkClass }} {{ $inactiveNavClass }}"
                        >
                            My QR
                        </a>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
                @hasSection('header')
                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-900/5">
                        @yield('header')
                    </section>
                @endif

                <section class="space-y-6">
                    @yield('content')
                </section>
            </main>
        </div>
    </body>
</html>

