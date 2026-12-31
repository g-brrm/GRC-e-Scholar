@assets
    <style>
        .attendance-terminal-page {
            --terminal-background: var(--kiosk-surface-sunken);
            --terminal-card: var(--kiosk-surface);
            --terminal-card-secondary: var(--kiosk-surface-muted);
            --terminal-border: var(--kiosk-border);
            --terminal-text: var(--kiosk-text);
            --terminal-muted: var(--kiosk-text-muted);
            --terminal-primary: var(--kiosk-accent);
            --terminal-primary-hover: var(--kiosk-accent-hover);
            --terminal-warning-bg: #fef2f2;
            --terminal-warning-border: #fecaca;
            --terminal-warning-text: #dc2626;
            --terminal-surface: var(--kiosk-surface-muted);
            --terminal-clock-pill-bg: var(--kiosk-accent-dim);
            --terminal-clock-pill-text: var(--kiosk-accent);
            --terminal-shadow-card: var(--kiosk-shadow);
            --terminal-shadow-main: var(--kiosk-shadow);
        }

        .dark .attendance-terminal-page {
            --terminal-warning-bg: rgba(127, 29, 29, 0.22);
            --terminal-warning-border: rgba(248, 113, 113, 0.35);
            --terminal-warning-text: #fca5a5;
        }

        #scholarship-attendance-qr-reader {
            min-height: 220px;
            height: 100%;
        }

        #scholarship-attendance-qr-reader > div {
            width: 100% !important;
            height: 100% !important;
            border: 0 !important;
            background: transparent !important;
        }

        #scholarship-attendance-qr-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover;
            border-radius: 12px;
        }

        #scholarship-attendance-qr-reader__dashboard_section,
        #scholarship-attendance-qr-reader__scan_region img {
            display: none !important;
        }

        .terminal-scanner-guide {
            position: absolute;
            width: 28px;
            height: 28px;
            border-color: var(--terminal-primary);
            border-style: solid;
            border-width: 0;
            pointer-events: none;
        }

        .terminal-scanner-guide-top-left { top: 14px; left: 14px; border-top-width: 3px; border-left-width: 3px; border-top-left-radius: 8px; }
        .terminal-scanner-guide-top-right { top: 14px; right: 14px; border-top-width: 3px; border-right-width: 3px; border-top-right-radius: 8px; }
        .terminal-scanner-guide-bottom-left { bottom: 14px; left: 14px; border-bottom-width: 3px; border-left-width: 3px; border-bottom-left-radius: 8px; }
        .terminal-scanner-guide-bottom-right { bottom: 14px; right: 14px; border-bottom-width: 3px; border-right-width: 3px; border-bottom-right-radius: 8px; }

        @media (max-width: 1023px) {
            .attendance-terminal-page[data-mobile-flat="true"] {
                min-height: 0;
                background: transparent;
            }

            .terminal-summary-card-mobile {
                background: var(--terminal-card) !important;
                border: 1px solid var(--terminal-border) !important;
                border-radius: 14px !important;
                padding: 12px 0 !important;
            }

            .terminal-summary-card-mobile > div:not(:last-child) {
                border-right: 1px solid var(--terminal-border) !important;
            }

            .terminal-recent-mobile {
                background: var(--terminal-card) !important;
                border: 1px solid var(--terminal-border) !important;
                border-radius: 10px !important;
                box-shadow: none !important;
                padding: 12px !important;
            }
        }
    </style>

    <script>
        window.scholarshipAttendanceTerminalState = function () {
            return {
                now: new Date(),
                clockInterval: null,
                scanner: null,
                scannerRunning: false,
                scannerLoading: false,
                scannerError: '',
                scannerStatus: '',
                cameras: [],
                selectedCameraId: null,
                scanLocked: false,
                scanLockTimer: null,

                init() {
                    this.clockInterval = setInterval(() => this.now = new Date(), 1000);
                    this.$nextTick(() => this.initializeCamera());

                    window.addEventListener('beforeunload', () => this.stopCamera(), { once: true });
                    document.addEventListener('livewire:navigating', () => this.stopCamera(), { once: true });
                },

                formatClockTime() {
                    return this.now.toLocaleTimeString('en-US', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: true,
                    });
                },

                formatClockDate() {
                    return this.now.toLocaleDateString('en-US', {
                        month: 'long',
                        day: 'numeric',
                        year: 'numeric',
                    });
                },

                toggleTheme() {
                    const themeStore = window.Alpine ? Alpine.store('kioskTheme') : null;

                    if (themeStore) {
                        themeStore.toggle();
                    }
                },

                async initializeCamera() {
                    this.scannerLoading = true;
                    this.scannerError = '';
                    this.scannerStatus = 'Requesting camera permission...';

                    try {
                        if (!window.isSecureContext) {
                            throw new Error('secure-context');
                        }

                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                            throw new Error('camera-api');
                        }

                        await this.ensureQrLibrary();

                        const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                        stream.getTracks().forEach((track) => track.stop());

                        const cameras = await window.Html5Qrcode.getCameras();
                        this.cameras = Array.isArray(cameras) ? cameras : [];

                        if (this.cameras.length === 0) {
                            throw new Error('no-camera');
                        }

                        this.selectedCameraId = this.preferredCameraId() || this.cameras[0].id;
                        await this.startCamera();
                    } catch (error) {
                        this.scannerStatus = '';
                        this.scannerError = this.describeCameraError(error);
                    } finally {
                        this.scannerLoading = false;
                    }
                },

                async ensureQrLibrary() {
                    if (window.Html5Qrcode) {
                        return;
                    }

                    if (!window.__scholarshipQrLibraryPromise) {
                        window.__scholarshipQrLibraryPromise = new Promise((resolve, reject) => {
                            const script = document.createElement('script');
                            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                            script.async = true;
                            script.onload = () => resolve();
                            script.onerror = () => reject(new Error('qr-library'));
                            document.head.appendChild(script);
                        });
                    }

                    await window.__scholarshipQrLibraryPromise;
                },

                preferredCameraId() {
                    const camera = this.cameras.find((item) => {
                        const label = String(item.label || '').toLowerCase();

                        return label.includes('back') || label.includes('rear') || label.includes('environment');
                    });

                    return camera ? camera.id : null;
                },

                describeCameraError(error) {
                    const name = String(error && error.name ? error.name : '').trim();
                    const message = String(error && error.message ? error.message : '');

                    if (message === 'secure-context') {
                        return 'Camera access requires HTTPS or localhost.';
                    }

                    if (message === 'camera-api') {
                        return 'This browser does not support camera access. Use manual QR input.';
                    }

                    if (message === 'no-camera') {
                        return 'No camera found. Use manual QR input instead.';
                    }

                    if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                        return 'Camera permission was denied. Allow access or use manual QR input.';
                    }

                    if (name === 'NotReadableError' || name === 'TrackStartError') {
                        return 'The camera is already in use. Close the other app or tab and retry.';
                    }

                    return 'Camera scanner unavailable. Use manual QR input and check the browser permissions.';
                },

                lockScan() {
                    this.scanLocked = true;

                    if (this.scanLockTimer) {
                        clearTimeout(this.scanLockTimer);
                    }

                    this.scanLockTimer = setTimeout(() => this.scanLocked = false, 2500);
                },

                async handleQrDecoded(decodedText) {
                    if (this.scanLocked || String(decodedText || '').trim() === '') {
                        return;
                    }

                    this.lockScan();
                    this.scannerStatus = 'QR detected. Recording attendance...';
                    this.scannerError = '';

                    try {
                        await this.$wire.set('qrPayload', String(decodedText).trim());
                        await this.$wire.scan();
                        this.scannerStatus = 'Scan submitted. Read the confirmation above.';
                    } catch (error) {
                        this.scannerError = 'The scan could not be submitted. Use manual QR input and retry.';
                    }
                },

                async startCamera() {
                    if (this.scannerRunning || this.cameras.length === 0) {
                        return;
                    }

                    if (!this.scanner) {
                        this.scanner = new window.Html5Qrcode('scholarship-attendance-qr-reader');
                    }

                    const attempts = [];

                    if (this.selectedCameraId) {
                        attempts.push({ deviceId: { exact: this.selectedCameraId } });
                    }

                    attempts.push({ facingMode: { exact: 'environment' } }, { facingMode: 'environment' });

                    let lastError = null;

                    for (const cameraConfig of attempts) {
                        try {
                            await this.scanner.start(
                                cameraConfig,
                                {
                                    fps: 10,
                                    aspectRatio: 1,
                                    qrbox: (width, height) => {
                                        const edge = Math.floor(Math.min(width, height) * 0.72);

                                        return { width: edge, height: edge };
                                    },
                                },
                                (decodedText) => this.handleQrDecoded(decodedText),
                                () => {},
                            );
                            lastError = null;
                            break;
                        } catch (error) {
                            lastError = error;
                        }
                    }

                    if (lastError) {
                        throw lastError;
                    }

                    this.scannerRunning = true;
                    this.scannerStatus = 'Camera active. Align the student QR inside the frame.';
                },

                async stopCamera() {
                    if (!this.scanner || !this.scannerRunning) {
                        return;
                    }

                    await this.scanner.stop();
                    this.scannerRunning = false;
                    this.scannerStatus = 'Camera paused.';
                },

                async toggleCamera() {
                    if (this.scannerLoading || this.cameras.length === 0) {
                        return;
                    }

                    if (this.scannerRunning) {
                        await this.stopCamera();

                        return;
                    }

                    await this.startCamera();
                },

                async switchCamera() {
                    if (this.scannerLoading || !this.selectedCameraId) {
                        return;
                    }

                    try {
                        this.scannerLoading = true;

                        if (this.scannerRunning) {
                            await this.stopCamera();
                        }

                        await this.startCamera();
                    } catch (error) {
                        this.scannerError = this.describeCameraError(error);
                    } finally {
                        this.scannerLoading = false;
                    }
                },
            };
        };
    </script>
@endassets

<div
    x-data="scholarshipAttendanceTerminalState()"
    x-init="init()"
    @if ($isCellLeader) data-mobile-flat="true" @endif
    class="attendance-terminal-page min-h-screen bg-[var(--terminal-background)] text-[var(--terminal-text)]"
>
    <div class="mx-auto w-full max-w-[1440px] space-y-4 px-0 py-0 lg:space-y-5 lg:px-6 lg:py-6">
        <header
            class="hidden flex-wrap items-center justify-between gap-4 rounded-[18px] border bg-[var(--terminal-card)] px-6 py-5 lg:flex"
            style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-card);"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-[var(--terminal-text)]">Session Terminal</h1>
                <div class="mt-1 flex flex-wrap items-center gap-2 text-[13px] text-[var(--terminal-muted)]">
                    <a href="{{ route('dashboard') }}" class="font-semibold text-[var(--terminal-primary)] hover:text-[var(--terminal-primary-hover)]">Dashboard</a>
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                    <span class="font-medium">Fellowship &amp; Caregroup Terminal</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="grc-tag inline-flex h-[34px] items-center gap-2 rounded-full border px-3.5 text-[13px] font-semibold" style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);">
                    <span
                        class="size-2 rounded-full"
                        x-bind:class="scannerLoading ? 'animate-pulse bg-amber-400' : (scannerRunning ? 'animate-pulse bg-emerald-500' : (scannerError ? 'bg-rose-500' : 'bg-zinc-400'))"
                    ></span>
                    <span x-text="scannerLoading ? 'Starting scanner' : (scannerRunning ? 'Scanner active' : (scannerError ? 'Manual entry available' : (cameras.length > 0 ? 'Scanner paused' : 'Manual entry only')))"></span>
                </span>
                <button
                    type="button"
                    x-on:click="toggleTheme()"
                    class="inline-flex h-[34px] w-[34px] items-center justify-center rounded-full border transition hover:border-[var(--terminal-primary)] hover:text-[var(--terminal-primary)]"
                    style="border-color: var(--terminal-border);"
                    aria-label="Toggle theme"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1.5m0 15V21m6.364-14.364-1.06 1.06M6.696 17.304l-1.06 1.06m12.728 0-1.06-1.06M6.696 6.696l-1.06-1.06M21 12h-1.5m-15 0H3m9 4.5a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Z" />
                    </svg>
                </button>
            </div>
        </header>

        @if ($message)
            @php
                $messageClasses = match ($messageType) {
                    'success' => 'border-emerald-300/70 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                    'danger' => 'border-rose-300/70 bg-rose-500/10 text-rose-700 dark:text-rose-300',
                    default => 'border-zinc-300/70 bg-zinc-500/10 text-zinc-700 dark:text-zinc-200',
                };
            @endphp
            <div class="rounded-xl border px-4 py-3 text-sm font-semibold {{ $messageClasses }}" role="status">
                {{ $message }}
            </div>
        @endif

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
            <article
                class="rounded-[18px] border bg-[var(--terminal-card)] p-4 max-lg:border-0 max-lg:bg-transparent max-lg:p-0 max-lg:shadow-none sm:p-6"
                style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-main);"
            >
                <div class="hidden lg:block">
                    <h2 class="text-[28px] font-bold leading-tight text-[var(--terminal-text)] md:text-[30px]">Scan Attendance QR</h2>
                    <p class="mt-1 text-sm text-[var(--terminal-muted)]">Use the student’s existing QR code or enter Student ID below. This terminal never writes Gratis hours.</p>
                </div>

                <div class="mt-0 grid gap-3 lg:mt-6 lg:grid-cols-2">
                    <div class="{{ $isCellLeader ? 'hidden lg:block' : '' }}">
                        <label for="scholarship-attendance-session" class="mb-1.5 block text-xs font-semibold text-[var(--terminal-text)] lg:mb-2 lg:text-[13px]">Open session</label>
                        <select
                            id="scholarship-attendance-session"
                            wire:model="sessionId"
                            required
                            class="h-[42px] w-full rounded-[10px] border px-3 text-sm font-semibold text-[var(--terminal-text)] focus:border-[var(--terminal-primary)] focus:ring-2 focus:ring-[var(--terminal-primary)]/25"
                            style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);"
                        >
                            <option value="">Select a session</option>
                            @if ($canUseDirectCaregroup)
                                <option value="caregroup-direct">Caregroup Weekly Attendance (Today — No Schedule Needed)</option>
                            @endif
                            @foreach ($sessions as $session)
                                <option value="{{ $session->id }}">{{ ucfirst($session->context) }} — {{ $session->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Matches Department Head attendance-terminal: camera frame ABOVE Start/Switch buttons on mobile --}}
                <div class="flex flex-col-reverse lg:flex-col">
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end lg:mt-5">
                        <div class="hidden flex-1 lg:block">
                            <label for="scholarship-attendance-camera" class="mb-2 block text-[13px] font-semibold text-[var(--terminal-text)]">Camera Source</label>
                            <select
                                id="scholarship-attendance-camera"
                                x-model="selectedCameraId"
                                x-on:change="switchCamera()"
                                x-bind:disabled="scannerLoading || cameras.length === 0"
                                class="h-[42px] w-full rounded-[10px] border px-3 text-sm font-semibold text-[var(--terminal-text)] focus:border-[var(--terminal-primary)] focus:ring-2 focus:ring-[var(--terminal-primary)]/25 disabled:cursor-not-allowed disabled:opacity-60"
                                style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);"
                            >
                                <template x-for="(camera, index) in cameras" :key="camera.id">
                                    <option :value="camera.id" x-text="camera.label || `Camera ${index + 1}`"></option>
                                </template>
                            </select>
                        </div>

                        <div class="flex w-full items-center gap-2 lg:w-auto">
                            <button
                                type="button"
                                x-on:click="toggleCamera()"
                                x-bind:disabled="scannerLoading || cameras.length === 0"
                                class="inline-flex h-[40px] flex-1 shrink-0 items-center justify-center gap-2 rounded-[10px] px-4 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-60 lg:h-[42px] lg:flex-none"
                                style="background-color: var(--terminal-primary);"
                                onmouseover="this.style.backgroundColor='var(--terminal-primary-hover)'"
                                onmouseout="this.style.backgroundColor='var(--terminal-primary)'"
                            >
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M6.5 4.75a.75.75 0 0 0-1.125.65v9.2a.75.75 0 0 0 1.125.65l7.75-4.6a.75.75 0 0 0 0-1.3L6.5 4.75Z" />
                                </svg>
                                <span x-text="scannerRunning ? 'Pause Scanner' : 'Start Scanner'"></span>
                            </button>

                            <button
                                type="button"
                                x-on:click="if (cameras.length > 1) { const idx = cameras.findIndex(c => c.id === selectedCameraId); selectedCameraId = cameras[(idx + 1) % cameras.length].id; switchCamera(); }"
                                x-bind:disabled="scannerLoading || cameras.length < 2"
                                class="inline-flex shrink-0 items-center justify-center rounded-[10px] border text-[var(--terminal-muted)] transition disabled:opacity-50 lg:hidden"
                                style="width: 40px; height: 40px; min-width: 40px; min-height: 40px; border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);"
                                aria-label="Switch camera"
                            >
                                <flux:icon name="arrow-path" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <div class="mt-2 lg:mt-5">
                        <div class="mb-2 text-center text-xs font-medium text-[var(--terminal-muted)] lg:hidden">Camera scanner</div>
                        <div
                            class="relative mx-auto aspect-square w-full overflow-hidden rounded-2xl border-2 border-dashed border-[#AB0A0A] sm:max-w-[340px] lg:max-w-[420px] lg:border lg:border-solid lg:border-[var(--terminal-border)]"
                            style="background-color: var(--terminal-surface);"
                        >
                            <div id="scholarship-attendance-qr-reader" wire:ignore class="h-full w-full"></div>

                            <div class="terminal-scanner-guide terminal-scanner-guide-top-left hidden lg:block"></div>
                            <div class="terminal-scanner-guide terminal-scanner-guide-top-right hidden lg:block"></div>
                            <div class="terminal-scanner-guide terminal-scanner-guide-bottom-left hidden lg:block"></div>
                            <div class="terminal-scanner-guide terminal-scanner-guide-bottom-right hidden lg:block"></div>

                            <div
                                x-show="!scannerRunning"
                                class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center bg-[var(--terminal-surface)]/75 px-4 text-center"
                            >
                                <flux:icon name="qr-code" class="mb-2 size-10 text-zinc-500 lg:hidden" />
                                <svg class="mb-2 hidden size-9 text-slate-400 lg:block dark:text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5h15m-13.5 0v9m12-9v9m-10.5 0h7.5M9 10.5h6M9 13.5h6M9 16.5h6M7.5 19.5h9a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 16.5 4.5h-9A2.25 2.25 0 0 0 5.25 6.75v10.5A2.25 2.25 0 0 0 7.5 19.5Z" />
                                </svg>
                                <p class="text-xs font-medium text-[var(--terminal-muted)] lg:hidden">Align scholar QR code</p>
                                <p class="hidden text-sm font-semibold text-[var(--terminal-text)] lg:block">Camera preview will appear here</p>
                                <p class="mt-1 hidden text-[13px] text-[var(--terminal-muted)] lg:block">Align the student QR inside the frame</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    x-show="scannerError"
                    class="mt-3 flex items-center gap-2 rounded-[10px] border px-3 py-2 text-[13px] font-medium"
                    style="background-color: var(--terminal-warning-bg); border-color: var(--terminal-warning-border); color: var(--terminal-warning-text);"
                    role="alert"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11.5a.75.75 0 0 0-1.5 0v4a.75.75 0 0 0 1.5 0v-4Zm-.75 8.25a.875.875 0 1 0 0-1.75.875.875 0 0 0 0 1.75Z" clip-rule="evenodd" />
                    </svg>
                    <span x-text="scannerError"></span>
                </div>

                <p x-show="!scannerError && scannerStatus" x-text="scannerStatus" class="mt-3 text-[13px] font-medium text-[var(--terminal-muted)]"></p>

                <div class="mt-5">
                    <p class="text-sm font-semibold text-[var(--terminal-text)]">Or enter Student ID manually</p>
                    <form wire:submit.prevent="scan" class="mt-2 flex flex-col gap-2 sm:flex-row">
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-3 inline-flex items-center text-[var(--terminal-muted)]">
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 2.75a3.75 3.75 0 1 0 0 7.5 3.75 3.75 0 0 0 0-7.5Zm-5.5 12A3.75 3.75 0 0 1 8.25 11h3.5a3.75 3.75 0 0 1 3.75 3.75V16a.75.75 0 0 1-1.5 0v-1.25a2.25 2.25 0 0 0-2.25-2.25h-3.5A2.25 2.25 0 0 0 6 14.75V16a.75.75 0 0 1-1.5 0v-1.25Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <input
                                id="scholarship-attendance-student-id"
                                wire:model="qrPayload"
                                type="text"
                                inputmode="text"
                                required
                                maxlength="100"
                                placeholder="Enter student ID"
                                autocomplete="off"
                                spellcheck="false"
                                autofocus
                                class="h-[44px] w-full rounded-[10px] border pl-9 pr-3 text-sm font-medium text-[var(--terminal-text)] focus:border-[var(--terminal-primary)] focus:ring-2 focus:ring-[var(--terminal-primary)]/25"
                                style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);"
                            />
                        </div>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="scan"
                            class="inline-flex h-[44px] items-center justify-center gap-2 rounded-[10px] px-5 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-60"
                            style="background-color: var(--terminal-primary);"
                            onmouseover="this.style.backgroundColor='var(--terminal-primary-hover)'"
                            onmouseout="this.style.backgroundColor='var(--terminal-primary)'"
                        >
                            <span wire:loading wire:target="scan" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span>
                            Record attendance
                        </button>
                    </form>
                    @error('sessionId') <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p> @enderror
                    @error('qrPayload') <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p> @enderror
                </div>
            </article>

            <aside class="hidden space-y-5 lg:block">
                <section
                    class="rounded-[18px] border bg-[var(--terminal-card)] p-5"
                    style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-card);"
                >
                    <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold" style="background-color: var(--terminal-clock-pill-bg); color: var(--terminal-clock-pill-text);">
                        <span class="size-2 rounded-full" style="background-color: var(--terminal-primary);"></span>
                        Live Terminal Clock
                    </div>
                    <p class="mt-3 text-3xl font-bold tabular-nums text-[var(--terminal-text)]" x-text="formatClockTime()"></p>
                    <p class="mt-1 text-sm text-[var(--terminal-muted)]" x-text="formatClockDate()"></p>
                </section>

                <section
                    class="rounded-[18px] border bg-[var(--terminal-card)] p-5"
                    style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-card);"
                >
                    <h2 class="text-base font-bold text-[var(--terminal-text)]">Session Rules</h2>
                    <p class="mt-2 text-xs leading-5 text-[var(--terminal-muted)]">
                        Attendance is checked against the selected session, scanner assignment, active student account, term enrollment, and duplicate constraints. Caregroup and Fellowship records remain separate from Gratis.
                    </p>
                </section>
            </aside>
        </section>

        @if ($isCellLeader)
            <div class="terminal-summary-card-mobile grid grid-cols-3 text-center lg:hidden" data-mobile-scanner-summary>
                <div class="px-2">
                    <div class="text-[11px] text-[var(--terminal-muted)]">Today</div>
                    <div class="mt-0.5 text-base font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $todayCount }}</div>
                </div>
                <div class="px-2">
                    <div class="text-[11px] text-[var(--terminal-muted)]">This Week</div>
                    <div class="mt-0.5 text-base font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $weekCount }}</div>
                </div>
                <div class="px-2">
                    <div class="text-[11px] text-[var(--terminal-muted)]">Total</div>
                    <div class="mt-0.5 text-base font-bold tabular-nums text-[var(--terminal-text)]">{{ $totalVerifiedCount }}</div>
                </div>
            </div>

            <section class="terminal-recent-mobile lg:hidden" data-mobile-scanner-recent>
                <div class="mb-2.5 flex items-center justify-between gap-3">
                    <h3 class="text-[13px] font-medium text-[var(--terminal-text)]">Recent scans</h3>
                    <a href="{{ $recentQueueRoute }}" wire:navigate class="text-[11px] font-medium text-[#AB0A0A] dark:text-red-400">View queue &rsaquo;</a>
                </div>
                <div class="terminal-mobile-table-wrap border-y" style="border-color: var(--terminal-border);">
                    <table class="w-full table-fixed border-collapse text-xs">
                        <thead style="background-color: var(--terminal-table-head, var(--terminal-card-secondary));">
                            <tr class="text-left text-[11px] text-[var(--terminal-muted)]">
                                <th style="width: 48%; padding: 8px 6px; font-weight: 500;">Scholar</th>
                                <th style="width: 24%; padding: 8px 4px; font-weight: 500;">Status</th>
                                <th style="width: 28%; padding: 8px 6px; font-weight: 500; text-align: right;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentScans as $scan)
                                <tr
                                    wire:key="mobile-recent-scan-{{ $scan->id }}"
                                    @if (! $loop->last) style="border-bottom: 1px solid var(--terminal-border);" @endif
                                >
                                    <td style="padding: 9px 6px; overflow: hidden;">
                                        <div class="truncate font-medium text-[var(--terminal-text)]">{{ $scan->user?->name ?? '—' }}</div>
                                        <div class="truncate text-[11px] text-[var(--terminal-muted)]">{{ $scan->user?->user_code ?? '—' }}</div>
                                    </td>
                                    <td style="padding: 9px 4px;">
                                        <span class="inline-block whitespace-nowrap rounded bg-emerald-100 text-[11px] font-medium text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300" style="border-radius: 4px; padding: 2px 6px;">
                                            Verified
                                        </span>
                                    </td>
                                    <td style="padding: 9px 6px; text-align: right; font-size: 11px; white-space: nowrap;" class="tabular-nums text-[var(--terminal-muted)]">
                                        {{ ($scan->meeting_date ?? $scan->fellowshipSchedule?->scheduled_date ?? $scan->verified_at)?->format('M d') ?? '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="padding: 26px 12px; text-align: center;">
                                        <flux:icon name="clipboard-document-list" class="mx-auto mb-1 text-[var(--terminal-muted)]" style="width: 20px; height: 20px;" />
                                        <div class="text-xs font-medium text-[var(--terminal-text)]">No scans yet</div>
                                        <div class="mt-0.5 text-[11px] text-[var(--terminal-muted)]">Scanned activity will appear here.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</div>
