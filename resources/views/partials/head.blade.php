<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
<meta name="csrf-token" content="{{ csrf_token() }}">

@php
    $applicationName = \App\Support\SystemSettings::string('app.name', (string) config('app.name', 'Laravel'));
@endphp

<title>
    {{ filled($title ?? null) ? $title.' - '.$applicationName : $applicationName }}
</title>

<link rel="icon" href="{{ asset('images/GRC-LOGO-ONLY.ico') }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

@php
    $themeStorageKey = $themeStorageKey ?? 'app-theme';
@endphp

<script>
    window.appThemeStorageKey = {{ \Illuminate\Support\Js::from($themeStorageKey) }};

    (() => {
        const key = window.appThemeStorageKey || 'app-theme';
        const legacyKeys = ['admin-theme', 'kiosk-theme'];
        let theme = localStorage.getItem(key);

        if (theme !== 'dark' && theme !== 'light') {
            for (const legacyKey of legacyKeys) {
                const legacyTheme = localStorage.getItem(legacyKey);

                if (legacyTheme === 'dark' || legacyTheme === 'light') {
                    theme = legacyTheme;
                    break;
                }
            }
        }

        theme = theme === 'light' ? 'light' : 'dark';
        document.documentElement.classList.toggle('dark', theme === 'dark');
        document.documentElement.classList.toggle('light', theme === 'light');
        document.documentElement.style.setProperty(
            'background-color',
            theme === 'dark' ? '#0a0a0a' : '#e8e8e8',
            'important',
        );

        localStorage.setItem(key, theme);
        localStorage.setItem('flux.appearance', theme);
        localStorage.setItem('admin-theme', theme);
        localStorage.setItem('kiosk-theme', theme);
    })();
</script>

<style>
    :root.dark { color-scheme: dark; }
    :root.light { color-scheme: light; }
    html { background-color: #e8e8e8; }
    html.dark { background-color: #0a0a0a; }
    body { background-color: #0a0a0a !important; }
    html.light body { background-color: #e8e8e8 !important; }
    [data-content-area] { background-color: #0a0a0a; }
    html.light [data-content-area] { background-color: #e8e8e8 !important; }
    [data-flux-main] { background-color: #0a0a0a !important; }
    html.light [data-flux-main] { background-color: #e8e8e8 !important; }
    html.disable-bg-transitions,
    html.disable-bg-transitions *,
    html.disable-bg-transitions *::before,
    html.disable-bg-transitions *::after {
        transition: none !important;
    }

    /* Native mobile app shell (critical inline so it works identically across builds). */
    .mobile-no-scrollbar::-webkit-scrollbar { display: none; }
    .mobile-no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    .mobile-app-header {
        background-color: rgba(255, 255, 255, 0.90) !important;
        border-bottom: 1px solid #d4d4d8 !important;
        -webkit-backdrop-filter: blur(14px);
        backdrop-filter: blur(14px);
    }
    .dark .mobile-app-header {
        background-color: rgba(10, 10, 10, 0.88) !important;
        border-bottom-color: #27272a !important;
    }

    .mobile-icon-btn {
        background-color: #f4f4f5 !important;
        border: 1px solid #e4e4e7 !important;
        color: #3f3f46 !important;
    }
    .dark .mobile-icon-btn {
        background-color: #18181b !important;
        border: 1px solid #27272a !important;
        color: #e4e4e7 !important;
    }

    .mobile-tab-bar {
        position: fixed !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        z-index: 40 !important;
        background-color: rgba(255, 255, 255, 0.96) !important;
        border-top: 1px solid #d4d4d8 !important;
        padding: 6px 6px max(10px, env(safe-area-inset-bottom)) !important;
        -webkit-backdrop-filter: blur(14px);
        backdrop-filter: blur(14px);
    }
    .dark .mobile-tab-bar {
        background-color: rgba(18, 18, 21, 0.95) !important;
        border-top-color: #27272a !important;
    }

    .mobile-tab-item {
        color: #71717a !important;
        min-height: 44px;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    .dark .mobile-tab-item {
        color: #a1a1aa !important;
    }
    .mobile-tab-item[data-current],
    .mobile-tab-item[data-current] svg {
        color: #AB0A0A !important;
        font-weight: 600 !important;
    }
    .dark .mobile-tab-item[data-current],
    .dark .mobile-tab-item[data-current] svg {
        color: #F87171 !important;
    }

    .mobile-sheet-panel {
        background-color: #ffffff !important;
        border-top: 1px solid #d4d4d8 !important;
        padding-bottom: max(1.5rem, env(safe-area-inset-bottom)) !important;
        transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .dark .mobile-sheet-panel {
        background-color: #18181b !important;
        border-top-color: #27272a !important;
    }

    @media (max-width: 1023px) {
        html, body { overscroll-behavior-y: none; }
        a, button { -webkit-tap-highlight-color: transparent; touch-action: manipulation; }
        input:not([type='checkbox']):not([type='radio']), select, textarea { font-size: 16px; }

        [data-content-area] {
            padding-bottom: calc(6rem + env(safe-area-inset-bottom)) !important;
        }
        [data-flux-main] {
            padding: 1rem 1rem 1.25rem !important;
        }
        [data-flux-main] > footer {
            display: none !important;
        }

        /* Prototype mobile card polish: clean 16px radius, dark zinc-900 / light white surfaces */
        .admin-page { gap: 1rem !important; }
        .dash { gap: 1rem !important; }
        .dash-header { display: none !important; }
        .dash > [data-flux-separator] { display: none !important; }

        .mobile-pill-tabs {
            display: flex !important;
            flex-wrap: nowrap !important;
            overflow-x: auto !important;
            gap: 0.5rem !important;
            border-bottom: 0 !important;
            padding-bottom: 0.25rem !important;
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .mobile-pill-tabs::-webkit-scrollbar { display: none; }
        .mobile-pill-tabs > button {
            flex-shrink: 0 !important;
            border-radius: 9999px !important;
            padding: 0.45rem 0.9rem !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
            border: 1px solid #d4d4d8 !important;
            background: #ffffff !important;
            color: #52525b !important;
        }
        .dark .mobile-pill-tabs > button {
            border-color: #27272a !important;
            background: #18181b !important;
            color: #d4d4d8 !important;
        }
        .mobile-pill-tabs > button[aria-selected='true'] {
            background: #AB0A0A !important;
            border-color: #AB0A0A !important;
            color: #ffffff !important;
        }

        [data-flux-card],
        .dash-card,
        .admin-card {
            border-radius: 1rem !important;
        }
        .dark [data-flux-card],
        .dark .dash-card,
        .dark .admin-card {
            background-color: #18181b !important;
            border-color: #27272a !important;
        }

        [data-responsive-table='scroll'] {
            -webkit-overflow-scrolling: touch;
        }
        [data-responsive-table='scroll'] table {
            border-collapse: collapse;
        }
        [data-responsive-table='scroll'] th,
        [data-responsive-table='scroll'] td {
            padding: 0.65rem 0.85rem !important;
            font-size: 0.8125rem !important;
        }
        [data-responsive-table='scroll'] thead th {
            font-size: 0.6875rem !important;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background-color: rgba(24, 24, 27, 0.03);
        }
        .dark [data-responsive-table='scroll'] thead th {
            background-color: rgba(255, 255, 255, 0.03);
            color: #a1a1aa !important;
        }
        .admin-card .admin-table-panel {
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }
    }

    @media (min-width: 768px) {
        .md\:table-cell { display: table-cell; }
        .md\:text-left { text-align: left; }
    }

    .compliance-card-btn {
        cursor: pointer;
        border: 1px solid #e4e4e7;
        background-color: #ffffff;
        border-radius: 1rem;
        transition: border-color 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
    }
    .dark .compliance-card-btn {
        border-color: #27272a;
        background-color: #18181b;
    }
    .compliance-card-btn[aria-pressed='true'] {
        border-color: rgba(220, 38, 38, 0.55);
        background-color: rgba(185, 28, 28, 0.06);
        box-shadow: 0 0 0 1px rgba(220, 38, 38, 0.2);
    }
    .dark .compliance-card-btn[aria-pressed='true'] {
        border-color: rgba(239, 68, 68, 0.55);
        background-color: rgba(185, 28, 28, 0.12);
        box-shadow: 0 0 0 1px rgba(239, 68, 68, 0.25);
    }

    .mobile-list-row {
        transition: background-color 120ms ease;
    }
    .mobile-list-row:hover,
    .mobile-list-row:active {
        background-color: rgba(24, 24, 27, 0.04);
    }
    .dark .mobile-list-row:hover,
    .dark .mobile-list-row:active {
        background-color: rgba(255, 255, 255, 0.05);
    }

    @media (prefers-reduced-motion: reduce) {
        .mobile-sheet-panel { transition: none; }
    }
</style>

@php
    $assetHost = request()->getHost();
    $isPublicTunnelHost = str_contains($assetHost, 'ngrok')
        || str_contains($assetHost, 'loca.lt')
        || str_contains($assetHost, 'localtunnel.me');

    if ($isPublicTunnelHost) {
        \Illuminate\Support\Facades\Vite::useHotFile(storage_path('framework/vite.hot.disabled'));
    }
@endphp

@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
@fluxAppearance

<script>
    document.addEventListener('alpine:init', () => {
        const themeStorageKey = () => window.appThemeStorageKey || 'app-theme';

        const applyTheme = (theme) => {
            document.documentElement.classList.toggle('dark', theme === 'dark');
            document.documentElement.classList.toggle('light', theme === 'light');
            document.documentElement.style.setProperty(
                'background-color',
                theme === 'dark' ? '#0a0a0a' : '#e8e8e8',
                'important',
            );

            if (window.Flux) {
                if (typeof window.Flux.applyAppearance === 'function') {
                    window.Flux.applyAppearance(theme);
                } else {
                    window.Flux.appearance = theme;
                }
            }

            localStorage.setItem('flux.appearance', theme);
            localStorage.setItem('admin-theme', theme);
            localStorage.setItem('kiosk-theme', theme);
        };

        Alpine.store('kioskTheme', {
            storageKey: themeStorageKey(),
            theme: localStorage.getItem(themeStorageKey()) || 'dark',
            init() {
                this.storageKey = themeStorageKey();
                this.theme = localStorage.getItem(this.storageKey) || this.theme || 'dark';
                this.apply();
            },
            toggle() {
                const nextTheme = this.theme === 'dark' ? 'light' : 'dark';
                const swap = () => {
                    this.theme = nextTheme;
                    this.apply();
                };

                if (document.startViewTransition) {
                    document.startViewTransition(swap);
                } else {
                    swap();
                }
            },
            apply() {
                this.theme = this.theme === 'light' ? 'light' : 'dark';
                applyTheme(this.theme);
                localStorage.setItem(this.storageKey, this.theme);
            },
        });
    });
</script>
