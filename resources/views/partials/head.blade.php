<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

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
@fluxAppearance

<style>
    .grc-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        border-radius: 0.375rem;
        padding: 0.125rem 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.1;
    }

    .grc-status-active {
        background: #0f2f25;
        color: #4ade80;
    }

    .grc-status-inactive {
        background: #4f1026;
        color: #fb7185;
    }

    .grc-status-neutral {
        background: #1f2937;
        color: #cbd5e1;
    }

    .grc-role-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 0.375rem;
        border: 1px solid rgba(56, 189, 248, 0.45);
        background: rgba(56, 189, 248, 0.14);
        color: #38bdf8;
        padding: 0.125rem 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.1;
    }

    :root:not(.dark) .grc-status-active {
        background: #dcfce7;
        color: #166534;
    }

    :root:not(.dark) .grc-status-inactive {
        background: #ffe4e6;
        color: #9f1239;
    }

    :root:not(.dark) .grc-status-neutral {
        background: #e2e8f0;
        color: #334155;
    }

    :root:not(.dark) .grc-role-badge {
        border-color: #7dd3fc;
        background: #e0f2fe;
        color: #0369a1;
    }
</style>
