@once
    <script>
        window.scholarshipAttendanceTerminalState = function () {
            return {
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
                    this.$nextTick(() => this.initializeCamera());

                    window.addEventListener('beforeunload', () => this.stopCamera(), { once: true });
                    document.addEventListener('livewire:navigating', () => this.stopCamera(), { once: true });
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
@endonce

<div
    x-data="scholarshipAttendanceTerminalState()"
    x-init="init()"
    class="min-h-screen bg-zinc-100 px-4 py-8 text-zinc-900 dark:bg-zinc-950 dark:text-white sm:px-6"
>
    <div class="mx-auto w-full max-w-4xl space-y-6">
        <header class="space-y-2">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 dark:text-zinc-400">Scholarship attendance</p>
            <h1 class="text-3xl font-bold tracking-tight">Session terminal</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Use the student’s existing QR code. This terminal never writes Gratis hours.</p>
        </header>

        @if ($message)
            <div class="rounded-xl border px-4 py-3 text-sm {{ $messageType === 'success' ? 'border-emerald-400/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'border-rose-400/40 bg-rose-500/10 text-rose-700 dark:text-rose-300' }}" role="status">
                {{ $message }}
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,24rem)]">
            <section class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                <div class="space-y-1">
                    <h2 class="text-lg font-semibold">Scan attendance QR</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Camera access requires HTTPS or localhost. Manual QR input remains available if camera access is unavailable.</p>
                </div>

                <label class="block text-sm font-medium">
                    Open session
                    <select id="scholarship-attendance-session" wire:model="sessionId" class="mt-2 block h-11 w-full min-w-0 rounded-lg border-zinc-300 bg-white px-3 text-base leading-6 dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="">Select a session</option>
                        @foreach ($sessions as $session)
                            <option value="{{ $session->id }}">{{ ucfirst($session->context) }} — {{ $session->title }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="space-y-3">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <label class="block text-sm font-medium sm:flex-1">
                            Camera
                            <select id="scholarship-attendance-camera" x-model="selectedCameraId" x-on:change="switchCamera()" x-bind:disabled="scannerLoading || cameras.length === 0" class="mt-2 block h-11 w-full min-w-0 rounded-lg border-zinc-300 bg-white px-3 text-base leading-6 disabled:cursor-not-allowed disabled:opacity-60 dark:border-zinc-700 dark:bg-zinc-950">
                                <template x-for="(camera, index) in cameras" :key="camera.id">
                                    <option :value="camera.id" x-text="camera.label || `Camera ${index + 1}`"></option>
                                </template>
                            </select>
                        </label>

                        <button type="button" x-on:click="toggleCamera()" x-bind:disabled="scannerLoading || cameras.length === 0" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-zinc-900 px-4 text-sm font-semibold text-white transition hover:bg-zinc-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200 sm:w-auto">
                            <span x-text="scannerRunning ? 'Pause camera' : 'Start camera scanner'"></span>
                        </button>
                    </div>

                    <div class="relative aspect-square overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-950">
                        <div id="scholarship-attendance-qr-reader" wire:ignore class="h-full w-full"></div>
                        <div x-show="!scannerRunning" class="pointer-events-none absolute inset-0 flex items-center justify-center bg-zinc-100/80 px-5 text-center text-sm text-zinc-500 dark:bg-zinc-950/80 dark:text-zinc-400">
                            Camera preview will appear here.
                        </div>
                    </div>

                    <p x-show="scannerStatus" x-text="scannerStatus" class="text-xs font-medium text-zinc-500 dark:text-zinc-400"></p>
                    <p x-show="scannerError" x-text="scannerError" class="rounded-lg border border-rose-400/40 bg-rose-500/10 px-3 py-2 text-xs font-medium text-rose-700 dark:text-rose-300" role="alert"></p>
                </div>
            </section>

            <section class="space-y-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                <div>
                    <h2 class="text-lg font-semibold">Manual Student ID input</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Enter the student ID when the camera is unavailable.</p>
                </div>

                <form wire:submit.prevent="scan" class="space-y-3">
                    <label for="scholarship-attendance-student-id" class="block text-sm font-medium">
                        Student ID
                        <input id="scholarship-attendance-student-id" wire:model="qrPayload" wire:keydown.enter="scan" type="text" inputmode="text" maxlength="100" placeholder="Enter student ID" autocomplete="off" spellcheck="false" autofocus class="mt-2 block h-11 w-full min-w-0 rounded-lg border-zinc-300 bg-white px-3 text-base leading-6 dark:border-zinc-700 dark:bg-zinc-950" />
                    </label>
                    @error('sessionId') <p class="text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p> @enderror
                    @error('qrPayload') <p class="text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p> @enderror
                    <button type="submit" wire:loading.attr="disabled" wire:target="scan" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-zinc-900 px-4 text-sm font-semibold text-white transition hover:bg-zinc-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                        <span wire:loading wire:target="scan" class="inline-flex"><flux:icon.loading class="size-4 animate-spin" /></span>
                        Record attendance
                    </button>
                </form>

                <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">Attendance is checked against the selected session, scanner assignment, active student account, term enrollment, and duplicate constraints. Caregroup and Fellowship records remain separate from Gratis.</p>
            </section>
        </div>
    </div>
</div>
