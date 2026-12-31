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
            --terminal-success: #10b981;
            --terminal-danger: #ef4444;
            --terminal-warning-bg: #fef2f2;
            --terminal-warning-border: #fecaca;
            --terminal-warning-text: #dc2626;
            --terminal-surface: var(--kiosk-surface-muted);
            --terminal-table-head: var(--kiosk-surface-muted);
            --terminal-row-hover: var(--kiosk-surface-raised);
            --terminal-clock-pill-bg: var(--kiosk-accent-dim);
            --terminal-clock-pill-text: var(--kiosk-accent);
            --terminal-shadow-card: var(--kiosk-shadow);
            --terminal-shadow-main: var(--kiosk-shadow);
        }

        .dark .attendance-terminal-page {
            --terminal-background: var(--kiosk-surface-sunken);
            --terminal-card: var(--kiosk-surface);
            --terminal-card-secondary: var(--kiosk-surface-muted);
            --terminal-border: var(--kiosk-border);
            --terminal-text: var(--kiosk-text);
            --terminal-muted: var(--kiosk-text-muted);
            --terminal-primary: var(--kiosk-accent);
            --terminal-primary-hover: var(--kiosk-accent-hover);
            --terminal-success: #22c55e;
            --terminal-danger: #f43f5e;
            --terminal-warning-bg: rgba(127, 29, 29, 0.22);
            --terminal-warning-border: rgba(248, 113, 113, 0.35);
            --terminal-warning-text: #fca5a5;
            --terminal-surface: var(--kiosk-surface-muted);
            --terminal-table-head: var(--kiosk-surface-muted);
            --terminal-row-hover: var(--kiosk-surface-raised);
            --terminal-clock-pill-bg: var(--kiosk-accent-dim);
            --terminal-clock-pill-text: var(--kiosk-accent);
            --terminal-shadow-card: var(--kiosk-shadow);
            --terminal-shadow-main: var(--kiosk-shadow);
        }

        #attendance-qr-reader {
            min-height: 220px;
            height: 100%;
        }

        #attendance-qr-reader > div {
            width: 100% !important;
            height: 100% !important;
            border: 0 !important;
            background: transparent !important;
        }

        #attendance-qr-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover;
            border-radius: 12px;
        }

        #attendance-qr-reader__dashboard_section,
        #attendance-qr-reader__scan_region img {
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

        .terminal-scanner-guide-top-left {
            top: 18px;
            left: 18px;
            border-top-width: 2px;
            border-left-width: 2px;
            border-top-left-radius: 8px;
        }

        .terminal-scanner-guide-top-right {
            top: 18px;
            right: 18px;
            border-top-width: 2px;
            border-right-width: 2px;
            border-top-right-radius: 8px;
        }

        .terminal-scanner-guide-bottom-left {
            bottom: 18px;
            left: 18px;
            border-bottom-width: 2px;
            border-left-width: 2px;
            border-bottom-left-radius: 8px;
        }

        .terminal-scanner-guide-bottom-right {
            right: 18px;
            bottom: 18px;
            border-right-width: 2px;
            border-bottom-width: 2px;
            border-bottom-right-radius: 8px;
        }

        .terminal-activity-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .terminal-activity-table tbody tr:hover {
            background: var(--terminal-row-hover);
        }

        @media (max-width: 1023px) {
            .attendance-terminal-page[data-mobile-flat="true"] {
                min-height: 0;
                background: transparent;
            }

            .terminal-flat-mobile {
                background: transparent !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
            }

            .terminal-recent-mobile {
                background: var(--terminal-card) !important;
                border: 1px solid var(--terminal-border) !important;
                border-radius: 10px !important;
                box-shadow: none !important;
                padding: 12px !important;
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

            .terminal-table-wrap {
                border-left: 0 !important;
                border-right: 0 !important;
                border-radius: 0 !important;
            }

            .terminal-table-wrap tbody {
                background: transparent !important;
            }

            .terminal-mobile-table-wrap {
                display: block !important;
            }

            .terminal-desktop-table-wrap {
                display: none !important;
            }

            .terminal-mobile-pagination {
                display: flex !important;
            }

            .terminal-desktop-pagination {
                display: none !important;
            }
        }

        @media (min-width: 1024px) {
            .terminal-mobile-table-wrap {
                display: none !important;
            }

            .terminal-desktop-table-wrap {
                display: block !important;
            }

            .terminal-mobile-pagination {
                display: none !important;
            }

            .terminal-desktop-pagination {
                display: flex !important;
            }
        }
    </style>

    <script>
        window.attendanceTerminalState = function () {
            return {
                now: new Date(),
                scanner: null,
                scannerRunning: false,
                scannerLoading: false,
                scannerStatus: '',
                scannerError: '',
                hasCamera: false,
                cameras: [],
                selectedCameraId: null,
                preferredCameraId: null,
                fallbackCameraId: null,
                scanLocked: false,
                scanLockTimer: null,
                clockInterval: null,
                autoStartRetryCount: 0,
                autoStartRetryMax: 2,
                autoStartRetryDelayMs: 900,
                autoStartTimer: null,

                init() {
                    this.clockInterval = setInterval(() => this.now = new Date(), 1000);
                    this.$nextTick(() => this.$refs.userCodeInput?.focus());
                    this.initQrScanner().finally(() => this.ensureAutoStart());

                    window.addEventListener('beforeunload', () => this.stopQrScanner(), { once: true });
                    document.addEventListener('livewire:navigating', () => this.stopQrScanner(), { once: true });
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

                async ensureQrLibrary() {
                    if (window.Html5Qrcode) {
                        return;
                    }

                    if (!window.__attendanceQrLibraryPromise) {
                        window.__attendanceQrLibraryPromise = new Promise((resolve, reject) => {
                            const script = document.createElement('script');
                            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                            script.async = true;
                            script.onload = () => resolve();
                            script.onerror = () => reject(new Error('Unable to load QR scanner library.'));
                            document.head.appendChild(script);
                        });
                    }

                    await window.__attendanceQrLibraryPromise;
                },

                describeScannerError(error) {
                    const name = String(error?.name || '').trim();
                    const message = String(error?.message || '').trim();

                    if (!window.isSecureContext) {
                        return 'Camera needs secure context. Use https:// or localhost / 127.0.0.1.';
                    }

                    if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                        return 'Camera permission denied. Allow camera access in browser settings.';
                    }

                    if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                        return 'No camera found. Connect a camera or continue manual input.';
                    }

                    if (name === 'NotReadableError' || name === 'TrackStartError') {
                        return 'Camera is in use by another app/tab. Close it and try again.';
                    }

                    if (name === 'OverconstrainedError') {
                        return 'Back camera setting is not supported on this device. Retry scanner start.';
                    }

                    if (name === 'SecurityError') {
                        return 'Browser blocked camera access by security policy.';
                    }

                    if (name !== '' || message !== '') {
                        return `Scanner error (${name || 'unknown'}): ${message || 'Unable to initialize camera.'}`;
                    }

                    return 'Camera scanner unavailable. Check permissions and page security.';
                },

                async ensureCameraAccess() {
                    if (!navigator?.mediaDevices?.getUserMedia) {
                        throw new Error('This browser does not support camera access.');
                    }

                    const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    stream.getTracks().forEach((track) => track.stop());
                },

                getPreferredCameraId(cameras) {
                    const taggedBackCamera = cameras.find((camera) => {
                        const label = String(camera?.label || '').toLowerCase();

                        return label.includes('back')
                            || label.includes('rear')
                            || label.includes('environment');
                    });

                    return taggedBackCamera?.id ?? null;
                },

                formatCameraName(camera, index) {
                    const name = String(camera?.label || '').trim();

                    return name !== '' ? name : `Camera ${index + 1}`;
                },

                parseScannedCode(payload) {
                    const value = String(payload || '').trim();

                    if (value === '') {
                        return '';
                    }

                    try {
                        const parsed = JSON.parse(value);
                        const jsonCode = parsed.user_code || parsed.userCode || parsed.code || parsed.id || '';

                        if (String(jsonCode).trim() !== '') {
                            return String(jsonCode).trim();
                        }
                    } catch (e) {}

                    if (/^https?:\/\//i.test(value)) {
                        try {
                            const url = new URL(value);
                            const queryCode = url.searchParams.get('user_code') || url.searchParams.get('userCode') || url.searchParams.get('code');

                            if (String(queryCode || '').trim() !== '') {
                                return String(queryCode).trim();
                            }
                        } catch (e) {}
                    }

                    return value;
                },

                lockScanning() {
                    this.scanLocked = true;

                    if (this.scanLockTimer) {
                        clearTimeout(this.scanLockTimer);
                    }

                    this.scanLockTimer = setTimeout(() => this.scanLocked = false, 3200);
                },

                async handleQrDecoded(decodedText) {
                    if (this.scanLocked) {
                        return;
                    }

                    const scannedCode = this.parseScannedCode(decodedText);

                    if (scannedCode === '') {
                        return;
                    }

                    this.lockScanning();
                    this.scannerStatus = `Scanned: ${scannedCode}`;
                    this.scannerError = '';

                    try {
                        await this.$wire.set('userCode', scannedCode);
                        await this.$wire.processEntry();
                    } catch (error) {
                        this.scannerError = 'Unable to submit scanned code. You can still enter manually.';
                    }
                },

                async initQrScanner() {
                    this.scannerLoading = true;
                    this.scannerError = '';
                    this.scannerStatus = 'Initializing camera scanner...';
                    this.autoStartRetryCount = 0;

                    try {
                        if (!window.isSecureContext) {
                            throw new Error('Insecure context');
                        }

                        await this.ensureQrLibrary();
                        await this.ensureCameraAccess();

                        const cameras = await window.Html5Qrcode.getCameras();
                        const availableCameras = cameras || [];
                        this.cameras = availableCameras;

                        if (availableCameras.length === 0) {
                            this.scannerStatus = '';
                            this.scannerError = 'No camera detected. Use manual input instead.';
                            this.hasCamera = false;
                            return;
                        }

                        this.hasCamera = true;
                        this.preferredCameraId = this.getPreferredCameraId(availableCameras);
                        this.fallbackCameraId = availableCameras[0]?.id ?? null;
                        this.selectedCameraId = this.preferredCameraId ?? this.fallbackCameraId;
                        await this.startQrScanner();
                    } catch (error) {
                        this.scannerStatus = '';
                        this.scannerError = this.describeScannerError(error);
                    } finally {
                        this.scannerLoading = false;
                    }
                },

                async ensureAutoStart() {
                    if (this.scannerRunning || this.scannerLoading || !this.hasCamera || this.scannerError !== '') {
                        return;
                    }

                    try {
                        await this.startQrScanner();
                    } catch (error) {
                        if (this.autoStartRetryCount >= this.autoStartRetryMax) {
                            this.scannerError = this.describeScannerError(error);
                            return;
                        }

                        this.autoStartRetryCount += 1;

                        if (this.autoStartTimer) {
                            clearTimeout(this.autoStartTimer);
                        }

                        this.autoStartTimer = setTimeout(() => this.ensureAutoStart(), this.autoStartRetryDelayMs);
                    }
                },

                async startQrScanner() {
                    if (this.scannerRunning || !this.hasCamera) {
                        return;
                    }

                    this.scannerError = '';

                    if (!this.scanner) {
                        this.scanner = new window.Html5Qrcode('attendance-qr-reader');
                    }

                    const config = {
                        fps: 15,
                        aspectRatio: 1,
                        qrbox: (viewfinderWidth, viewfinderHeight) => {
                            const edge = Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.72);

                            return { width: edge, height: edge };
                        },
                    };

                    const startAttempts = [
                        { facingMode: { exact: 'environment' } },
                        { facingMode: 'environment' },
                    ];

                    if (this.selectedCameraId) {
                        startAttempts.push({ deviceId: { exact: this.selectedCameraId } });
                    }

                    if (this.preferredCameraId && this.preferredCameraId !== this.selectedCameraId) {
                        startAttempts.push({ deviceId: { exact: this.preferredCameraId } });
                    }

                    if (this.fallbackCameraId && this.fallbackCameraId !== this.selectedCameraId && this.fallbackCameraId !== this.preferredCameraId) {
                        startAttempts.push({ deviceId: { exact: this.fallbackCameraId } });
                    }

                    let lastError = null;

                    for (const cameraConfig of startAttempts) {
                        try {
                            await this.scanner.start(
                                cameraConfig,
                                config,
                                (decodedText) => this.handleQrDecoded(decodedText),
                                () => {}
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
                    this.scannerStatus = 'Back camera active. Point the QR code inside the frame.';
                },

                async stopQrScanner() {
                    if (this.autoStartTimer) {
                        clearTimeout(this.autoStartTimer);
                        this.autoStartTimer = null;
                    }

                    if (!this.scanner || !this.scannerRunning) {
                        return;
                    }

                    await this.scanner.stop();
                    this.scannerRunning = false;
                    this.scannerStatus = 'Scanner paused.';
                },

                async toggleQrScanner() {
                    if (this.scannerLoading || !this.hasCamera) {
                        return;
                    }

                    if (this.scannerRunning) {
                        await this.stopQrScanner();
                        return;
                    }

                    await this.startQrScanner();
                },

                async switchCamera() {
                    if (this.scannerLoading || !this.selectedCameraId) {
                        return;
                    }

                    try {
                        this.scannerLoading = true;

                        if (this.scannerRunning) {
                            await this.stopQrScanner();
                        }

                        await this.startQrScanner();
                    } catch (error) {
                        this.scannerError = this.describeScannerError(error);
                    } finally {
                        this.scannerLoading = false;
                    }
                },

                scannerPlaceholderVisible() {
                    return !this.scannerRunning || this.scannerLoading || this.scannerError !== '';
                },
            };
        };
    </script>
@endassets

@php
    $tablePollingIntervalSeconds = \App\Support\SystemSettings::integer('app.table_polling_interval_seconds', 10, 1);
    $displayTimezone = \App\Support\SystemSettings::string('app.display_timezone', 'Asia/Manila');
    $timezoneLabel = match ($displayTimezone) {
        'Asia/Manila', 'Asia/Singapore' => 'Philippine Standard Time',
        default => $displayTimezone,
    };
    $recentPaginator = $this->recentActions;
    $currentRows = collect($recentPaginator->items());
    $timeInCount = $currentRows->where('action', 'TIME IN')->count();
    $timeOutCount = $currentRows->where('action', 'TIME OUT')->count();
    $currentPage = (int) $recentPaginator->currentPage();
    $lastPage = max((int) $recentPaginator->lastPage(), 1);
    $terminalActor = auth()->user();
    $hasGlobalTerminalScope = $terminalActor->hasAnyRole(['superadmin', 'admin'])
        || $terminalActor->can('attendance.logs.view.all');
    $isDepartmentScopedRecorder = ! $hasGlobalTerminalScope
        && ($terminalActor->hasRole('department_head')
            || $terminalActor->can('attendance.logs.view.department')
            || $terminalActor->can('attendance.terminal.use'));
    $departmentScopeMissing = $isDepartmentScopedRecorder && $terminalActor->department_id === null;
@endphp

<div
    x-data="attendanceTerminalState()"
    x-init="init()"
    x-on:terminal-focus.window="$nextTick(() => $refs.userCodeInput?.focus())"
    @if ($terminalActor->hasRole('department_head')) data-mobile-flat="true" @endif
    @class([
        'attendance-terminal-page min-h-screen bg-[var(--terminal-background)] text-[var(--terminal-text)]',
        '-mx-4 sm:mx-0' => $terminalActor->hasRole('department_head'),
    ])
>
    <div class="mx-auto w-full max-w-[1440px] space-y-3 px-4 pb-24 pt-2 sm:px-5 lg:space-y-5 lg:px-6 lg:py-6">
        <header
            class="hidden flex-wrap items-center justify-between gap-4 rounded-[18px] border bg-[var(--terminal-card)] px-6 py-5 lg:flex"
            style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-card);"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-[var(--terminal-text)]">Attendance Terminal</h1>
                <div class="mt-1 flex flex-wrap items-center gap-2 text-[13px] text-[var(--terminal-muted)]">
                    <a href="{{ route('dashboard') }}" class="font-semibold text-[var(--terminal-primary)] hover:text-[var(--terminal-primary-hover)]">Dashboard</a>
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                    <span class="font-medium">Attendance Terminal</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="grc-tag inline-flex h-[34px] items-center gap-2 rounded-full border px-3.5 text-[13px] font-semibold" style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);">
                    <span
                        class="size-2 rounded-full"
                        x-bind:class="scannerLoading ? 'animate-pulse bg-amber-400' : (scannerRunning ? 'animate-pulse bg-emerald-500' : (scannerError ? 'bg-rose-500' : 'bg-zinc-400'))"
                    ></span>
                    <span x-text="scannerLoading ? 'Starting scanner' : (scannerRunning ? 'Scanner active' : (scannerError ? 'Manual entry available' : (hasCamera ? 'Scanner paused' : 'Manual entry only'))) "></span>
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

            <div class="rounded-xl border px-4 py-3 text-sm font-semibold {{ $messageClasses }}">
                {{ $message }}
            </div>
        @endif

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
            <article
                class="bg-transparent p-0 lg:rounded-[18px] lg:border lg:bg-[var(--terminal-card)] lg:p-6 lg:shadow-[var(--terminal-shadow-main)]"
                style="border-color: var(--terminal-border);"
            >
                <h2 class="hidden text-[28px] font-bold leading-tight text-[var(--terminal-text)] lg:block md:text-[30px]">Scan Student ID</h2>
                <p class="mt-1 hidden text-sm text-[var(--terminal-muted)] lg:block">Scan the ID QR code or type the ID below. Students with an active Community Service assignment are recorded under CS automatically.</p>

                @if ($isDepartmentScopedRecorder)
                    @if ($departmentScopeMissing)
                        <div role="alert" class="mt-3 rounded-xl border border-rose-300/70 bg-rose-500/10 px-3 py-2 text-sm font-medium text-rose-700 dark:text-rose-300">
                            Your account has no department assignment. Attendance scans are disabled until an administrator assigns your department.
                        </div>
                    @else
                        <div role="status" class="mt-3 hidden rounded-xl border px-3 py-2 text-sm font-medium lg:block" style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);">
                            Department scope: <strong>{{ $terminalActor->department?->name }}</strong>. Scans from other departments will be blocked.
                        </div>
                    @endif
                @endif

                <div class="flex flex-col-reverse lg:flex-col">
                <div class="mt-3 flex flex-row items-end gap-2 lg:mt-6 lg:flex-row lg:items-end lg:justify-between lg:gap-3">
                    <div class="hidden w-full lg:block lg:max-w-[320px]">
                        <label for="terminal-camera-select" class="mb-2 block text-[13px] font-semibold text-[var(--terminal-text)]">Camera Source</label>
                        <select
                            id="terminal-camera-select"
                            x-model="selectedCameraId"
                            x-on:change="switchCamera()"
                            x-bind:disabled="scannerLoading || cameras.length === 0"
                            @disabled($departmentScopeMissing)
                            class="h-[42px] w-full rounded-[10px] border px-3 text-sm font-semibold text-[var(--terminal-text)] focus:border-[var(--terminal-primary)] focus:ring-2 focus:ring-[var(--terminal-primary)]/25 disabled:cursor-not-allowed disabled:opacity-60"
                            style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);"
                        >
                            <template x-for="(camera, index) in cameras" :key="camera.id">
                                <option :value="camera.id" x-text="formatCameraName(camera, index)"></option>
                            </template>
                        </select>
                    </div>

                    <button
                        type="button"
                        x-on:click="toggleQrScanner()"
                        x-bind:disabled="scannerLoading || !hasCamera"
                        @disabled($departmentScopeMissing)
                        class="inline-flex h-[40px] flex-1 items-center justify-center gap-2 rounded-[10px] px-4 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-60 lg:h-[42px] lg:w-auto lg:flex-none"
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

                <div class="mt-2 lg:mt-5">
                    <div class="mb-2 text-center text-xs font-medium text-[var(--terminal-muted)] lg:hidden">Camera scanner</div>
                    <div
                        class="relative mx-auto aspect-square w-full overflow-hidden rounded-2xl border-2 border-dashed border-[#AB0A0A] sm:max-w-[340px] lg:max-w-[420px] lg:border lg:border-solid lg:border-[var(--terminal-border)]"
                        style="background-color: var(--terminal-surface);"
                    >
                        <div id="attendance-qr-reader" wire:ignore class="h-full w-full"></div>

                        <div class="terminal-scanner-guide terminal-scanner-guide-top-left hidden lg:block"></div>
                        <div class="terminal-scanner-guide terminal-scanner-guide-top-right hidden lg:block"></div>
                        <div class="terminal-scanner-guide terminal-scanner-guide-bottom-left hidden lg:block"></div>
                        <div class="terminal-scanner-guide terminal-scanner-guide-bottom-right hidden lg:block"></div>

                        <div
                            x-show="scannerPlaceholderVisible()"
                            x-transition.opacity.duration.120ms
                            class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center bg-[var(--terminal-surface)]/75 px-4 text-center"
                        >
                            <flux:icon name="qr-code" class="mb-2 size-10 text-zinc-500 lg:hidden" />
                            <svg class="mb-2 hidden size-9 text-slate-400 lg:block dark:text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5h15m-13.5 0v9m12-9v9m-10.5 0h7.5M9 10.5h6M9 13.5h6M9 16.5h6M7.5 19.5h9a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 16.5 4.5h-9A2.25 2.25 0 0 0 5.25 6.75v10.5A2.25 2.25 0 0 0 7.5 19.5Z" />
                            </svg>
                            <p class="text-xs font-medium text-[var(--terminal-muted)] lg:hidden">Align scholar QR code</p>
                            <p class="hidden text-sm font-semibold text-[var(--terminal-text)] lg:block">Camera preview will appear here</p>
                            <p class="mt-1 hidden text-[13px] text-[var(--terminal-muted)] lg:block">Align the QR code or ID within the frame</p>
                        </div>
                    </div>
                </div>
                </div>

                <div
                    x-show="scannerError"
                    x-transition.opacity.duration.120ms
                    class="mt-3 flex items-center gap-2 rounded-[10px] border px-3 py-2 text-[13px] font-medium"
                    style="background-color: var(--terminal-warning-bg); border-color: var(--terminal-warning-border); color: var(--terminal-warning-text);"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11.5a.75.75 0 0 0-1.5 0v4a.75.75 0 0 0 1.5 0v-4Zm-.75 8.25a.875.875 0 1 0 0-1.75.875.875 0 0 0 0 1.75Z" clip-rule="evenodd" />
                    </svg>
                    <span x-text="scannerError"></span>
                </div>

                <p
                    x-show="!scannerError && scannerStatus"
                    class="mt-3 text-[13px] font-medium text-[var(--terminal-muted)]"
                    x-text="scannerStatus"
                ></p>

                <div class="mt-5">
                    <p class="text-sm font-semibold text-[var(--terminal-text)]">Or enter Student ID manually</p>
                    <form wire:submit.prevent="processEntry" class="mt-2 flex flex-col gap-2 sm:flex-row">
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-3 inline-flex items-center text-[var(--terminal-muted)]">
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 2.75a3.75 3.75 0 1 0 0 7.5 3.75 3.75 0 0 0 0-7.5Zm-5.5 12A3.75 3.75 0 0 1 8.25 11h3.5a3.75 3.75 0 0 1 3.75 3.75V16a.75.75 0 0 1-1.5 0v-1.25a2.25 2.25 0 0 0-2.25-2.25h-3.5A2.25 2.25 0 0 0 6 14.75V16a.75.75 0 0 1-1.5 0v-1.25Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <input
                                id="user_code"
                                x-ref="userCodeInput"
                                type="text"
                                wire:model.defer="userCode"
                                autocomplete="off"
                                required
                                maxlength="100"
                                placeholder="Enter student ID"
                                @disabled($departmentScopeMissing)
                                class="h-11 w-full rounded-[10px] border pl-10 pr-3 text-sm font-medium text-[var(--terminal-text)] placeholder:text-slate-400 focus:border-[var(--terminal-primary)] focus:ring-2 focus:ring-[var(--terminal-primary)]/25"
                                style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);"
                            >
                        </div>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="processEntry"
                            @disabled($departmentScopeMissing)
                            class="inline-flex h-11 w-full min-w-[92px] items-center justify-center gap-2 rounded-[10px] px-4 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                            style="background-color: var(--terminal-primary);"
                            onmouseover="this.style.backgroundColor='var(--terminal-primary-hover)'"
                            onmouseout="this.style.backgroundColor='var(--terminal-primary)'"
                        >
                            <span wire:loading wire:target="processEntry" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span>
                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M9.5 3a6.5 6.5 0 1 0 4.163 11.493l2.922 2.922a.75.75 0 1 0 1.06-1.06l-2.921-2.922A6.5 6.5 0 0 0 9.5 3Zm-5 6.5a5 5 0 1 1 10 0 5 5 0 0 1-10 0Z" clip-rule="evenodd" />
                            </svg>
                            Submit ID
                        </button>
                    </form>
                    <p class="mt-2 text-xs text-[var(--terminal-muted)]">QR camera auto-scans when aligned in the frame. 1st scan records TIME IN, 2nd scan records TIME OUT. Duplicate scans are blocked for 3 seconds.</p>
                </div>
            </article>

            <aside class="flex flex-col gap-3 lg:gap-4">
                <article class="{{ $lookup ? '' : 'hidden lg:block ' }}terminal-flat-mobile rounded-2xl border bg-[var(--terminal-card)] p-4 lg:p-5" style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-card);">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[15px] font-bold text-[var(--terminal-text)]">Latest Student Scan</p>
                        <button
                            type="button"
                            wire:click="$refresh"
                            class="inline-flex h-7 w-7 items-center justify-center rounded-md text-[var(--terminal-primary)] transition hover:bg-[var(--terminal-primary)]/10"
                            aria-label="Refresh latest scan"
                        >
                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M15.312 4.688a.75.75 0 0 0-1.06 1.06A5.5 5.5 0 1 1 10 4.5c1.1 0 2.12.324 2.974.883H11.5a.75.75 0 0 0 0 1.5h3.75A.75.75 0 0 0 16 6.133v-3.75a.75.75 0 0 0-1.5 0v2.305a7 7 0 1 0 1.812 8.687.75.75 0 0 0-1.368-.612 5.5 5.5 0 1 1 .368-8.075Z" />
                            </svg>
                        </button>
                    </div>

                    @if ($lookup)
                        <div class="mt-4 rounded-xl border border-dashed p-3" style="border-color: var(--terminal-border);">
                            <div class="flex items-center gap-3">
                                <div class="flex size-[42px] items-center justify-center rounded-full bg-[var(--terminal-primary)]/15 text-sm font-bold text-[var(--terminal-primary)]">
                                    {{
                                        collect(explode(' ', $lookup['name']))
                                            ->filter()
                                            ->take(2)
                                            ->map(fn (string $word): string => strtoupper(substr($word, 0, 1)))
                                            ->join('')
                                    }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[15px] font-bold text-[var(--terminal-text)]">{{ $lookup['name'] }}</p>
                                    <p class="text-[13px] text-[var(--terminal-muted)]">{{ $lookup['user_code'] }}</p>
                                </div>
                                @php
                                    $latestActionBadgeClasses = $lookup['action'] === 'TIME OUT'
                                        ? 'text-rose-700 bg-rose-100 dark:bg-rose-900/40 dark:text-rose-300'
                                        : 'text-emerald-700 bg-emerald-100 dark:bg-emerald-900/40 dark:text-emerald-300';
                                @endphp
                                <span class="grc-tag inline-flex items-center gap-1 rounded px-2 py-1 text-[11px] font-semibold leading-none {{ $latestActionBadgeClasses }}">
                                    @if ($lookup['action'] === 'TIME OUT')
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                    @else
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                    @endif
                                    {{ $lookup['action'] }}
                                </span>
                            </div>
                            <p class="mt-3 text-[13px] text-[var(--terminal-muted)]">Last activity: {{ $lookup['log_date'] }} at {{ $lookup['action'] === 'TIME OUT' ? $lookup['time_out'] : $lookup['time_in'] }}</p>
                            <p class="mt-1 text-[13px] font-semibold text-[var(--terminal-primary)]">Mode: {{ $lookup['mode'] }}</p>
                            @if ($lookup['mode'] === 'Community Service')
                                <p class="mt-1 text-[13px] text-[var(--terminal-muted)]">
                                    @if ((float) ($lookup['rendered_hours'] ?? 0) > 0)
                                        Rendered this session: {{ number_format((float) $lookup['rendered_hours'], 2) }} hr(s) ·
                                    @endif
                                    Remaining: {{ number_format((float) ($lookup['remaining_hours'] ?? 0), 2) }} hr(s)
                                </p>
                            @endif
                        </div>
                    @else
                        <div class="mt-3 flex h-[92px] items-center justify-center rounded-xl border border-dashed px-4 text-center text-[13px] text-[var(--terminal-muted)]" style="border-color: var(--terminal-border);">
                            <p>No student scanned yet.<br>Scan or enter a student ID to view the latest activity.</p>
                        </div>
                    @endif
                </article>

                <article class="hidden rounded-2xl border bg-[var(--terminal-card)] p-5 lg:block" style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-card);">
                    <p class="text-[15px] font-bold text-[var(--terminal-text)]">Live Clock</p>
                    <p class="mt-4 text-[28px] font-extrabold leading-none tracking-[-0.02em] text-[var(--terminal-text)]" x-text="formatClockTime()"></p>
                    <p class="mt-2 text-[13px] text-[var(--terminal-muted)]" x-text="formatClockDate()"></p>
                    <span class="grc-tag mt-3 inline-flex h-[26px] items-center rounded-lg px-2.5 text-xs font-semibold" style="background-color: var(--terminal-clock-pill-bg); color: var(--terminal-clock-pill-text);">
                        {{ $timezoneLabel }}
                    </span>
                </article>

                {{-- Mobile compact 3-number summary card --}}
                <div class="terminal-summary-card-mobile grid grid-cols-3 text-center lg:hidden">
                    <div class="px-2">
                        <div class="text-[11px] text-[var(--terminal-muted)]">In</div>
                        <div class="mt-0.5 text-base font-bold tabular-nums" style="color: var(--terminal-success);">{{ $timeInCount }}</div>
                    </div>
                    <div class="px-2">
                        <div class="text-[11px] text-[var(--terminal-muted)]">Out</div>
                        <div class="mt-0.5 text-base font-bold tabular-nums" style="color: var(--terminal-danger);">{{ $timeOutCount }}</div>
                    </div>
                    <div class="px-2">
                        <div class="text-[11px] text-[var(--terminal-muted)]">Total</div>
                        <div class="mt-0.5 text-base font-bold tabular-nums text-[var(--terminal-text)]">{{ $timeInCount + $timeOutCount }}</div>
                    </div>
                </div>

                <article class="hidden rounded-2xl border bg-[var(--terminal-card)] p-5 lg:block" style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-card);">
                    <p class="text-[15px] font-bold text-[var(--terminal-text)]">Session Summary</p>
                    <dl class="mt-3 space-y-1">
                        <div class="flex items-center justify-between border-b py-2" style="border-color: var(--terminal-border);">
                            <dt class="text-sm text-[var(--terminal-text)]">Time In</dt>
                            <dd class="text-2xl font-extrabold" style="color: var(--terminal-success);">{{ $timeInCount }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-b py-2" style="border-color: var(--terminal-border);">
                            <dt class="text-sm text-[var(--terminal-text)]">Time Out</dt>
                            <dd class="text-2xl font-extrabold" style="color: var(--terminal-danger);">{{ $timeOutCount }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2">
                            <dt class="text-sm text-[var(--terminal-text)]">Total Scans</dt>
                            <dd class="text-2xl font-extrabold text-[var(--terminal-text)]">{{ $timeInCount + $timeOutCount }}</dd>
                        </div>
                    </dl>
                </article>
            </aside>
        </section>

        <section
            wire:poll.{{ $tablePollingIntervalSeconds }}s="$refresh"
            class="terminal-recent-mobile rounded-2xl border bg-[var(--terminal-card)] p-4 lg:rounded-[18px] lg:p-5"
            style="border-color: var(--terminal-border); box-shadow: var(--terminal-shadow-card);"
        >
            <div class="mb-2.5 flex items-center justify-between gap-3 lg:mb-4">
                <h3 class="text-[13px] font-medium text-[var(--terminal-text)] lg:text-[20px] lg:font-bold">
                    <span class="lg:hidden">Recent scans</span>
                    <span class="hidden lg:inline">Recent Terminal Activity</span>
                </h3>
                <a href="{{ route('attendance-logs') }}" wire:navigate class="text-[11px] font-medium text-[#AB0A0A] lg:hidden dark:text-red-400">View logs &rsaquo;</a>
                <div class="hidden items-center gap-2 text-[13px] text-[var(--terminal-muted)] lg:flex">
                    <span>Show</span>
                    <x-filter-dropdown
                        model="perPage"
                        :options="[
                            '5' => '5',
                            '10' => '10',
                            '25' => '25',
                            '50' => '50',
                            'all' => 'All',
                        ]"
                        :value="$perPage"
                        container-class="w-[88px]"
                        placeholder="10"
                    />
                    <span>entries</span>
                </div>
            </div>

            {{-- Mobile compact 3-column table (Option A) --}}
            <div class="terminal-mobile-table-wrap border-y" style="border-color: var(--terminal-border);">
                <table class="w-full table-fixed border-collapse text-xs">
                    <thead style="background-color: var(--terminal-table-head);">
                        <tr class="text-left text-[11px] text-[var(--terminal-muted)]">
                            <th style="width: 48%; padding: 8px 6px; font-weight: 500;">Scholar</th>
                            <th style="width: 24%; padding: 8px 4px; font-weight: 500;">Action</th>
                            <th style="width: 28%; padding: 8px 6px; font-weight: 500; text-align: right;">Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($currentRows as $index => $action)
                            @php
                                $isMobileOut = ($action['action'] ?? '') === 'TIME OUT';
                                $mobileBadgeClasses = $isMobileOut
                                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300'
                                    : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300';
                            @endphp
                            <tr
                                wire:key="mobile-terminal-row-{{ $index }}-{{ $action['user_code'] }}-{{ $action['updated_at'] }}"
                                @if (! $loop->last) style="border-bottom: 1px solid var(--terminal-border);" @endif
                            >
                                <td style="padding: 9px 6px; overflow: hidden;">
                                    <div class="truncate font-medium text-[var(--terminal-text)]">{{ $action['name'] }}</div>
                                    <div class="truncate text-[11px] text-[var(--terminal-muted)]">{{ $action['user_code'] }}</div>
                                </td>
                                <td style="padding: 9px 4px;">
                                    <span class="inline-block whitespace-nowrap rounded px-1.5 py-0.5 text-[11px] font-medium {{ $mobileBadgeClasses }}" style="border-radius: 4px; padding: 2px 6px;">
                                        {{ $isMobileOut ? 'Out' : 'In' }}
                                    </span>
                                </td>
                                <td style="padding: 9px 6px; text-align: right; font-size: 11px; white-space: nowrap;" class="tabular-nums text-[var(--terminal-muted)]">
                                    {{ $isMobileOut ? $action['time_out'] : $action['time_in'] }}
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

            <div class="terminal-desktop-table-wrap terminal-table-wrap overflow-x-auto rounded-xl border" data-responsive-table="scroll" style="border-color: var(--terminal-border);">
                <table class="terminal-activity-table min-w-[1110px] w-full border-separate border-spacing-0 text-[13px]">
                    <thead style="background-color: var(--terminal-table-head);">
                        <tr>
                            <th class="h-11 w-[130px] px-3 text-left text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--terminal-muted)]">Student ID</th>
                            <th class="h-11 w-[170px] px-3 text-left text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--terminal-muted)]">Name</th>
                            <th class="h-11 w-[110px] px-3 text-left text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--terminal-muted)]">Action</th>
                            <th class="h-11 w-[160px] px-3 text-left text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--terminal-muted)]">Department</th>
                            <th class="h-11 w-[120px] px-3 text-left text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--terminal-muted)]">Date</th>
                            <th class="h-11 w-[130px] px-3 text-left text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--terminal-muted)]">Time In</th>
                            <th class="h-11 w-[130px] px-3 text-left text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--terminal-muted)]">Time Out</th>
                            <th class="h-11 w-[160px] px-3 text-left text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--terminal-muted)]">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody style="background-color: var(--terminal-card);">
                        @forelse ($currentRows as $index => $action)
                            <tr wire:key="terminal-action-{{ $index }}-{{ $action['user_code'] }}-{{ $action['updated_at'] }}">
                                <td class="h-11 whitespace-nowrap border-b px-3 text-sm" style="border-color: var(--terminal-border);">{{ $action['user_code'] }}</td>
                                <td class="h-11 whitespace-nowrap border-b px-3 text-sm" style="border-color: var(--terminal-border);">{{ $action['name'] }}</td>
                                <td class="h-11 whitespace-nowrap border-b px-3 text-sm" style="border-color: var(--terminal-border);">
                                    @php
                                        $actionBadgeClasses = $action['action'] === 'TIME OUT'
                                            ? 'text-rose-700 bg-rose-100 dark:bg-rose-900/40 dark:text-rose-300'
                                            : 'text-emerald-700 bg-emerald-100 dark:bg-emerald-900/40 dark:text-emerald-300';
                                    @endphp
                                    <span class="grc-tag inline-flex items-center gap-1 rounded px-2 py-1 text-[11px] font-semibold leading-none {{ $actionBadgeClasses }}">
                                        @if ($action['action'] === 'TIME OUT')
                                            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                            </svg>
                                        @else
                                            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                            </svg>
                                        @endif
                                        {{ $action['action'] }}
                                    </span>
                                </td>
                                <td class="h-11 whitespace-nowrap border-b px-3 text-sm" style="border-color: var(--terminal-border);">{{ $action['department'] }}</td>
                                <td class="h-11 whitespace-nowrap border-b px-3 text-sm" style="border-color: var(--terminal-border);">{{ $action['log_date'] }}</td>
                                <td class="h-11 whitespace-nowrap border-b px-3 text-sm" style="border-color: var(--terminal-border);">{{ $action['time_in'] }}</td>
                                <td class="h-11 whitespace-nowrap border-b px-3 text-sm" style="border-color: var(--terminal-border);">{{ $action['time_out'] }}</td>
                                <td class="h-11 whitespace-nowrap border-b px-3 text-sm" style="border-color: var(--terminal-border);">{{ $action['recorded_by'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-0">
                                    <x-attendance-empty-state
                                        icon="clipboard-document-list"
                                        title="No student attendance scans yet."
                                        description="Scanned attendance activity will appear here."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile compact pagination (Option A) --}}
            <div class="terminal-mobile-pagination items-center justify-between text-[11px] text-[var(--terminal-muted)]" style="margin-top: 10px;">
                <span>
                    @if ($recentPaginator->total() > 0)
                        Showing {{ $recentPaginator->firstItem() }}–{{ $recentPaginator->lastItem() }} of {{ $recentPaginator->total() }}
                    @else
                        Showing 0 of 0
                    @endif
                </span>
                <div class="flex items-center" style="gap: 4px;">
                    <button
                        type="button"
                        wire:click="previousPage"
                        wire:loading.attr="disabled"
                        wire:target="previousPage"
                        @disabled($recentPaginator->onFirstPage())
                        class="inline-flex items-center justify-center border text-xs transition disabled:opacity-45"
                        style="width: 24px; height: 24px; border-radius: 6px; border-color: var(--terminal-border); color: var(--terminal-muted);"
                        aria-label="Previous page"
                    >&lsaquo;</button>
                    <button
                        type="button"
                        wire:click="gotoPage({{ $currentPage }})"
                        wire:loading.attr="disabled"
                        wire:target="gotoPage"
                        class="inline-flex items-center justify-center text-[11px] font-medium text-white"
                        style="width: 24px; height: 24px; border-radius: 6px; background-color: var(--terminal-primary);"
                        aria-label="Current page"
                    >{{ $currentPage }}</button>
                    <button
                        type="button"
                        wire:click="nextPage"
                        wire:loading.attr="disabled"
                        wire:target="nextPage"
                        @disabled(! $recentPaginator->hasMorePages())
                        class="inline-flex items-center justify-center border text-xs transition disabled:opacity-45"
                        style="width: 24px; height: 24px; border-radius: 6px; border-color: var(--terminal-border); color: var(--terminal-muted);"
                        aria-label="Next page"
                    >&rsaquo;</button>
                </div>
            </div>

            <div class="terminal-desktop-pagination mt-4 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[13px] text-[var(--terminal-muted)]">
                    Showing {{ $recentPaginator->firstItem() ?? 0 }} to {{ $recentPaginator->lastItem() ?? 0 }} of {{ $recentPaginator->total() }} entries
                </p>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        wire:click="previousPage"
                        wire:loading.attr="disabled"
                        wire:target="previousPage"
                        @disabled($recentPaginator->onFirstPage())
                        class="inline-flex h-[34px] w-[34px] items-center justify-center rounded-lg border text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-45"
                        style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);"
                        aria-label="Previous page"
                    >
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M11.78 4.22a.75.75 0 0 1 0 1.06L7.06 10l4.72 4.72a.75.75 0 1 1-1.06 1.06l-5.25-5.25a.75.75 0 0 1 0-1.06l5.25-5.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        wire:click="gotoPage({{ $currentPage }})"
                        wire:loading.attr="disabled"
                        wire:target="gotoPage"
                        class="inline-flex h-[34px] min-w-[34px] items-center justify-center rounded-lg px-2 text-sm font-semibold text-white"
                        style="background-color: var(--terminal-primary);"
                        aria-label="Current page"
                    >
                        {{ $currentPage }}
                    </button>

                    <button
                        type="button"
                        wire:click="nextPage"
                        wire:loading.attr="disabled"
                        wire:target="nextPage"
                        @disabled(! $recentPaginator->hasMorePages())
                        class="inline-flex h-[34px] w-[34px] items-center justify-center rounded-lg border text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-45"
                        style="border-color: var(--terminal-border); background-color: var(--terminal-card-secondary);"
                        aria-label="Next page"
                    >
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M8.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 0 1-1.06-1.06L12.94 10 8.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <p class="ml-1 text-xs text-[var(--terminal-muted)]">/ {{ $lastPage }}</p>
                </div>
            </div>
        </section>
    </div>
</div>
