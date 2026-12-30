@if (config('pwa.install_enabled') && auth()->check())
    <style>
        .grc-pwa-update-banner {
            border-color: #bfdbfe;
        }
        .dark .grc-pwa-update-banner {
            border-color: rgba(30, 58, 138, 0.6);
        }
        .grc-pwa-update-btn {
            border: 0;
            border-radius: 0.5rem;
            background-color: #1d4ed8;
            color: #ffffff;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.25rem;
            cursor: pointer;
            transition: background-color 150ms ease;
        }
        .grc-pwa-update-btn:hover {
            background-color: #1e40af;
        }
        .grc-pwa-update-icon {
            display: flex;
            width: 3rem;
            height: 3rem;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            border-radius: 0.75rem;
            background-color: #dbeafe;
            color: #1d4ed8;
        }
        .dark .grc-pwa-update-icon {
            background-color: rgba(30, 58, 138, 0.4);
            color: #bfdbfe;
        }
        .grc-pwa-update-dialog {
            border-color: #fde68a;
        }
        .dark .grc-pwa-update-dialog {
            border-color: rgba(120, 53, 15, 0.7);
        }
    </style>

    <aside
        data-pwa-update-banner
        hidden
        class="grc-pwa-banner grc-pwa-update-banner"
        aria-label="GRC e-Scholar update"
    >
        <div class="flex gap-3">
            <div class="grc-pwa-update-icon" aria-hidden="true">
                <span class="text-xl font-bold">↻</span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-zinc-900 dark:text-zinc-100">Update GRC e-Scholar</p>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                    <span data-pwa-update-message>A newer version of GRC e-Scholar is available.</span>
                    <span class="font-medium">Version <span data-pwa-update-version>—</span></span> is ready.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" data-pwa-update-now class="grc-pwa-update-btn">
                        Update now
                    </button>
                    <button type="button" data-pwa-update-later class="grc-pwa-banner-secondary">
                        Later
                    </button>
                </div>
            </div>
        </div>
    </aside>

    <dialog
        data-pwa-update-dialog
        aria-labelledby="pwa-update-dialog-title"
        aria-describedby="pwa-update-dialog-description"
        class="grc-pwa-dialog grc-pwa-update-dialog"
    >
        <div class="p-5">
            <h2 id="pwa-update-dialog-title" class="text-lg font-semibold">Update required</h2>
            <p id="pwa-update-dialog-description" class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                This version of GRC e-Scholar is no longer supported. Save any work, then update to continue.
            </p>
            <p class="mt-3 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                Available version: <span data-pwa-update-version>—</span>
            </p>
            <button type="button" data-pwa-update-now class="grc-pwa-update-btn mt-5 w-full">
                Update and continue
            </button>
        </div>
    </dialog>
@endif
