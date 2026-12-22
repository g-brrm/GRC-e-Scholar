<div class="admin-page min-w-0 space-y-5" x-data="voucherScanCamera()" x-init="init()" x-on:livewire:navigating.window="stop()">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-zinc-400">
                <span>Scholarship</span>
                <flux:icon.chevron-right class="size-4" />
                <span class="text-zinc-900 dark:text-zinc-100">Scan &amp; Redeem Vouchers</span>
            </div>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Scan &amp; Redeem Vouchers</h1>
            <p class="mt-1 max-w-2xl text-sm text-zinc-500 dark:text-zinc-400">Scan the student’s QR, type a code, or search by scholar name, user code, or voucher reference. Review the details before redemption.</p>
        </div>
    </header>

    <div class="grid min-w-0 gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.8fr)]">
        <section class="admin-card admin-card-pad min-w-0 space-y-4" aria-labelledby="voucher-scan-heading">
            <div>
                <h2 id="voucher-scan-heading" class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Find a voucher</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Manual or scanner input works in the search field below. Camera scanning is optional.</p>
            </div>

            <form wire:submit="lookupVoucher" class="space-y-3">
                <label for="voucher-search-input" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Voucher code, reference, student name, or user code</label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input
                        id="voucher-search-input"
                        type="search"
                        wire:model="searchInput"
                        autocomplete="off"
                        class="min-h-11 min-w-0 flex-1 rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/30 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        placeholder="Scan or enter a code / reference"
                    >
                    <flux:button type="submit" variant="primary" icon="magnifying-glass" wire:loading.attr="disabled" wire:target="lookupVoucher,scanVoucher">
                        <span wire:loading.remove wire:target="lookupVoucher,scanVoucher">Search</span>
                        <span wire:loading wire:target="lookupVoucher,scanVoucher">Searching…</span>
                    </flux:button>
                </div>
                @error('searchInput') <flux:error name="searchInput" /> @enderror
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <label for="voucher-camera-select" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Camera</label>
                <select
                    id="voucher-camera-select"
                    x-model="selectedCameraId"
                    x-bind:disabled="cameraLoading || cameras.length === 0"
                    class="min-h-9 min-w-0 flex-1 rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 sm:max-w-xs"
                >
                    <option value="">Select camera</option>
                    <template x-for="(camera, index) in cameras" :key="camera.id">
                        <option :value="camera.id" x-text="camera.label || `Camera ${index + 1}`"></option>
                    </template>
                </select>
                <flux:button type="button" size="sm" variant="filled" x-on:click="toggle()" x-bind:disabled="cameraLoading || cameras.length === 0">
                    <span x-text="cameraLoading ? 'Starting…' : (scannerRunning ? 'Stop camera' : 'Start camera')"></span>
                </flux:button>
            </div>

            <p class="text-xs text-zinc-500 dark:text-zinc-400" role="status" x-text="cameraMessage || 'Camera is optional. Manual and scanner input are available.'"></p>
            <p class="text-xs text-rose-600 dark:text-rose-300" role="alert" x-show="cameraError" x-text="cameraError"></p>

            <div class="mx-auto w-full max-w-md rounded-xl border border-zinc-200 bg-zinc-950 p-2 dark:border-zinc-700">
                <div id="voucher-qr-reader" data-voucher-qr-reader class="aspect-square overflow-hidden rounded-lg" aria-label="Voucher QR camera scanner"></div>
            </div>

            @if ($feedback !== '')
                @php
                    $feedbackClasses = match ($feedbackType) {
                        'success' => 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-200',
                        'danger' => 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-200',
                        'warning' => 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200',
                        default => 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200',
                    };
                @endphp
                <p role="status" aria-live="polite" class="rounded-lg border px-3 py-2 text-sm {{ $feedbackClasses }}">{{ $feedback }}</p>
            @endif
        </section>

        <section class="admin-card min-w-0 overflow-hidden" aria-labelledby="voucher-results-heading">
            <div class="border-b border-zinc-200 px-4 py-3 dark:border-zinc-800 sm:px-5">
                <h2 id="voucher-results-heading" class="font-semibold text-zinc-900 dark:text-zinc-100">Matching vouchers</h2>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ count($matches) }} result(s)</p>
            </div>

            @if ($matches !== [])
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($matches as $match)
                        <li wire:key="voucher-match-{{ $match['id'] }}">
                            <button
                                type="button"
                                wire:click="selectVoucher({{ $match['id'] }})"
                                wire:loading.attr="disabled"
                                wire:target="selectVoucher"
                                class="flex min-h-16 w-full items-start justify-between gap-3 px-4 py-3 text-left hover:bg-zinc-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500 dark:hover:bg-zinc-900 sm:px-5"
                            >
                                <span class="min-w-0">
                                    <span class="block truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $match['student_name'] }}</span>
                                    <span class="mt-1 block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $match['user_code'] }} · Ref {{ $match['reference'] }} · {{ $match['term'] }}</span>
                                </span>
                                <span class="shrink-0 rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ str($match['status'])->replace('_', ' ')->title() }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="p-4 sm:p-5">
                    <x-attendance-empty-state icon="ticket" title="No voucher selected." description="Scan a QR or search by code, reference, scholar name, or user code." />
                </div>
            @endif
        </section>
    </div>

    @if ($selectedVoucher !== [])
        @php
            $selectedStatusColor = match ($selectedVoucher['status']) {
                'issued' => 'emerald',
                'redeemed' => 'sky',
                'expired', 'void' => 'rose',
                default => 'zinc',
            };
        @endphp
        <section class="admin-card admin-card-pad space-y-4" aria-labelledby="selected-voucher-heading" aria-live="polite">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="selected-voucher-heading" class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Voucher details</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Review the scholar and term before confirming redemption.</p>
                </div>
                <flux:badge color="{{ $selectedStatusColor }}" size="sm">{{ str($selectedVoucher['status'])->replace('_', ' ')->title() }}</flux:badge>
            </div>

            <dl class="grid min-w-0 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="min-w-0"><dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Scholar</dt><dd class="mt-1 break-words font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedVoucher['student_name'] }}</dd></div>
                <div class="min-w-0"><dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">User code</dt><dd class="mt-1 break-all font-mono font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedVoucher['user_code'] }}</dd></div>
                <div class="min-w-0"><dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Academic term</dt><dd class="mt-1 break-words font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedVoucher['term'] }}</dd></div>
                <div class="min-w-0"><dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Voucher reference</dt><dd class="mt-1 font-mono font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedVoucher['reference'] }}</dd></div>
                <div class="min-w-0"><dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Issue</dt><dd class="mt-1 font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedVoucher['issue_number'] }}</dd></div>
                <div class="min-w-0"><dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Expires</dt><dd class="mt-1 font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedVoucher['expires_at'] ?? 'No expiry set' }}</dd></div>
                @if ($selectedVoucher['redeemed_at'])
                    <div class="min-w-0"><dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Redeemed</dt><dd class="mt-1 font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedVoucher['redeemed_at'] }}</dd></div>
                @endif
            </dl>

            @if ($selectedVoucher['status'] === 'issued')
                <flux:button type="button" variant="primary" icon="check-circle" wire:click="prepareRedemption" wire:loading.attr="disabled" wire:target="prepareRedemption,confirmRedemption">
                    Redeem voucher
                </flux:button>
            @endif
        </section>
    @endif

    <x-confirm-modal
        :show="$showRedeemModal"
        title="Redeem this voucher?"
        confirm-label="Confirm redemption"
        confirm-action="confirmRedemption"
        cancel-action="cancelRedemption"
        variant="primary"
    >
        Confirm redemption for <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedVoucher['student_name'] ?? 'this scholar' }}</strong>, user code <strong>{{ $selectedVoucher['user_code'] ?? '—' }}</strong>, for {{ $selectedVoucher['term'] ?? 'the selected term' }}?
        <div wire:loading wire:target="confirmRedemption" class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">Redeeming voucher…</div>
        <flux:error name="voucher" />
    </x-confirm-modal>
</div>

@once
    <script>
        window.voucherScanCamera = function () {
            return {
                scanner: null,
                cameras: [],
                selectedCameraId: '',
                cameraLoading: false,
                scannerRunning: false,
                cameraMessage: '',
                cameraError: '',
                scanLocked: false,
                lockTimer: null,

                async init() {
                    await this.loadCameras();
                    window.addEventListener('beforeunload', () => this.stop(), { once: true });
                },

                async ensureQrLibrary() {
                    if (window.Html5Qrcode) return;

                    if (!window.__attendanceQrLibraryPromise) {
                        window.__attendanceQrLibraryPromise = new Promise((resolve, reject) => {
                            const script = document.createElement('script');
                            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                            script.async = true;
                            script.onload = resolve;
                            script.onerror = () => reject(new Error('QR scanner library could not be loaded.'));
                            document.head.appendChild(script);
                        });
                    }

                    await window.__attendanceQrLibraryPromise;
                },

                async loadCameras() {
                    this.cameraLoading = true;
                    this.cameraError = '';

                    try {
                        await this.ensureQrLibrary();
                        this.cameras = await window.Html5Qrcode.getCameras();
                        this.selectedCameraId = this.cameras[0]?.id || '';
                        this.cameraMessage = this.cameras.length > 0
                            ? 'Camera ready. Manual and scanner input are also available.'
                            : 'No camera found. Use manual or scanner input.';
                    } catch (error) {
                        this.cameraError = error?.message || 'Camera unavailable. Use manual or scanner input.';
                        this.cameraMessage = 'Camera is optional.';
                    } finally {
                        this.cameraLoading = false;
                    }
                },

                async toggle() {
                    if (this.scannerRunning) {
                        await this.stop();
                        return;
                    }

                    await this.start();
                },

                async start() {
                    if (!this.selectedCameraId) return;

                    this.cameraLoading = true;
                    this.cameraError = '';

                    try {
                        this.scanner = new window.Html5Qrcode('voucher-qr-reader');
                        await this.scanner.start(
                            this.selectedCameraId,
                            { fps: 10, qrbox: { width: 220, height: 220 } },
                            async (decodedText) => {
                                if (this.scanLocked) return;
                                this.scanLocked = true;
                                this.lockTimer = setTimeout(() => this.scanLocked = false, 1500);
                                await this.$wire.scanVoucher(String(decodedText).trim());
                            },
                            () => {},
                        );
                        this.scannerRunning = true;
                        this.cameraMessage = 'Camera active. Align the student’s voucher QR inside the frame.';
                    } catch (error) {
                        this.cameraError = error?.message || 'Camera could not start. Use manual or scanner input.';
                        await this.stop();
                    } finally {
                        this.cameraLoading = false;
                    }
                },

                async stop() {
                    if (this.lockTimer) clearTimeout(this.lockTimer);
                    this.scanLocked = false;

                    if (this.scanner) {
                        try {
                            if (this.scannerRunning) await this.scanner.stop();
                            await this.scanner.clear();
                        } catch (error) {
                            this.cameraError = error?.message || 'Camera could not be stopped cleanly.';
                        }
                    }

                    this.scanner = null;
                    this.scannerRunning = false;
                },
            };
        };
    </script>
@endonce
