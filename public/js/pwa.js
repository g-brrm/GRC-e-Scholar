const pwaEnabled = document.querySelector('meta[name="pwa-enabled"]')?.content === 'true';
const webPushEnabled = document.querySelector('meta[name="web-push-enabled"]')?.content === 'true';
const vapidPublicKey = document.querySelector('meta[name="vapid-public-key"]')?.content?.trim() ?? '';
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const snoozeCountKey = 'grc-scholar-pwa-install-snooze-count';
const snoozeUntilKey = 'grc-scholar-pwa-install-snooze-until';
const releaseUrl = '/pwa/release';
const releaseVersion = document.querySelector('meta[name="pwa-release-version"]')?.content?.trim() ?? '';
const updateCheckIntervalMs = 10 * 60 * 1000;
let deferredInstallPrompt = null;
let initialized = false;
let serviceWorkerRegistration = null;
let latestRelease = null;
let releaseCheckInFlight = null;
let lastReleaseCheckAt = 0;
let lastReleaseCheckCompletedAt = null;
let lastReleaseCheckFailed = false;
let releaseCheckRunning = false;
let updateReloading = false;
let updateSnoozedVersion = null;

function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
}

function isIos() {
    return /iphone|ipad|ipod/i.test(window.navigator.userAgent)
        || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
}

function isSnoozed() {
    const count = Number.parseInt(localStorage.getItem(snoozeCountKey) ?? '0', 10);
    if (count >= 3) return true;

    const until = Number.parseInt(localStorage.getItem(snoozeUntilKey) ?? '0', 10);
    return Number.isFinite(until) && Date.now() < until;
}

function currentState() {
    const pushSupported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    return {
        pwaEnabled,
        webPushEnabled,
        installed: isStandalone(),
        ios: isIos(),
        installAvailable: Boolean(deferredInstallPrompt),
        serviceWorkerSupported: 'serviceWorker' in navigator,
        pushSupported,
        notificationPermission: 'Notification' in window ? Notification.permission : 'unsupported',
        snoozed: isSnoozed(),
    };
}

function notify(type, message) {
    if (typeof window.grcNotify === 'function') {
        window.grcNotify(type, message);
        return;
    }

    window.alert(message);
}

function publishState() {
    const state = currentState();
    window.dispatchEvent(new CustomEvent('grc:pwa-state', { detail: state }));
    renderState(state);
}

function setHidden(element, hidden) {
    if (!(element instanceof HTMLElement)) return;
    element.hidden = hidden;
    element.classList.toggle('hidden', hidden);
}

function numericVersionParts(value) {
    return String(value ?? '')
        .trim()
        .split(/[.-]/)
        .map((part) => Number.parseInt(part, 10))
        .map((part) => Number.isFinite(part) ? part : 0);
}

function compareVersions(left, right) {
    const leftParts = numericVersionParts(left);
    const rightParts = numericVersionParts(right);
    const length = Math.max(leftParts.length, rightParts.length);

    for (let index = 0; index < length; index++) {
        const leftPart = leftParts[index] ?? 0;
        const rightPart = rightParts[index] ?? 0;

        if (leftPart !== rightPart) return leftPart > rightPart ? 1 : -1;
    }

    return 0;
}

function updateReleaseState(release = latestRelease) {
    const version = typeof release?.version === 'string' ? release.version.trim() : '';
    const minimumVersion = typeof release?.minimum_supported_version === 'string'
        ? release.minimum_supported_version.trim()
        : '';
    const available = Boolean(
        version
        && (!releaseVersion || compareVersions(version, releaseVersion) > 0),
    );
    const belowMinimum = Boolean(
        available
        && minimumVersion
        && (!releaseVersion || compareVersions(releaseVersion, minimumVersion) < 0),
    );

    return {
        version,
        minimumVersion,
        available,
        required: available && (release?.required === true || belowMinimum),
        message: typeof release?.message === 'string' && release.message.trim() !== ''
            ? release.message.trim()
            : 'A newer version of GRC e-Scholar is available.',
    };
}

function formatReleaseCheckTime(timestamp) {
    if (!timestamp) return 'Not checked yet';

    try {
        return `Last checked at ${new Intl.DateTimeFormat(undefined, {
            hour: 'numeric',
            minute: '2-digit',
        }).format(new Date(timestamp))}`;
    } catch (_) {
        return 'Last checked recently';
    }
}

function setUpdateCheckUi(checking) {
    document.querySelectorAll('[data-pwa-update-check]').forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) return;

        if (!button.dataset.pwaUpdateCheckLabel) {
            button.dataset.pwaUpdateCheckLabel = button.textContent?.trim() || 'Check for updates';
        }

        button.disabled = checking;
        button.setAttribute('aria-busy', checking ? 'true' : 'false');
        button.textContent = checking ? 'Checking…' : button.dataset.pwaUpdateCheckLabel;
    });
}

function isUpdateSnoozed(version) {
    return Boolean(version && updateSnoozedVersion === version);
}

function hasUnsavedFormChanges() {
    if (window.grcHasUnsavedChanges === true) return true;

    return [...document.querySelectorAll('input, textarea, select')].some((element) => {
        if (!(element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement || element instanceof HTMLSelectElement)) {
            return false;
        }
        if (element.disabled || element.readOnly) return false;
        if (element instanceof HTMLInputElement && ['button', 'hidden', 'reset', 'submit'].includes(element.type)) {
            return false;
        }

        if (element instanceof HTMLInputElement && ['checkbox', 'radio'].includes(element.type)) {
            return element.checked !== element.defaultChecked;
        }

        return element.value !== element.defaultValue;
    });
}

function renderUpdateState(release = latestRelease) {
    const state = updateReleaseState(release);
    const snoozed = state.available && !state.required && isUpdateSnoozed(state.version);
    const waitingForSafePoint = state.required && state.available && hasUnsavedFormChanges();

    document.querySelectorAll('[data-pwa-current-version]').forEach((element) => {
        element.textContent = releaseVersion || 'Unknown';
    });
    document.querySelectorAll('[data-pwa-update-version]').forEach((element) => {
        element.textContent = state.version || '—';
    });
    document.querySelectorAll('[data-pwa-update-message]').forEach((element) => {
        element.textContent = waitingForSafePoint
            ? 'Save your current work before applying this required update.'
            : state.message;
    });
    document.querySelectorAll('[data-pwa-update-status]').forEach((element) => {
        if (releaseCheckRunning) {
            element.textContent = 'Checking for updates…';
        } else if (lastReleaseCheckFailed) {
            element.textContent = 'Unable to check for updates. Try again.';
        } else if (!release) {
            element.textContent = 'Update status is not available yet.';
        } else if (!state.available) {
            element.textContent = 'This app is up to date.';
        } else if (state.required) {
            element.textContent = `Update required: version ${state.version} is available.`;
        } else {
            element.textContent = `Version ${state.version} is available.`;
        }
    });
    document.querySelectorAll('[data-pwa-update-last-checked]').forEach((element) => {
        element.textContent = releaseCheckRunning
            ? 'Checking now…'
            : lastReleaseCheckFailed
                ? 'Last check failed'
                : formatReleaseCheckTime(lastReleaseCheckCompletedAt);
    });

    const banner = document.querySelector('[data-pwa-update-banner]');
    if (banner) {
        setHidden(banner, !state.available || (state.required && !waitingForSafePoint) || snoozed);
        const laterButton = banner.querySelector('[data-pwa-update-later]');
        if (laterButton) setHidden(laterButton, state.required);
    }

    const dialog = document.querySelector('[data-pwa-update-dialog]');
    if (dialog instanceof HTMLElement) {
        if (state.required && state.available && !waitingForSafePoint) {
            if (typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        } else if (dialog.open && typeof dialog.close === 'function') {
            dialog.close();
        }
    }

    window.dispatchEvent(new CustomEvent('grc:pwa-update-state', {
        detail: { ...state, snoozed },
    }));
}

async function checkForAppUpdate({ force = false } = {}) {
    if (!pwaEnabled) return null;
    if (!force && Date.now() - lastReleaseCheckAt < updateCheckIntervalMs) return latestRelease;
    if (releaseCheckInFlight) return releaseCheckInFlight;

    lastReleaseCheckAt = Date.now();
    lastReleaseCheckFailed = false;
    releaseCheckRunning = true;
    setUpdateCheckUi(true);
    renderUpdateState(latestRelease);
    releaseCheckInFlight = fetch(releaseUrl, {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    })
        .then(async (response) => {
            if (!response.ok) throw new Error('The app release could not be checked.');

            const release = await response.json();
            if (!release || typeof release.version !== 'string' || release.version.trim() === '') {
                throw new Error('The app release response was invalid.');
            }

            latestRelease = release;
            return release;
        })
        .catch(() => {
            lastReleaseCheckFailed = true;
            return null;
        })
        .finally(() => {
            lastReleaseCheckCompletedAt = Date.now();
            releaseCheckRunning = false;
            setUpdateCheckUi(false);
            renderUpdateState(latestRelease);
            releaseCheckInFlight = null;
        });

    return releaseCheckInFlight;
}

function snoozeAppUpdate() {
    const state = updateReleaseState();
    if (!state.available || state.required) return;

    updateSnoozedVersion = state.version;
    renderUpdateState();
}

async function waitForServiceWorkerUpdate() {
    if (!serviceWorkerRegistration) return;

    await serviceWorkerRegistration.update().catch(() => {});
    const worker = serviceWorkerRegistration.installing ?? serviceWorkerRegistration.waiting;
    if (!worker) return;

    await new Promise((resolve) => {
        let finished = false;
        const timeout = window.setTimeout(finish, 5000);

        function finish() {
            if (finished) return;
            finished = true;
            window.clearTimeout(timeout);
            worker.removeEventListener?.('statechange', handleStateChange);
            resolve();
        }

        function handleStateChange() {
            if (['installed', 'activated', 'redundant'].includes(worker.state)) finish();
        }

        worker.addEventListener?.('statechange', handleStateChange);
        handleStateChange();
    });
}

async function applyAppUpdate() {
    if (updateReloading) return;
    if (hasUnsavedFormChanges()) {
        notify('info', 'Save or submit your current work before applying the update.');
        return;
    }
    if ('onLine' in navigator && !navigator.onLine) {
        notify('info', 'Reconnect to the internet before applying the update.');
        return;
    }
    updateReloading = true;

    document.querySelectorAll('[data-pwa-update-now]').forEach((element) => {
        element.toggleAttribute('disabled', true);
        element.textContent = 'Updating…';
    });

    try {
        await waitForServiceWorkerUpdate();
        window.location.reload();
    } catch (_) {
        updateReloading = false;
        notify('error', 'The update could not be applied. Please try again when your connection is stable.');
        renderUpdateState();
    }
}

async function browserSubscription() {
    if (!serviceWorkerRegistration || !('PushManager' in window)) return null;
    return serviceWorkerRegistration.pushManager.getSubscription();
}

async function subscriptionState() {
    const subscription = await browserSubscription();
    return { ...currentState(), subscribed: Boolean(subscription) };
}

function installationStatus(state) {
    if (!state.pwaEnabled) return 'Installation is disabled by the system administrator.';
    if (state.installed) return 'Installed in this browser';
    if (state.installAvailable) return 'Ready to install in this browser';
    if (state.ios) return 'Available through Add to Home Screen';
    if (!state.serviceWorkerSupported) return 'Installation is not supported by this browser.';
    return 'Use your browser’s Install App option if it is available.';
}

async function renderState(baseState = null) {
    const state = baseState ?? await subscriptionState();
    if (!Object.prototype.hasOwnProperty.call(state, 'subscribed')) {
        state.subscribed = Boolean(await browserSubscription());
    }

    document.querySelectorAll('[data-pwa-install-status]').forEach((element) => {
        element.textContent = installationStatus(state);
    });

    document.querySelectorAll('[data-pwa-install]').forEach((element) => {
        setHidden(element, state.installed || !state.pwaEnabled);
        element.toggleAttribute('disabled', !state.installAvailable && !state.ios);
    });
    document.querySelectorAll('[data-pwa-menu-install]').forEach((element) => {
        setHidden(element, state.installed || !state.pwaEnabled || (!state.installAvailable && !state.ios));
    });
    document.querySelectorAll('[data-pwa-installed]').forEach((element) => {
        setHidden(element, !state.installed);
    });

    const banner = document.querySelector('[data-pwa-install-banner]');
    if (banner) {
        const canOffer = state.installAvailable || state.ios;
        setHidden(banner, state.installed || state.snoozed || !state.pwaEnabled || !canOffer);
    }
}

function showIosInstructions() {
    const dialog = document.querySelector('[data-pwa-ios-dialog]');
    if (!(dialog instanceof HTMLElement)) return;

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
        return;
    }

    dialog.setAttribute('open', '');
}

async function installApp() {
    if (isStandalone()) return;
    if (deferredInstallPrompt) {
        deferredInstallPrompt.prompt();
        const choice = await deferredInstallPrompt.userChoice;
        deferredInstallPrompt = null;
        if (choice.outcome === 'accepted') {
            localStorage.removeItem(snoozeCountKey);
            localStorage.removeItem(snoozeUntilKey);
        }
        publishState();
        return;
    }

    if (isIos()) {
        showIosInstructions();
        return;
    }

    notify('info', 'Open your browser menu and choose Install App or Add to Home Screen.');
}

function snoozeInstallReminder() {
    const currentCount = Number.parseInt(localStorage.getItem(snoozeCountKey) ?? '0', 10);
    const count = Math.min(3, (Number.isFinite(currentCount) ? currentCount : 0) + 1);
    const days = count === 1 ? 14 : 30;
    localStorage.setItem(snoozeCountKey, String(count));
    localStorage.setItem(snoozeUntilKey, String(Date.now() + days * 24 * 60 * 60 * 1000));
    publishState();
}

async function registerServiceWorker() {
    if (!pwaEnabled || !('serviceWorker' in navigator)) return;
    serviceWorkerRegistration = await navigator.serviceWorker.register('/service-worker.js', {
        scope: '/',
        updateViaCache: 'none',
    });
    await serviceWorkerRegistration.update().catch(() => {});
}

function bindEvents() {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
        publishState();
    });
    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        localStorage.removeItem(snoozeCountKey);
        localStorage.removeItem(snoozeUntilKey);
        publishState();
        notify('success', 'GRC e-Scholar was installed. If it does not open automatically, launch it from your Home Screen or app launcher.');
    });
    const displayMode = window.matchMedia('(display-mode: standalone)');
    if (typeof displayMode.addEventListener === 'function') {
        displayMode.addEventListener('change', publishState);
    } else if (typeof displayMode.addListener === 'function') {
        displayMode.addListener(publishState);
    }
    document.addEventListener('livewire:navigated', publishState);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) checkForAppUpdate({ force: true });
    });
    window.addEventListener('focus', () => checkForAppUpdate({ force: true }));

    const updateDialog = document.querySelector('[data-pwa-update-dialog]');
    updateDialog?.addEventListener('cancel', (event) => {
        if (updateReleaseState().required) event.preventDefault();
    });

    document.addEventListener('click', async (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) return;

        try {
            if (target.closest('[data-pwa-install]')) await installApp();
            if (target.closest('[data-pwa-snooze]')) snoozeInstallReminder();
            if (target.closest('[data-pwa-ios-close]')) target.closest('dialog')?.close();
            if (target.closest('[data-pwa-update-now]')) await applyAppUpdate();
            if (target.closest('[data-pwa-update-later]')) snoozeAppUpdate();
            if (target.closest('[data-pwa-update-check]')) {
                const release = await checkForAppUpdate({ force: true });
                if (!release) {
                    notify('error', 'The app update status could not be checked. Please try again later.');
                    return;
                }
                const state = updateReleaseState(release);
                notify(
                    state.available ? 'info' : 'success',
                    state.available
                        ? `Version ${state.version} is available.`
                        : 'GRC e-Scholar is up to date.',
                );
            }
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'The request could not be completed.');
            await renderState();
        }
    });
}

async function initialize() {
    if (initialized || !pwaEnabled) return;
    initialized = true;
    bindEvents();

    try {
        await registerServiceWorker();
    } catch (_) {
        // Installation and ordinary browser access remain available if registration fails.
    }

    await renderState();
    await checkForAppUpdate({ force: true });
}

window.GrcPwa = {
    installApp,
    checkForAppUpdate,
    applyAppUpdate,
    state: subscriptionState,
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
} else {
    initialize();
}
