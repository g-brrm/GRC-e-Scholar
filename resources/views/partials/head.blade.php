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
@if (config('pwa.install_enabled'))
    <meta name="theme-color" content="#b91c1c">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $applicationName }}">
    <meta name="pwa-enabled" content="true">
    <meta name="pwa-release-version" content="{{ config('app.version', '0.9.0') }}">
    <meta name="web-push-enabled" content="{{ config('pwa.web_push_enabled') && filled(config('webpush.vapid.subject')) && filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key')) ? 'true' : 'false' }}">
    <meta name="vapid-public-key" content="{{ (string) config('webpush.vapid.public_key') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/pwa/apple-touch-icon-180.png') }}">
    <script src="{{ asset('js/pwa.js') }}?v={{ file_exists(public_path('js/pwa.js')) ? filemtime(public_path('js/pwa.js')) : '1' }}" defer></script>
@else
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
@endif
<link rel="stylesheet" href="{{ asset('vendor/driver/driver.css') }}">
<script src="{{ asset('vendor/driver/driver.js.iife.js') }}" defer></script>
<script src="{{ asset('js/guided-tour.js') }}?v={{ file_exists(public_path('js/guided-tour.js')) ? filemtime(public_path('js/guided-tour.js')) : '1' }}" defer></script>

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
    body { background-color: #e8e8e8 !important; }
    html.dark body { background-color: #0a0a0a !important; }
    [data-content-area] { background-color: #e8e8e8; }
    html.dark [data-content-area] { background-color: #0a0a0a !important; }
    [data-flux-main] { background-color: #e8e8e8 !important; }
    html.dark [data-flux-main] { background-color: #0a0a0a !important; }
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
        background-color: rgba(255, 255, 255, 0.96) !important;
        border-bottom: 1px solid #d4d4d8 !important;
        -webkit-backdrop-filter: blur(14px);
        backdrop-filter: blur(14px);
    }
    .dark .mobile-app-header {
        background-color: rgba(18, 18, 21, 0.95) !important;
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

    .sidebar-term-card {
        border-radius: 0.625rem;
        border: 1px solid rgba(171, 10, 10, 0.35);
        background-color: rgba(171, 10, 10, 0.06);
        padding: 0.625rem 0.75rem;
    }
    .sidebar-term-card__label {
        font-size: 10px;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #8a0707;
    }
    .sidebar-term-card__value {
        margin-top: 0.25rem;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.35;
        color: #18181b;
    }
    .dark .sidebar-term-card {
        border-color: rgba(185, 28, 28, 0.55);
        background-color: #240c0d;
    }
    .dark .sidebar-term-card__label {
        color: #f3c4c4;
    }
    .dark .sidebar-term-card__value {
        color: #fafafa;
    }

    .content-topbar {
        grid-area: header;
        width: 100%;
        position: sticky;
        top: 0;
        z-index: 30;
        display: none;
        min-height: 3.25rem;
        align-items: center;
        justify-content: flex-end;
        gap: 0.5rem;
        border-bottom: 1px solid rgba(228, 228, 231, 0.9);
        background-color: rgba(250, 250, 250, 0.95);
        padding: 0.375rem 1.25rem;
        -webkit-backdrop-filter: blur(8px);
        backdrop-filter: blur(8px);
    }
    .dark .content-topbar {
        border-bottom-color: rgba(63, 63, 70, 0.8);
        background-color: rgba(24, 24, 27, 0.95);
    }
    @media (min-width: 1024px) {
        .content-topbar {
            display: flex;
        }
    }
    .content-topbar-btn {
        display: inline-flex;
        height: 2.25rem;
        width: 2.25rem;
        align-items: center;
        justify-content: center;
        border-radius: 9999px;
        border: 1px solid #d4d4d8;
        background-color: #ffffff;
        color: #3f3f46;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease;
    }
    .content-topbar-btn:hover {
        background-color: #f4f4f5;
    }
    .dark .content-topbar-btn {
        border-color: #3f3f46;
        background-color: #18181b;
        color: #e4e4e7;
    }
    .dark .content-topbar-btn:hover {
        background-color: #27272a;
    }

    /* Editable Combobox (preset + custom reason) — inline so spacing/theme apply without Vite rebuild */
    .grc-combobox {
        position: relative;
        width: 100%;
    }
    .grc-combobox__control {
        position: relative;
        display: flex;
        align-items: center;
    }
    .grc-combobox__input {
        width: 100%;
        min-height: 2.5rem;
        border-radius: 0.5rem;
        border: 1px solid #d4d4d8;
        background-color: #ffffff;
        padding: 0.5rem 2.5rem 0.5rem 0.875rem;
        font-size: 0.875rem;
        line-height: 1.4;
        color: #18181b;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }
    .grc-combobox__input::placeholder {
        color: #a1a1aa;
    }
    .grc-combobox__input:focus {
        outline: none;
        border-color: var(--color-accent, #AB0A0A);
        box-shadow: 0 0 0 2px rgba(171, 10, 10, 0.2);
    }
    .dark .grc-combobox__input {
        border-color: #3f3f46;
        background-color: #09090b;
        color: #fafafa;
    }
    .dark .grc-combobox__input::placeholder {
        color: #71717a;
    }
    .dark .grc-combobox__input:focus {
        border-color: var(--color-accent, #B91C1C);
        box-shadow: 0 0 0 2px rgba(185, 28, 28, 0.25);
    }
    .grc-combobox__toggle {
        position: absolute;
        right: 0.25rem;
        top: 50%;
        transform: translateY(-50%);
        display: inline-flex;
        height: 2rem;
        width: 2rem;
        align-items: center;
        justify-content: center;
        border-radius: 0.375rem;
        color: #71717a;
        background: transparent;
        border: 0;
        cursor: pointer;
        transition: background-color 120ms ease, color 120ms ease;
    }
    .grc-combobox__toggle:hover {
        background-color: #f4f4f5;
        color: #18181b;
    }
    .dark .grc-combobox__toggle {
        color: #a1a1aa;
    }
    .dark .grc-combobox__toggle:hover {
        background-color: #27272a;
        color: #fafafa;
    }
    .grc-combobox__menu {
        position: absolute;
        left: 0;
        right: 0;
        top: 100%;
        z-index: 80;
        margin-top: 0.5rem;
        overflow: visible;
        border-radius: 0.5rem;
        border: 1px solid #e4e4e7;
        background-color: #ffffff;
        padding: 0.375rem 0;
        box-shadow: 0 14px 32px -6px rgba(0, 0, 0, 0.16), 0 4px 10px -4px rgba(0, 0, 0, 0.08);
    }
    .grc-menu-scroll {
        max-height: 15.5rem;
        overflow-y: auto;
    }
    .grc-combobox__menu[data-placement] {
        margin-top: 0;
        right: auto;
    }
    .grc-combobox__menu::before {
        content: "";
        position: absolute;
        top: -5px;
        left: 1.125rem;
        width: 9px;
        height: 9px;
        transform: rotate(45deg);
        background-color: #ffffff;
        border-left: 1px solid #e4e4e7;
        border-top: 1px solid #e4e4e7;
        pointer-events: none;
    }
    .grc-combobox__menu[data-placement='top']::before {
        top: auto;
        bottom: -5px;
        transform: rotate(225deg);
    }
    .dark .grc-combobox__menu {
        border-color: rgba(255, 255, 255, 0.09);
        background-color: #1c2128;
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6);
    }
    .dark .grc-combobox__menu::before {
        background-color: #1c2128;
        border-left-color: rgba(255, 255, 255, 0.09);
        border-top-color: rgba(255, 255, 255, 0.09);
    }
    .grc-combobox__option {
        display: flex;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.625rem 1rem;
        text-align: left;
        font-size: 0.875rem;
        line-height: 1.4;
        color: #18181b;
        background: transparent;
        border: 0;
        cursor: pointer;
        transition: background-color 100ms ease, color 100ms ease;
    }
    .grc-combobox__option:hover,
    .grc-combobox__option[data-active='true'] {
        background-color: #f4f4f5;
        color: #09090b;
    }
    .dark .grc-combobox__option {
        color: #f4f4f5;
    }
    .dark .grc-combobox__option:hover,
    .dark .grc-combobox__option[data-active='true'] {
        background-color: rgba(255, 255, 255, 0.08);
        color: #ffffff;
    }
    .grc-combobox__option[data-selected='true'] {
        font-weight: 600;
        background-color: #f4f4f5;
    }
    .dark .grc-combobox__option[data-selected='true'] {
        font-weight: 600;
        background-color: rgba(255, 255, 255, 0.06);
    }
    .grc-combobox__empty {
        padding: 0.625rem 0.75rem;
        font-size: 0.8125rem;
        color: #71717a;
    }

    /* Custom styled dropdown for all select elements across the app */
    select[data-grc-select-enhanced] {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        white-space: nowrap !important;
        border: 0 !important;
        pointer-events: none !important;
    }
    .grc-select-trigger {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        width: auto;
        max-width: 100%;
        min-height: 2.5rem;
        border-radius: 0.5rem;
        border: 1px solid #d4d4d8;
        background-color: #ffffff;
        padding: 0.4375rem 0.75rem 0.4375rem 0.875rem;
        font-size: 0.875rem;
        line-height: 1.35;
        color: #18181b;
        text-align: left;
        cursor: pointer;
        transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
    }
    .grc-select-trigger--block {
        width: 100%;
    }
    @media (min-width: 1024px) {
        .grc-filter-grid-3 {
            grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr) minmax(0, 1fr) !important;
        }
    }
    @media (min-width: 640px) {
        .grc-filter-grid-2 {
            grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr) !important;
        }
    }
    .grc-select-trigger--sm {
        min-height: 2.25rem;
        padding: 0.3125rem 0.625rem 0.3125rem 0.75rem;
    }
    .grc-select-trigger:hover:not(:disabled) {
        border-color: #a1a1aa;
    }
    .grc-select-trigger[aria-expanded='true'],
    .grc-select-trigger:focus-visible {
        outline: none;
        border-color: var(--color-accent, #AB0A0A);
        box-shadow: 0 0 0 2px rgba(171, 10, 10, 0.2);
    }
    .grc-select-trigger:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }
    .dark .grc-select-trigger {
        border-color: #3f3f46;
        background-color: #09090b;
        color: #fafafa;
    }
    .dark .grc-select-trigger:hover:not(:disabled) {
        border-color: #52525b;
        background-color: #18181b;
    }
    .dark .grc-select-trigger[aria-expanded='true'],
    .dark .grc-select-trigger:focus-visible {
        border-color: var(--color-accent, #B91C1C);
        box-shadow: 0 0 0 2px rgba(185, 28, 28, 0.25);
    }
    .grc-select-trigger__label {
        min-width: 0;
        flex: 1 1 auto;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .grc-select-trigger__label[data-placeholder='true'] {
        color: #a1a1aa;
    }
    .dark .grc-select-trigger__label[data-placeholder='true'] {
        color: #71717a;
    }
    .grc-select-trigger__chevron {
        flex-shrink: 0;
        width: 1rem;
        height: 1rem;
        color: #71717a;
        transition: transform 150ms ease;
    }
    .grc-select-trigger[aria-expanded='true'] .grc-select-trigger__chevron {
        transform: rotate(180deg);
    }
    .grc-select-portal-menu {
        position: fixed;
        z-index: 9999;
        overflow: visible;
        border-radius: 0.5rem;
        border: 1px solid #e4e4e7;
        background-color: #ffffff;
        padding: 0.375rem 0;
        box-shadow: 0 14px 32px -6px rgba(0, 0, 0, 0.16), 0 4px 10px -4px rgba(0, 0, 0, 0.08);
    }
    .grc-select-portal-menu[data-placement='bottom']::before {
        content: "";
        position: absolute;
        top: -5px;
        left: 1.125rem;
        width: 9px;
        height: 9px;
        transform: rotate(45deg);
        background-color: #ffffff;
        border-left: 1px solid #e4e4e7;
        border-top: 1px solid #e4e4e7;
        pointer-events: none;
    }
    .dark .grc-select-portal-menu {
        border-color: rgba(255, 255, 255, 0.09);
        background-color: #1c2128;
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6);
    }
    .dark .grc-select-portal-menu[data-placement='bottom']::before {
        background-color: #1c2128;
        border-left-color: rgba(255, 255, 255, 0.09);
        border-top-color: rgba(255, 255, 255, 0.09);
    }

    /* Unified dropdown menu — applies the same panel/option design app-wide */
    ui-menu[data-flux-menu]:empty,
    ui-menu[data-flux-menu]:not([data-open]):not(:popover-open) {
        display: none !important;
    }
    ui-menu[data-flux-menu] {
        min-width: 12rem;
        max-width: min(24rem, calc(100vw - 1.5rem));
        overflow: visible;
        border-radius: 0.5rem;
        border: 1px solid #e4e4e7;
        background-color: #ffffff;
        padding: 0.375rem 0;
        color: #18181b;
        box-shadow: 0 14px 32px -6px rgba(0, 0, 0, 0.16), 0 4px 10px -4px rgba(0, 0, 0, 0.08);
    }
    .dark ui-menu[data-flux-menu] {
        border-color: rgba(255, 255, 255, 0.09);
        background-color: #1c2128;
        color: #f4f4f5;
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6);
    }
    ui-menu[data-flux-menu]::before {
        content: "";
        position: absolute;
        top: -5px;
        left: 1.125rem;
        width: 9px;
        height: 9px;
        transform: rotate(45deg);
        background-color: #ffffff;
        border-left: 1px solid #e4e4e7;
        border-top: 1px solid #e4e4e7;
        pointer-events: none;
    }
    .dark ui-menu[data-flux-menu]::before {
        background-color: #1c2128;
        border-left-color: rgba(255, 255, 255, 0.09);
        border-top-color: rgba(255, 255, 255, 0.09);
    }
    ui-dropdown[position$='end'] ui-menu[data-flux-menu]::before {
        left: auto;
        right: 1.125rem;
    }
    ui-dropdown[position^='top'] ui-menu[data-flux-menu]::before {
        top: auto;
        bottom: -5px;
        transform: rotate(225deg);
    }
    ui-menu[data-flux-menu] :is(ui-menu-radio-group, ui-menu-checkbox-group, ui-menu-group) {
        display: block;
    }
    ui-menu[data-flux-menu] :is([data-flux-menu-item], ui-menu-radio, ui-menu-checkbox) {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        width: 100%;
        border-radius: 0;
        padding: 0.625rem 1rem;
        font-size: 0.875rem;
        line-height: 1.4;
        font-weight: 500;
        color: #18181b;
        background-color: transparent;
        text-align: left;
        box-shadow: none;
        cursor: pointer;
        transition: background-color 100ms ease, color 100ms ease;
    }
    ui-menu[data-flux-menu] :is([data-flux-menu-item], ui-menu-radio, ui-menu-checkbox):hover,
    ui-menu[data-flux-menu] :is([data-flux-menu-item], ui-menu-radio, ui-menu-checkbox)[data-active]:not([data-active='false']) {
        background-color: #f4f4f5;
        color: #09090b;
    }
    .dark ui-menu[data-flux-menu] :is([data-flux-menu-item], ui-menu-radio, ui-menu-checkbox) {
        color: #f4f4f5;
    }
    .dark ui-menu[data-flux-menu] :is([data-flux-menu-item], ui-menu-radio, ui-menu-checkbox):hover,
    .dark ui-menu[data-flux-menu] :is([data-flux-menu-item], ui-menu-radio, ui-menu-checkbox)[data-active]:not([data-active='false']) {
        background-color: rgba(255, 255, 255, 0.08);
        color: #ffffff;
    }
    ui-menu[data-flux-menu] :is(ui-menu-radio, ui-menu-checkbox)[data-checked],
    ui-menu[data-flux-menu] :is(ui-menu-radio, ui-menu-checkbox)[aria-checked='true'] {
        font-weight: 600;
        background-color: #f4f4f5;
    }
    .dark ui-menu[data-flux-menu] :is(ui-menu-radio, ui-menu-checkbox)[data-checked],
    .dark ui-menu[data-flux-menu] :is(ui-menu-radio, ui-menu-checkbox)[aria-checked='true'] {
        background-color: rgba(255, 255, 255, 0.06);
    }
    ui-menu[data-flux-menu] [data-flux-menu-item][class*='data-active:bg-red-50']:hover,
    ui-menu[data-flux-menu] [data-flux-menu-item][class*='data-active:bg-red-50'][data-active]:not([data-active='false']) {
        background-color: #fef2f2;
        color: #dc2626;
    }
    .dark ui-menu[data-flux-menu] [data-flux-menu-item][class*='data-active:bg-red-50']:hover,
    .dark ui-menu[data-flux-menu] [data-flux-menu-item][class*='data-active:bg-red-50'][data-active]:not([data-active='false']) {
        background-color: rgba(248, 113, 113, 0.2);
        color: #f87171;
    }
    ui-menu[data-flux-menu] [data-flux-menu-item-icon] {
        color: #71717a;
    }
    .dark ui-menu[data-flux-menu] [data-flux-menu-item-icon] {
        color: #a1a1aa;
    }
    ui-menu[data-flux-menu] :is([data-flux-menu-item], ui-menu-radio, ui-menu-checkbox):hover [data-flux-menu-item-icon],
    ui-menu[data-flux-menu] :is([data-flux-menu-item], ui-menu-radio, ui-menu-checkbox)[data-active]:not([data-active='false']) [data-flux-menu-item-icon] {
        color: currentColor;
    }
    ui-menu[data-flux-menu] [data-flux-menu-heading] {
        padding: 0.5rem 1rem 0.25rem;
        font-size: 0.6875rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #71717a;
    }
    .dark ui-menu[data-flux-menu] [data-flux-menu-heading] {
        color: #a1a1aa;
    }
    ui-menu[data-flux-menu] [data-flux-menu-separator] {
        margin: 0.375rem 0;
        height: 1px;
        background-color: #e4e4e7;
    }
    ui-menu[data-flux-menu] [data-flux-menu-separator] > * {
        display: none;
    }
    .dark ui-menu[data-flux-menu] [data-flux-menu-separator] {
        background-color: rgba(255, 255, 255, 0.08);
    }

    /* Custom <details> action menus and column panels (super-admin modules) */
    body .action-dropdown[open] .action-menu,
    body .dept-action-dropdown[open] .dept-action-menu,
    body .dept-columns-panel {
        border-radius: 0.5rem;
        border: 1px solid #e4e4e7;
        background: #ffffff;
        padding: 0.375rem 0;
        box-shadow: 0 14px 32px -6px rgba(0, 0, 0, 0.16), 0 4px 10px -4px rgba(0, 0, 0, 0.08);
    }
    .dark body .action-dropdown[open] .action-menu,
    .dark body .dept-action-dropdown[open] .dept-action-menu,
    .dark body .dept-columns-panel {
        border-color: rgba(255, 255, 255, 0.09);
        background: #1c2128;
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6);
    }
    body .action-dropdown[open] .action-item,
    body .dept-action-dropdown[open] .dept-action-item {
        border-radius: 0;
        padding: 0.625rem 1rem;
        font-size: 0.875rem;
        font-weight: 500;
        line-height: 1.4;
        transition: background-color 100ms ease;
    }
    body .action-dropdown[open] .action-item:hover,
    body .dept-action-dropdown[open] .dept-action-item:hover {
        background: #f4f4f5;
    }
    .dark body .action-dropdown[open] .action-item:hover,
    .dark body .dept-action-dropdown[open] .dept-action-item:hover {
        background: rgba(255, 255, 255, 0.08);
    }
    body .dept-columns-panel {
        padding: 0.75rem;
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
<style>
    /* Post-Vite modal sizing overrides so compiled app.css never forces full-height stretch or 36rem clamp */
    /* Flux OTP wrapper carries data-flux-control; strip its outer box and make each digit box a square */
    .light [data-flux-otp],
    .dark [data-flux-otp] {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }
    [data-flux-otp] [data-flux-input] {
        width: 2.75rem !important;
        height: 2.75rem !important;
        flex: 0 0 2.75rem !important;
    }
    [data-flux-otp] [data-flux-otp-input] {
        width: 2.75rem !important;
        height: 2.75rem !important;
        padding: 0 !important;
        text-align: center;
        font-size: 1.125rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }
    [data-flux-modal] > dialog.grc-modal-shell.grc-devotion-review-modal {
        display: flex !important;
        flex-direction: column !important;
        width: min(56rem, calc(100vw - 2rem)) !important;
        max-width: min(56rem, calc(100vw - 2rem)) !important;
        height: fit-content !important;
        min-height: 0 !important;
        max-height: calc(100dvh - 2rem) !important;
        margin: auto !important;
        overflow-y: auto !important;
    }
    [data-flux-modal] > dialog.grc-modal-shell.grc-devotion-review-modal:not([open]) {
        display: none !important;
    }
    .grc-modal-shell.grc-activity-attendance-modal {
        width: min(64rem, calc(100vw - 2rem)) !important;
        max-width: min(64rem, calc(100vw - 2rem)) !important;
    }
    .grc-modal-shell.grc-cs-details-modal {
        width: min(52rem, calc(100vw - 2rem)) !important;
        max-width: min(52rem, calc(100vw - 2rem)) !important;
    }
    @media (max-width: 40rem) {
        [data-flux-modal] > dialog.grc-modal-shell.grc-devotion-review-modal,
        .grc-modal-shell.grc-activity-attendance-modal,
        .grc-modal-shell.grc-cs-details-modal {
            width: calc(100vw - 1rem) !important;
            max-width: calc(100vw - 1rem) !important;
        }
    }
</style>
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

        document.addEventListener('livewire:navigated', () => {
            const savedTheme = localStorage.getItem(themeStorageKey()) === 'light' ? 'light' : 'dark';
            applyTheme(savedTheme);
        });
    });

    (() => {
        if (window.__grcSelectEnhancerInit) return;
        window.__grcSelectEnhancerInit = true;

        let activeSelect = null;
        let activeTrigger = null;
        let portalMenu = null;
        let activeIndex = -1;

        const closeMenu = () => {
            if (portalMenu) {
                portalMenu.remove();
                portalMenu = null;
            }
            if (activeTrigger) {
                activeTrigger.setAttribute('aria-expanded', 'false');
            }
            activeSelect = null;
            activeTrigger = null;
            activeIndex = -1;
        };

        const syncTrigger = (select, trigger) => {
            const labelEl = trigger.querySelector('.grc-select-trigger__label');
            if (!labelEl) return;
            const selected = select.options[select.selectedIndex];
            const text = selected ? selected.textContent.trim() : '';
            const label = text || 'Select…';
            const placeholderState = (!selected || (selected.disabled && selected.value === '')) ? 'true' : 'false';
            const isBlock = select.classList.contains('w-full') || select.classList.contains('grc-filter-select');
            const isSmall = select.classList.contains('min-h-9');
            const nextClass = 'grc-select-trigger'
                + (isBlock ? ' grc-select-trigger--block' : ' min-w-[10rem]')
                + (isSmall ? ' grc-select-trigger--sm' : '');

            // Only write when something changed — unconditional writes retrigger the DOM observer.
            if (labelEl.textContent !== label) labelEl.textContent = label;
            if (labelEl.getAttribute('data-placeholder') !== placeholderState) {
                labelEl.setAttribute('data-placeholder', placeholderState);
            }
            if (trigger.disabled !== select.disabled) trigger.disabled = select.disabled;
            if (trigger.className !== nextClass) trigger.className = nextClass;
            const ariaLabel = select.getAttribute('aria-label');
            if (ariaLabel && trigger.getAttribute('aria-label') !== ariaLabel) {
                trigger.setAttribute('aria-label', ariaLabel);
            }
        };

        const positionMenu = (trigger, menu) => {
            const rect = trigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom - 12;
            const spaceAbove = rect.top - 12;
            const menuHeight = Math.min(256, menu.scrollHeight || 200);
            const openUp = spaceBelow < Math.min(menuHeight, 180) && spaceAbove > spaceBelow;

            menu.style.minWidth = `${Math.max(rect.width, 160)}px`;
            menu.style.maxWidth = `${Math.min(window.innerWidth - 24, Math.max(rect.width, 320))}px`;
            menu.style.left = `${Math.min(Math.max(12, rect.left), window.innerWidth - Math.max(rect.width, 160) - 12)}px`;

            if (openUp) {
                menu.setAttribute('data-placement', 'top');
                menu.style.top = 'auto';
                menu.style.bottom = `${window.innerHeight - rect.top + 8}px`;
                menu.style.maxHeight = `${Math.max(120, Math.min(256, spaceAbove))}px`;
            } else {
                menu.setAttribute('data-placement', 'bottom');
                menu.style.bottom = 'auto';
                menu.style.top = `${rect.bottom + 8}px`;
                menu.style.maxHeight = `${Math.max(120, Math.min(256, spaceBelow))}px`;
            }
        };

        const selectOption = (select, trigger, value) => {
            if (select.value !== value) {
                select.value = value;
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            syncTrigger(select, trigger);
            closeMenu();
            trigger.focus();
        };

        const openMenu = (select, trigger) => {
            if (activeTrigger === trigger) {
                closeMenu();
                return;
            }
            closeMenu();

            const menu = document.createElement('div');
            menu.className = 'grc-select-portal-menu';
            menu.setAttribute('role', 'listbox');

            const scrollWrap = document.createElement('div');
            scrollWrap.className = 'grc-menu-scroll';

            const options = Array.from(select.options).filter((opt) => !(opt.disabled && opt.value === ''));
            options.forEach((opt, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.role = 'option';
                btn.className = 'grc-combobox__option';
                const isSelected = opt.value === select.value;
                btn.setAttribute('data-selected', isSelected ? 'true' : 'false');
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                btn.disabled = opt.disabled;
                if (opt.disabled) btn.style.opacity = '0.45';

                const span = document.createElement('span');
                span.textContent = opt.textContent.trim();
                btn.appendChild(span);

                if (isSelected) {
                    activeIndex = idx;
                }

                btn.addEventListener('mouseenter', () => {
                    activeIndex = idx;
                    menu.querySelectorAll('.grc-combobox__option').forEach((el, i) => {
                        el.setAttribute('data-active', i === idx ? 'true' : 'false');
                    });
                });
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (!opt.disabled) selectOption(select, trigger, opt.value);
                });

                scrollWrap.appendChild(btn);
            });

            menu.appendChild(scrollWrap);

            document.body.appendChild(menu);
            positionMenu(trigger, menu);
            trigger.setAttribute('aria-expanded', 'true');
            activeSelect = select;
            activeTrigger = trigger;
            portalMenu = menu;
        };

        const enhanceSelect = (select) => {
            if (
                select.dataset.grcSelectEnhanced === '1'
                || select.multiple
                || Number(select.getAttribute('size') || 1) > 1
                || select.hasAttribute('data-native-select')
                || select.classList.contains('sr-only')
            ) {
                return;
            }

            select.dataset.grcSelectEnhanced = '1';

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.dataset.grcSelectTriggerFor = '1';
            trigger.innerHTML = '<span class="grc-select-trigger__label"></span><svg class="grc-select-trigger__chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>';

            select.insertAdjacentElement('afterend', trigger);
            syncTrigger(select, trigger);

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                openMenu(select, trigger);
            });

            trigger.addEventListener('keydown', (e) => {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key) && activeTrigger !== trigger) {
                    e.preventDefault();
                    openMenu(select, trigger);
                    return;
                }
                if (activeTrigger !== trigger || !portalMenu) return;
                const items = Array.from(portalMenu.querySelectorAll('.grc-combobox__option:not(:disabled)'));
                if (!items.length) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeIndex = (activeIndex + 1) % items.length;
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeIndex = (activeIndex - 1 + items.length) % items.length;
                } else if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    items[Math.max(0, activeIndex)]?.click();
                    return;
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    closeMenu();
                    return;
                }
                items.forEach((el, i) => el.setAttribute('data-active', i === activeIndex ? 'true' : 'false'));
                items[activeIndex]?.scrollIntoView({ block: 'nearest' });
            });

            select.addEventListener('change', () => syncTrigger(select, trigger));

            new MutationObserver(() => {
                if (!document.body.contains(select)) {
                    trigger.remove();
                    return;
                }
                syncTrigger(select, trigger);
            }).observe(select, { childList: true, subtree: true, attributes: true });
        };

        const scan = () => {
            document.querySelectorAll('select:not([data-grc-select-enhanced])').forEach(enhanceSelect);
            document.querySelectorAll('button[data-grc-select-trigger-for]').forEach((btn) => {
                const prev = btn.previousElementSibling;
                if (!prev || prev.tagName !== 'SELECT') {
                    btn.remove();
                } else {
                    syncTrigger(prev, btn);
                }
            });
        };

        document.addEventListener('click', (e) => {
            if (portalMenu && !portalMenu.contains(e.target) && (!activeTrigger || !activeTrigger.contains(e.target))) {
                closeMenu();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && portalMenu) closeMenu();
        });
        window.addEventListener('resize', closeMenu);
        document.addEventListener('scroll', (e) => {
            if (portalMenu && e.target !== portalMenu) closeMenu();
        }, true);

        let scanQueued = false;
        const queueScan = () => {
            if (scanQueued) return;
            scanQueued = true;
            requestAnimationFrame(() => {
                scanQueued = false;
                scan();
            });
        };

        const nodeNeedsEnhancement = (node) => {
            if (!(node instanceof Element)) return false;
            return node.matches('select, button[data-grc-select-trigger-for]')
                || Boolean(node.querySelector('select, button[data-grc-select-trigger-for]'));
        };

        document.addEventListener('DOMContentLoaded', () => {
            scan();
            const bodyObserver = new MutationObserver((mutations) => {
                for (const mutation of mutations) {
                    if (mutation.target instanceof Element && mutation.target.closest('.grc-select-trigger')) {
                        continue;
                    }
                    for (const node of mutation.addedNodes) {
                        if (nodeNeedsEnhancement(node)) return queueScan();
                    }
                    for (const node of mutation.removedNodes) {
                        if (nodeNeedsEnhancement(node)) return queueScan();
                    }
                }
            });
            bodyObserver.observe(document.body, { childList: true, subtree: true });
        });
        document.addEventListener('livewire:navigating', closeMenu);
        document.addEventListener('livewire:navigated', () => {
            closeMenu();
            scan();
        });
    })();
</script>
