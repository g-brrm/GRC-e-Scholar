<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $targetUser->name }} QR Code</title>
    @vite(['resources/css/app.css'])
    <script>
        (() => {
            const appearance = window.localStorage.getItem('flux.appearance') || 'system';
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const isDark = appearance === 'dark' || (appearance === 'system' && prefersDark);

            document.documentElement.classList.toggle('dark', isDark);
        })();
    </script>
    <style>
        :root {
            --background: #e8e8e8;
            --card: #ffffff;
            --card-border: #e5e7eb;
            --text: #18181b;
            --muted: #71717a;
            --surface: #fafaf9;
            --primary: #ab0a0a;
            --primary-hover: #8a0707;
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", system-ui, "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            color-scheme: light;
        }

        .dark {
            --background: #0a0a0a;
            --card: #171717;
            --card-border: #404040;
            --text: #fafafa;
            --muted: #a3a3a3;
            --surface: #262626;
            --primary: #b91c1c;
            --primary-hover: #991b1b;
            color-scheme: dark;
        }

        body {
            margin: 0;
            background: var(--background) !important;
            color: var(--text);
            height: 100dvh;
            overflow: hidden;
        }

        .qr-page {
            height: 100dvh;
            overflow: hidden;
        }

        .qr-layout {
            height: 100%;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(10px, 2vh, 20px) 24px;
            box-sizing: border-box;
        }

        .qr-card {
            width: 100%;
            max-width: 760px;
            max-height: calc(100dvh - clamp(20px, 4vh, 40px));
            background: var(--card);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            box-shadow: none;
            padding: clamp(20px, 3vh, 32px);
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
        }

        .dark .qr-card {
            box-shadow: none;
        }

        .qr-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            min-height: 0;
            height: auto;
            padding: 4px 9px;
            width: fit-content;
            max-width: 100%;
            align-self: flex-start;
            border: 0;
            border-radius: 6px;
            background: rgba(171, 10, 10, 0.12);
            color: var(--primary);
            font-size: 12px;
            font-weight: 500;
            line-height: 1;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            box-sizing: border-box;
        }

        .dark .qr-badge {
            background: rgba(212, 52, 52, 0.15);
            color: #d43434;
        }

        .qr-badge svg {
            display: none;
        }

        .qr-name {
            margin: clamp(12px, 2vh, 24px) 0 0;
            font-size: clamp(28px, 3vw, 32px);
            font-weight: 800;
            line-height: 1.15;
            color: var(--text);
        }

        .qr-meta {
            margin: 6px 0 0;
            font-size: 17px;
            font-weight: 500;
            color: var(--muted);
        }

        .qr-panel {
            width: 100%;
            height: clamp(240px, 38vh, 360px);
            margin-top: clamp(14px, 2vh, 24px);
            border-radius: 12px;
            padding: clamp(16px, 2vh, 24px);
            border: 1px solid var(--card-border);
            background: var(--surface);
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .dark .qr-panel {
            border-color: #404040;
            background: #262626;
        }

        .qr-frame {
            position: relative;
            width: fit-content;
            height: fit-content;
            padding: 16px;
            box-sizing: border-box;
        }

        .qr-box {
            width: clamp(196px, 28vh, 270px);
            height: clamp(196px, 28vh, 270px);
            background: #ffffff;
            border-radius: 14px;
            padding: clamp(12px, 1.8vh, 18px);
            box-sizing: border-box;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
            display: grid;
            place-items: center;
        }

        .qr-box svg {
            width: 100%;
            height: 100%;
            display: block;
            background: #ffffff;
        }

        .scanner-corner {
            position: absolute;
            width: 22px;
            height: 22px;
            border-color: var(--primary);
            border-style: solid;
            pointer-events: none;
            box-sizing: border-box;
        }

        .scanner-corner.tl {
            top: 0;
            left: 0;
            border-width: 2px 0 0 2px;
            border-radius: 5px 0 0 0;
        }

        .scanner-corner.tr {
            top: 0;
            right: 0;
            border-width: 2px 2px 0 0;
            border-radius: 0 5px 0 0;
        }

        .scanner-corner.bl {
            bottom: 0;
            left: 0;
            border-width: 0 0 2px 2px;
            border-radius: 0 0 0 5px;
        }

        .scanner-corner.br {
            right: 0;
            bottom: 0;
            border-width: 0 2px 2px 0;
            border-radius: 0 0 5px 0;
        }

        .user-code-block {
            margin-top: clamp(14px, 1.8vh, 24px);
        }

        .user-code-label {
            font-size: 14px;
            font-weight: 600;
            color: var(--muted);
        }

        .user-code-value {
            margin-top: 6px;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 0.08em;
            font-family: "Consolas", "Menlo", "Monaco", "Courier New", monospace;
            color: var(--text);
        }

        .qr-divider {
            margin-top: clamp(12px, 1.6vh, 18px);
            margin-bottom: clamp(12px, 1.6vh, 18px);
            border: 0;
            border-top: 1px dashed var(--card-border);
        }

        .dark .qr-divider {
            border-top-color: #3f3f46;
        }

        .qr-actions {
            display: flex;
            gap: 12px;
            margin-top: clamp(10px, 1.4vh, 16px);
            flex-wrap: wrap;
        }

        .qr-btn {
            height: 48px;
            padding: 0 22px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            border: 1px solid var(--card-border);
            background: var(--card);
            color: var(--text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            cursor: pointer;
            box-sizing: border-box;
        }

        .dark .qr-btn {
            background: #171717;
            border-color: #404040;
            color: #fafafa;
        }

        .qr-btn svg {
            width: 18px;
            height: 18px;
            flex: 0 0 18px;
        }

        .qr-btn-primary {
            border-color: var(--primary);
            background: var(--primary);
            color: #ffffff;
        }

        .qr-btn-primary:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        .qr-help {
            margin-top: clamp(10px, 1.4vh, 16px);
            font-size: 13px;
            line-height: 1.45;
            color: var(--muted);
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .qr-help svg {
            width: 16px;
            height: 16px;
            flex: 0 0 16px;
            margin-top: 3px;
        }

        @media (max-width: 1024px) {
            .qr-card {
                max-width: 560px;
                padding: 28px;
            }

            .qr-box {
                width: 230px;
                height: 230px;
            }
        }

        @media (max-width: 767px) {
            body,
            .qr-page {
                height: 100dvh;
                overflow: hidden;
            }

            .qr-layout {
                height: 100%;
                align-items: flex-start;
                justify-content: flex-start;
                padding: 8px;
            }

            .qr-card {
                max-width: 100%;
                height: calc(100dvh - 16px);
                max-height: calc(100dvh - 16px);
                padding: 14px;
                border-radius: 20px;
                display: grid;
                grid-template-rows: auto auto auto auto auto auto auto;
                align-content: start;
            }

            .qr-name {
                margin-top: 10px;
                font-size: 18px;
            }

            .qr-meta {
                margin-top: 4px;
                font-size: 12px;
            }

            .qr-panel {
                margin-top: 10px;
                height: clamp(168px, 29dvh, 248px);
                min-height: 168px;
                padding: 10px;
            }

            .qr-box {
                width: clamp(138px, 22dvh, 184px);
                height: clamp(138px, 22dvh, 184px);
                padding: 8px;
            }

            .user-code-block {
                margin-top: 8px;
            }

            .user-code-label {
                font-size: 12px;
            }

            .user-code-value {
                margin-top: 3px;
                font-size: 15px;
            }

            .qr-divider {
                margin-top: 8px;
                margin-bottom: 8px;
            }

            .qr-actions {
                margin-top: 6px;
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 8px;
            }

            .qr-btn {
                width: 100%;
                height: 40px;
                font-size: 12px;
                padding: 0 10px;
            }

            .qr-help {
                margin-top: 6px;
                font-size: 10px;
                line-height: 1.3;
            }

            .qr-help svg {
                margin-top: 1px;
            }
        }

        @media (max-width: 420px) {
            .qr-actions {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 767px) and (max-height: 740px) {
            .qr-layout {
                padding: 6px 8px;
            }

            .qr-card {
                max-height: calc(100dvh - 12px);
                height: calc(100dvh - 12px);
                padding: 12px;
            }

            .qr-panel {
                height: clamp(148px, 24dvh, 196px);
                margin-top: 10px;
            }

            .qr-box {
                width: clamp(126px, 19dvh, 164px);
                height: clamp(126px, 19dvh, 164px);
                padding: 8px;
            }

            .scanner-corner {
                width: 18px;
                height: 18px;
            }

            .qr-btn {
                height: 38px;
            }
        }

        @media print {
            body {
                background: #ffffff;
            }

            .qr-layout {
                padding: 0;
            }

            .qr-card {
                box-shadow: none;
                border: none;
                max-width: 100%;
            }

            .qr-actions,
            .qr-help {
                display: none;
            }
        }

        .qr-meta-role {
            text-transform: lowercase;
        }

        .qr-meta-separator {
            margin: 0 4px;
        }
    </style>
</head>
<body class="qr-page">
    <main class="qr-layout">
        <section class="qr-card">
            <span class="grc-tag qr-badge">
                <span>Attendance QR</span>
            </span>

            <h1 class="qr-name">{{ $targetUser->name }}</h1>
            <p class="qr-meta">
                {{ $targetUser->department?->name ?? 'No Department' }}
                <span class="qr-meta-separator">&bull;</span>
                <span class="qr-meta-role">{{ $targetUser->getRoleNames()->join(', ') ?: 'no role' }}</span>
            </p>

            <div class="qr-panel">
                <div class="qr-frame">
                    <span class="scanner-corner tl" aria-hidden="true"></span>
                    <span class="scanner-corner tr" aria-hidden="true"></span>
                    <span class="scanner-corner bl" aria-hidden="true"></span>
                    <span class="scanner-corner br" aria-hidden="true"></span>
                    <div class="qr-box">{!! $qrSvg !!}</div>
                </div>
            </div>

            <div class="user-code-block">
                @if (blank($targetUser->user_code))
                    <div class="user-code-label">Email</div>
                    <div class="user-code-value">{{ $targetUser->email ?: '—' }}</div>
                @else
                    <div class="user-code-label">
                        @if ($targetUser->hasRole('student'))
                            Student ID
                        @elseif ($targetUser->hasRole('employee'))
                            Employee ID
                        @else
                            User ID
                        @endif
                    </div>
                    <div class="user-code-value">{{ $targetUser->user_code }}</div>
                @endif
            </div>

            <hr class="qr-divider">

            <div class="qr-actions">
                <a href="{{ $downloadUrl }}" class="qr-btn qr-btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v12m0 0 4-4m-4 4-4-4" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                    </svg>
                    <span>Download QR (SVG)</span>
                </a>
                <button type="button" class="qr-btn" data-qr-print>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 9V4h10v5M6 18H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-1" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 14h10v6H7z" />
                    </svg>
                    <span>Print QR</span>
                </button>
            </div>

            <p class="qr-help">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11.5a.75.75 0 0 0-1.5 0v4a.75.75 0 0 0 1.5 0v-4Zm0 7a.75.75 0 1 0-1.5 0 .75.75 0 0 0 1.5 0Z" clip-rule="evenodd" />
                </svg>
                <span>Use this QR on the Attendance Terminal scanner for automatic time in/out recording.</span>
            </p>
        </section>
    </main>

    @if ($autoPrint ?? false)
        <script>
            window.addEventListener('load', () => window.print());
        </script>
    @endif
    <script>
        document.querySelector('[data-qr-print]')?.addEventListener('click', () => window.print());
    </script>
</body>
</html>
