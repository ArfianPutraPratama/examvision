/**
 * ExamVision Client Utilities (Tahap 1)
 * Menangani sinkronisasi countdown berbasis timestamp server dan deteksi status jaringan browser.
 */

export function formatRemainingSeconds(totalSeconds) {
    const safeSeconds = Math.max(0, Math.floor(totalSeconds));
    const hours = Math.floor(safeSeconds / 3600);
    const minutes = Math.floor((safeSeconds % 3600) / 60);
    const seconds = safeSeconds % 60;

    const pad = (val) => String(val).padStart(2, '0');

    if (hours > 0) {
        return `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
    }

    return `${pad(minutes)}:${pad(seconds)}`;
}

export function createExamTimer({ expiresAtIso, onTick, onExpire }) {
    if (!expiresAtIso) {
        return () => {};
    }

    const expiresAtMs = Date.parse(expiresAtIso);
    if (Number.isNaN(expiresAtMs)) {
        return () => {};
    }

    let expiredDispatched = false;

    const tick = () => {
        const remaining = Math.max(0, Math.floor((expiresAtMs - Date.now()) / 1000));
        onTick?.(remaining, formatRemainingSeconds(remaining));

        if (remaining <= 0 && !expiredDispatched) {
            expiredDispatched = true;
            onExpire?.();
        }
    };

    tick();
    const intervalId = window.setInterval(tick, 1000);

    return () => window.clearInterval(intervalId);
}

export function bindConnectionListeners(onStateChange) {
    const handleOnline = () => onStateChange?.('online');
    const handleOffline = () => onStateChange?.('offline');

    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);

    if (!window.navigator.onLine) {
        handleOffline();
    }

    return () => {
        window.removeEventListener('online', handleOnline);
        window.removeEventListener('offline', handleOffline);
    };
}
