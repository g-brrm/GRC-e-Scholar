@if (config('pwa.install_enabled') && auth()->check())
    <style>
        .grc-pwa-banner {
            position: fixed;
            left: 0.75rem;
            right: 0.75rem;
            bottom: 0.75rem;
            z-index: 50;
            border-radius: 1rem;
            border: 1px solid #fecaca;
            background-color: #ffffff;
            color: #18181b;
            padding: 1rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        .grc-pwa-banner[hidden] {
            display: none !important;
        }
        .dark .grc-pwa-banner {
            border-color: rgba(127, 29, 29, 0.6);
            background-color: #18181b;
            color: #f4f4f5;
        }
        @media (max-width: 1023px) {
            .grc-pwa-banner {
                bottom: calc(4.75rem + env(safe-area-inset-bottom, 0px));
            }
        }
        @media (min-width: 640px) {
            .grc-pwa-banner {
                left: auto;
                right: 1rem;
                bottom: 1rem;
                width: 100%;
                max-width: 28rem;
            }
        }
        .grc-pwa-banner-primary {
            border: 0;
            border-radius: 0.5rem;
            background-color: #b91c1c;
            color: #ffffff;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.25rem;
            cursor: pointer;
            transition: background-color 150ms ease;
        }
        .grc-pwa-banner-primary:hover {
            background-color: #991b1b;
        }
        .grc-pwa-banner-secondary {
            border: 1px solid #d4d4d8;
            border-radius: 0.5rem;
            background-color: transparent;
            color: #3f3f46;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.25rem;
            cursor: pointer;
            transition: background-color 150ms ease;
        }
        .grc-pwa-banner-secondary:hover {
            background-color: #fafafa;
        }
        .dark .grc-pwa-banner-secondary {
            border-color: #52525b;
            color: #e4e4e7;
        }
        .dark .grc-pwa-banner-secondary:hover {
            background-color: #27272a;
        }
        .grc-pwa-dialog {
            width: calc(100% - 2rem);
            max-width: 28rem;
            border-radius: 1rem;
            border: 1px solid #e4e4e7;
            background-color: #ffffff;
            color: #18181b;
            padding: 0;
            margin: auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        .grc-pwa-dialog::backdrop {
            background-color: rgba(0, 0, 0, 0.5);
        }
        .dark .grc-pwa-dialog {
            border-color: #3f3f46;
            background-color: #18181b;
            color: #f4f4f5;
        }
        .grc-pwa-dialog-btn {
            width: 100%;
            border: 0;
            border-radius: 0.5rem;
            background-color: #b91c1c;
            color: #ffffff;
            padding: 0.625rem 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        .grc-pwa-dialog-btn:hover {
            background-color: #991b1b;
        }
    </style>

    <aside
        data-pwa-install-banner
        hidden
        class="grc-pwa-banner"
        aria-label="Install GRC e-Scholar"
    >
        <div class="flex gap-3">
            <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" class="size-12 shrink-0 rounded-xl">
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-zinc-900 dark:text-zinc-100">Install GRC e-Scholar</p>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                    Install it through this browser for faster access and an app-style window. Already installed elsewhere? You can keep using the system here.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" data-pwa-install class="grc-pwa-banner-primary">
                        Install in This Browser
                    </button>
                    <button type="button" data-pwa-snooze class="grc-pwa-banner-secondary">
                        Maybe Later
                    </button>
                </div>
            </div>
        </div>
    </aside>

    <dialog data-pwa-ios-dialog class="grc-pwa-dialog">
        <div class="p-5">
            <div class="flex items-start gap-3">
                <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" class="size-12 rounded-xl">
                <div>
                    <h2 class="text-lg font-semibold">Install on iPhone or iPad</h2>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Safari requires a short manual installation.</p>
                </div>
            </div>
            <ol class="mt-5 space-y-3 text-sm text-zinc-700 dark:text-zinc-200">
                <li><strong>1.</strong> Open the browser’s Share menu.</li>
                <li><strong>2.</strong> Choose <strong>Add to Home Screen</strong>.</li>
                <li><strong>3.</strong> Turn on <strong>Open as Web App</strong>, then choose <strong>Add</strong>.</li>
                <li><strong>4.</strong> Return to your Home Screen and tap the new <strong>GRC e-Scholar</strong> icon.</li>
            </ol>
            <button type="button" data-pwa-ios-close class="grc-pwa-dialog-btn mt-5">Done</button>
        </div>
    </dialog>
@endif
