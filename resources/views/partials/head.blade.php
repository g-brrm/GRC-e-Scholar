<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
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

@fonts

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
